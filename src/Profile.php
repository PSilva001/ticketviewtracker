<?php

namespace GlpiPlugin\Ticketviewtracker;

use CommonGLPI;
use Profile as GlpiProfile;
use ProfileRight;
use Session;

class Profile extends GlpiProfile
{
    public const RIGHTNAME = 'plugin_ticketviewtracker_audit';

    public static function getAllRights(): array
    {
        return [
            [
                'itemtype' => self::class,
                'label'    => __('Ticket View Audit Log', 'ticketviewtracker'),
                'field'    => self::RIGHTNAME,
                'rights'   => [
                    READ => __('Read'),
                ],
            ],
        ];
    }

    public static function installRights(): void
    {
        global $DB;

        $profiles = $DB->request([
            'SELECT' => ['id'],
            'FROM'   => 'glpi_profiles',
        ]);

        foreach ($profiles as $profile) {
            $profiles_id = (int) $profile['id'];
            $exists      = countElementsInTable('glpi_profilerights', [
                'profiles_id' => $profiles_id,
                'name'        => self::RIGHTNAME,
            ]) > 0;

            if (!$exists) {
                $configRight = $DB->request([
                    'SELECT' => ['rights'],
                    'FROM'   => 'glpi_profilerights',
                    'WHERE'  => [
                        'profiles_id' => $profiles_id,
                        'name'        => 'config',
                    ],
                ])->current();

                $defaultRights = (((int) ($configRight['rights'] ?? 0) & UPDATE) === UPDATE)
                    ? READ
                    : 0;

                $DB->insert('glpi_profilerights', [
                    'profiles_id' => $profiles_id,
                    'name'        => self::RIGHTNAME,
                    'rights'      => $defaultRights,
                ]);
            }
        }
    }

    public static function uninstallRights(): void
    {
        ProfileRight::deleteProfileRights([self::RIGHTNAME]);
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0): string
    {
        if ($item instanceof GlpiProfile && Session::haveRight('profile', READ)) {
            return self::createTabEntry(__('Ticket View Tracker', 'ticketviewtracker'));
        }

        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0): bool
    {
        if (!($item instanceof GlpiProfile)) {
            return false;
        }

        $profile = new self();
        $profile->showForm((int) $item->getID());

        return true;
    }

    public function showForm($profiles_id = 0, array $options = []): bool
    {
        if (!Session::haveRight('profile', READ)) {
            return false;
        }

        $canedit = Session::haveRight('profile', UPDATE);
        $profile = new GlpiProfile();
        $profile->getFromDB($profiles_id);

        echo '<div class="spaced">';
        if ($canedit) {
            echo '<form method="post" action="' . GlpiProfile::getFormURL() . '">';
        }

        $matrix_options = [
            'canedit'       => $canedit,
            'default_class' => 'tab_bg_2',
            'title'         => __('Ticket View Tracker', 'ticketviewtracker'),
        ];

        $profile->displayRightsChoiceMatrix(self::getAllRights(), $matrix_options);

        if ($canedit) {
            echo '<div class="center">';
            echo \Html::hidden('id', ['value' => $profiles_id]);
            echo \Html::submit(_sx('button', 'Save'), ['name' => 'update', 'class' => 'btn btn-primary mt-2']);
            echo '</div>';
            \Html::closeForm();
        }
        echo '</div>';

        return true;
    }
}
