<?php

define('ROOT_PATH', __DIR__);
define('WIDGETS_PATH', ROOT_PATH . '/widgets');
define('DATA_PATH', ROOT_PATH . '/data');
define('CACHE_PATH', DATA_PATH . '/cache');
define('DB_PATH', DATA_PATH . '/dashboard.db');

// Durée de cache par défaut en secondes
define('DEFAULT_CACHE_TTL', 300);

// Timezone
date_default_timezone_set('Europe/Paris');

/**
 * URL publique du dashboard (schéma + hôte, sans slash final).
 * Sert à construire les adresses de retour OAuth (Spotify, Twitch, Google Agenda).
 *
 * Ordre de priorité :
 *  1. Variable d'environnement DASHBOARD_BASE_URL (ex. « SetEnv DASHBOARD_BASE_URL https://machine.tailnet.ts.net »
 *     dans le vhost Apache) — le plus fiable derrière un proxy.
 *  2. En-têtes X-Forwarded-Proto / X-Forwarded-Host, uniquement si la requête vient de la machine
 *     elle-même (proxy local type « tailscale serve »).
 *  3. La requête telle que reçue.
 */
function app_base_url(): string
{
    $env = getenv('DASHBOARD_BASE_URL') ?: ($_SERVER['DASHBOARD_BASE_URL'] ?? '');
    if ($env !== '') {
        return rtrim($env, '/');
    }

    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host   = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $fromLocalProxy = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
    if ($fromLocalProxy) {
        if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO'])) {
            $scheme = strtolower(trim(explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0]));
        }
        if (!empty($_SERVER['HTTP_X_FORWARDED_HOST'])) {
            $host = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_HOST'])[0]);
        }
    }

    return $scheme . '://' . $host;
}

// Autoload des classes core
spl_autoload_register(function (string $class): void {
    $file = ROOT_PATH . '/core/' . $class . '.php';
    if (file_exists($file)) {
        require_once $file;
    }
});
