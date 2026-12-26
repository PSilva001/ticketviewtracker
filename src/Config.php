<?php

namespace GlpiPlugin\Ticketviewtracker;

use CommonGLPI;
use Config as GlpiConfig;
use Html;
use Session;

class Config extends CommonGLPI
{
    public const CONTEXT = 'plugin:ticketviewtracker';

    private static ?array $cachedConfig = null;

    public static function getDefaults(): array
    {
        return [
            'retention_days'   => 180,
            'debounce_minutes' => 5,
            'trusted_proxies'  => '',
        ];
    }

    public static function getConfig(): array
    {
        if (self::$cachedConfig === null) {
            $saved              = GlpiConfig::getConfigurationValues(self::CONTEXT);
            self::$cachedConfig = array_merge(self::getDefaults(), $saved);
        }

        return self::$cachedConfig;
    }

    public static function clearCache(): void
    {
        self::$cachedConfig = null;
    }

    public static function installDefaults(): void
    {
        $existing = GlpiConfig::getConfigurationValues(self::CONTEXT);
        $toSet    = [];

        foreach (self::getDefaults() as $key => $value) {
            if (!array_key_exists($key, $existing)) {
                $toSet[$key] = $value;
            }
        }

        if (!empty($toSet)) {
            GlpiConfig::setConfigurationValues(self::CONTEXT, $toSet);
        }

        self::clearCache();
    }

    public static function uninstallConfig(): void
    {
        GlpiConfig::deleteConfigurationValues(
            self::CONTEXT,
            array_keys(self::getDefaults())
        );
        self::clearCache();
    }

    /**
     * Valida lista de proxies (1 IP ou CIDR por linha).
     * Rejeita entradas inválidas e intervalos globais (0.0.0.0/0, ::/0).
     *
     * @return array{valid: string, invalid: string[]}
     */
    public static function validateTrustedProxies(string $raw): array
    {
        $lines   = preg_split('/[\r\n,]+/', $raw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $valid   = [];
        $invalid = [];

        foreach ($lines as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }

            if (filter_var($entry, FILTER_VALIDATE_IP)) {
                $valid[] = $entry;
                continue;
            }

            if (str_contains($entry, '/')) {
                $parts = explode('/', $entry, 2);
                if (count($parts) === 2 && ctype_digit($parts[1])) {
                    $subnet = $parts[0];
                    $bits   = (int) $parts[1];
                    $bin    = @inet_pton($subnet);

                    if ($bin !== false) {
                        $maxBits = strlen($bin) * 8;
                        // Rejeita /0 (0.0.0.0/0 ou ::/0) por permitir spoofing global
                        if ($bits >= 1 && $bits <= $maxBits) {
                            $valid[] = $entry;
                            continue;
                        }
                    }
                }
            }

            $invalid[] = $entry;
        }

        return [
            'valid'   => implode("\n", array_unique($valid)),
            'invalid' => $invalid,
        ];
    }

