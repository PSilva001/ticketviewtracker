<?php

use GlpiPlugin\Ticketviewtracker\Config;

Session::checkRight('config', UPDATE);

if (isset($_POST['update'])) {
    $retention = max(0, min(3650, (int) ($_POST['retention_days'] ?? 180)));
    $debounce  = max(1, min(1440, (int) ($_POST['debounce_minutes'] ?? 5)));
    $proxies   = Config::validateTrustedProxies((string) ($_POST['trusted_proxies'] ?? ''));

    \Config::setConfigurationValues(Config::CONTEXT, [
        'retention_days'   => $retention,
        'debounce_minutes' => $debounce,
        'trusted_proxies'  => $proxies['valid'],
    ]);
    Config::clearCache();

    if (!empty($proxies['invalid'])) {
        Session::addMessageAfterRedirect(
            sprintf(
                __('Ignored invalid or overly broad proxy entries: %s', 'ticketviewtracker'),
                implode(', ', $proxies['invalid'])
            ),
            false,
            WARNING
        );
    }

    Session::addMessageAfterRedirect(
        __('Configuration saved.', 'ticketviewtracker'),
        false,
        INFO
    );
    Html::back();
}

Html::redirect(\Config::getFormURL() . '?forcetab=' . urlencode(Config::class . '$1'));
