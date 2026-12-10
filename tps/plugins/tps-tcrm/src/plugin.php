<?php
declare(strict_types=1);

if (!function_exists('fvpTcrmPage')) require_once __DIR__ . '/workspace.php';

return static function (TwcPluginApi $api): void {
    $api->migrate(1, 'fvpCrmMigrate');
    $api->service('tps-tcrm.workspace', static function (string $key, array $account) use ($api): void {
        fvpTcrmPage($api->db(), $key, $account);
    });
};