    public static function resolveClientIp(): string
    {
        $remoteAddr = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($remoteAddr === '') {
            return '';
        }

        $config         = self::getConfig();
        $trustedRaw     = (string) ($config['trusted_proxies'] ?? '');
        $trustedEntries = preg_split('/[\r\n,]+/', $trustedRaw, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        if (!empty($trustedEntries) && self::ipMatchesList($remoteAddr, $trustedEntries)) {
            $xff = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
            if ($xff !== '') {
                $chain = array_map('trim', explode(',', $xff));
                for ($i = count($chain) - 1; $i >= 0; $i--) {
                    $candidate = $chain[$i];
                    if (filter_var($candidate, FILTER_VALIDATE_IP) && !self::ipMatchesList($candidate, $trustedEntries)) {
                        return substr($candidate, 0, 45);
                    }
                }
            }
        }

        return substr($remoteAddr, 0, 45);
    }

    private static function ipMatchesList(string $ip, array $list): bool
    {
        $ipBin = @inet_pton($ip);

        foreach ($list as $entry) {
            $entry = trim($entry);
            if ($entry === '') {
                continue;
            }
            if (str_contains($entry, '/')) {
                if (self::ipInCidr($ip, $entry)) {
                    return true;
                }
                continue;
            }
            if ($entry === $ip) {
                return true;
            }
            if ($ipBin !== false) {
                $entryBin = @inet_pton($entry);
                if ($entryBin !== false && $entryBin === $ipBin) {
                    return true;
                }
            }
        }

        return false;
    }

    private static function ipInCidr(string $ip, string $cidr): bool
    {
        [$subnet, $bits] = explode('/', $cidr, 2);
        $ipBin           = @inet_pton($ip);
        $subnetBin       = @inet_pton($subnet);

        if ($ipBin === false || $subnetBin === false || strlen($ipBin) !== strlen($subnetBin)) {
            return false;
        }

        $maxBits = strlen($ipBin) * 8;
        $bits    = (int) $bits;
        if ($bits < 1 || $bits > $maxBits) {
            return false;
        }

        $fullBytes = intdiv($bits, 8);
        $remBits   = $bits % 8;

        if ($fullBytes > 0 && substr($ipBin, 0, $fullBytes) !== substr($subnetBin, 0, $fullBytes)) {
            return false;
        }

        if ($remBits > 0) {
            $mask = (~(0xFF >> $remBits)) & 0xFF;
            if ((ord($ipBin[$fullBytes]) & $mask) !== (ord($subnetBin[$fullBytes]) & $mask)) {
                return false;
            }
        }

        return true;
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0): string
    {
        if ($item instanceof GlpiConfig && Session::haveRight('config', UPDATE)) {
            return self::createTabEntry(__('Ticket View Tracker', 'ticketviewtracker'));
        }

        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0): bool
    {
        if (!($item instanceof GlpiConfig) || !Session::haveRight('config', UPDATE)) {
            return false;
        }

        $config = self::getConfig();
        $action = \Plugin::getWebDir('ticketviewtracker') . '/front/config.form.php';

        echo '<form method="post" action="' . htmlspecialchars($action, ENT_QUOTES, 'UTF-8') . '">';
        echo '<div class="card">';
        echo '<div class="card-header"><h3 class="card-title">'
            . htmlspecialchars(__('Ticket View Tracker Settings', 'ticketviewtracker'), ENT_QUOTES, 'UTF-8')
            . '</h3></div>';
        echo '<div class="card-body">';

        echo '<div class="mb-3">';
        echo '<label class="form-label" for="tvt_retention_days">'
            . htmlspecialchars(__('Retention period (days, 0 = disabled)', 'ticketviewtracker'), ENT_QUOTES, 'UTF-8')
            . '</label>';
        echo '<input type="number" min="0" max="3650" class="form-control" id="tvt_retention_days" name="retention_days" value="'
            . (int) $config['retention_days'] . '">';
        echo '</div>';

        echo '<div class="mb-3">';
        echo '<label class="form-label" for="tvt_debounce_minutes">'
            . htmlspecialchars(__('View debounce window (minutes)', 'ticketviewtracker'), ENT_QUOTES, 'UTF-8')
            . '</label>';
        echo '<input type="number" min="1" max="1440" class="form-control" id="tvt_debounce_minutes" name="debounce_minutes" value="'
            . (int) $config['debounce_minutes'] . '">';
        echo '</div>';

        echo '<div class="mb-3">';
        echo '<label class="form-label" for="tvt_trusted_proxies">'
            . htmlspecialchars(__('Trusted Reverse Proxies (one IP or CIDR per line; leave empty if not behind a proxy)', 'ticketviewtracker'), ENT_QUOTES, 'UTF-8')
            . '</label>';
        echo '<textarea rows="4" class="form-control font-monospace" id="tvt_trusted_proxies" name="trusted_proxies" placeholder="127.0.0.1&#10;10.0.0.5">'
            . htmlspecialchars((string) $config['trusted_proxies'], ENT_QUOTES, 'UTF-8')
            . '</textarea>';
        echo '</div>';

        echo '</div>';
        echo '<div class="card-footer text-end">';
        echo Html::submit(_sx('button', 'Save'), ['name' => 'update', 'class' => 'btn btn-primary']);
        echo '</div>';
        echo '</div>';
        Html::closeForm();

        return true;
    }
}
