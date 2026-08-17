<?php

function clean_text($text) {
    return htmlspecialchars(trim((string)($text ?? "")), ENT_QUOTES, 'UTF-8');
}

function clean_url_value($url, $fallback = '') {
    $url = trim((string)($url ?? ''));

    if ($url === '') {
        return $fallback;
    }

    $url = str_replace(["\r", "\n"], '', $url);

    return $url;
}

function normalize_mac($mac) {
    $mac = strtoupper(trim((string)($mac ?? '')));

    if ($mac === '' || in_array($mac, ['SIN-MAC', 'UNKNOWN', 'NULL', 'N/A', 'NA'], true)) {
        return '';
    }

    $hex = preg_replace('/[^A-F0-9]/', '', $mac);

    if (strlen($hex) !== 12) {
        return '';
    }

    return implode(':', str_split($hex, 2));
}

function clean_mac($mac) {
    return normalize_mac($mac);
}

function is_valid_mac($mac) {
    return (bool)preg_match('/^([A-F0-9]{2}:){5}[A-F0-9]{2}$/', strtoupper((string)$mac));
}

function clean_ip_address($ip) {
    $ip = trim((string)($ip ?? ''));

    if (
        filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ||
        filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)
    ) {
        return $ip;
    }

    return '';
}

function generate_password($length = 8) {
    $alphabet = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
    $password = '';

    for ($i = 0; $i < $length; $i++) {
        $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }

    return $password;
}

function redirect($url) {
    header("Location: " . $url, true, 302);
    exit;
}

function get_client_ip() {
    return $_SERVER['REMOTE_ADDR'] ?? '';
}

/*
|--------------------------------------------------------------------------
| Cookie auxiliar
|--------------------------------------------------------------------------
| Si por alguna razón no llega MAC desde MikroTik, usamos una cookie.
| Pero si llega MAC, la MAC manda.
*/
function get_or_create_client_key_cookie() {
    $cookieName = 'marfi_client_key';

    if (!empty($_COOKIE[$cookieName]) && preg_match('/^[a-f0-9]{32}$/', $_COOKIE[$cookieName])) {
        return $_COOKIE[$cookieName];
    }

    $key = bin2hex(random_bytes(16));

    setcookie($cookieName, $key, [
        'expires' => time() + (86486400),
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    $_COOKIE[$cookieName] = $key;

    return $key;
}

function get_client_key_for_terms($mac) {
    $mac = normalize_mac($mac);

    if ($mac !== '') {
        return 'mac:' . $mac;
    }

    return 'cookie:' . get_or_create_client_key_cookie();
}

/*
|--------------------------------------------------------------------------
| Contexto del visitante HotSpot
|--------------------------------------------------------------------------
| Aquí recibimos:
| mac
| ip
| link_login
| link_orig
*/
function get_hotspot_context() {
    $mac = normalize_mac($_REQUEST['mac'] ?? '');

    if ($mac === '' && !empty($_COOKIE['marfi_client_mac'])) {
        $mac = normalize_mac($_COOKIE['marfi_client_mac']);
    }

    $ip = clean_ip_address($_REQUEST['ip'] ?? '');

    if ($ip === '') {
        $ip = clean_ip_address(get_client_ip());
    }

    $link_login = clean_url_value(
        $_REQUEST['link_login'] ?? '',
        defined('CLIENT_HOTSPOT_LOGIN_URL') ? CLIENT_HOTSPOT_LOGIN_URL : 'http://192.168.88.1/login'
    );

    /*
    |--------------------------------------------------------------------------
    | Seguridad del login
    |--------------------------------------------------------------------------
    | Nunca dejamos que el login final sea 10.99.0.2.
    | Esa IP es WireGuard, no es el login que ve el cliente.
    */
    if (strpos($link_login, '10.99.0.2') !== false || stripos($link_login, 'marfi.net') !== false) {
        $link_login = defined('CLIENT_HOTSPOT_LOGIN_URL') ? CLIENT_HOTSPOT_LOGIN_URL : 'http://192.168.88.1/login';
    }

    $link_orig = clean_url_value(
        $_REQUEST['link_orig'] ?? '',
        defined('CLIENT_CAPTIVE_DOMAIN') ? CLIENT_CAPTIVE_DOMAIN : 'http://marfi.net'
    );

    return [
        'mac' => $mac,
        'ip' => $ip,
        'link_login' => $link_login,
        'link_orig' => $link_orig,
        'client_key' => get_client_key_for_terms($mac)
    ];
}

function build_query_from_context(array $ctx) {
    return http_build_query([
        'mac' => $ctx['mac'] ?? '',
        'ip' => $ctx['ip'] ?? '',
        'link_login' => $ctx['link_login'] ?? '',
        'link_orig' => $ctx['link_orig'] ?? ''
    ]);
}

function index_url(array $ctx) {
    return 'index.php?' . build_query_from_context($ctx);
}

function portal_url(array $ctx) {
    return 'portal.php?' . build_query_from_context($ctx);
}

/*
|--------------------------------------------------------------------------
| Validar si aceptó términos
|--------------------------------------------------------------------------
| Primero revisamos base de datos.
| Si hay MAC real, NO confiamos solamente en cookie.
*/
function terms_are_accepted(PDO $pdo, array $ctx) {
    try {
        $stmt = $pdo->prepare("
            SELECT id
            FROM hotspot_daily_terms
            WHERE client_key = :client_key
              AND day_expires_at > NOW()
            LIMIT 1
        ");

        $stmt->execute([
            ':client_key' => $ctx['client_key']
        ]);

        if ($stmt->fetch()) {
            return true;
        }
    } catch (Throwable $e) {
        error_log('terms_are_accepted error: ' . $e->getMessage());
    }

    if (!empty($ctx['mac']) && is_valid_mac($ctx['mac'])) {
        return false;
    }

    return isset($_COOKIE['marfi_terms_accepted']) && $_COOKIE['marfi_terms_accepted'] === 'yes';
}

/*
|--------------------------------------------------------------------------
| Guardar aceptación de términos
|--------------------------------------------------------------------------
*/
function save_terms_acceptance(PDO $pdo, array $ctx) {
    $validHours = defined('TERMS_VALID_HOURS') ? intval(TERMS_VALID_HOURS) : 24;

    if ($validHours <= 0) {
        $validHours = 24;
    }

    setcookie('marfi_terms_accepted', 'yes', [
        'expires' => time() + ($validHours * 3600),
        'path' => '/',
        'httponly' => false,
        'samesite' => 'Lax'
    ]);

    $_COOKIE['marfi_terms_accepted'] = 'yes';

    if (!empty($ctx['mac']) && is_valid_mac($ctx['mac'])) {
        setcookie('marfi_client_mac', $ctx['mac'], [
            'expires' => time() + (86400 * 30),
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        $_COOKIE['marfi_client_mac'] = $ctx['mac'];
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO hotspot_daily_terms
            (
                client_key,
                client_mac,
                client_ip,
                terms_accepted_at,
                day_expires_at,
                user_agent,
                created_at,
                updated_at
            )
            VALUES
            (
                :client_key,
                :client_mac,
                :client_ip,
                NOW(),
                DATE_ADD(NOW(), INTERVAL {$validHours} HOUR),
                :user_agent,
                NOW(),
                NOW()
            )
            ON DUPLICATE KEY UPDATE
                client_mac = VALUES(client_mac),
                client_ip = VALUES(client_ip),
                terms_accepted_at = NOW(),
                day_expires_at = DATE_ADD(NOW(), INTERVAL {$validHours} HOUR),
                user_agent = VALUES(user_agent),
                updated_at = NOW()
        ");

        $stmt->execute([
            ':client_key' => $ctx['client_key'],
            ':client_mac' => $ctx['mac'] ?: null,
            ':client_ip' => $ctx['ip'] ?: null,
            ':user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null
        ]);
    } catch (Throwable $e) {
        error_log('save_terms_acceptance error: ' . $e->getMessage());
    }
}


/*
|--------------------------------------------------------------------------
| Compatibilidad para portal.php
|--------------------------------------------------------------------------
| Estas funciones se agregan para no romper el flujo actual del portal.
| No modifican el diseño visual.
| No cambian el dashboard.
| No cambian la lógica de MikroTik.
*/

if (!function_exists('e')) {
    function e($value) {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('active_campaign')) {
    function active_campaign(PDO $pdo) {
        $stmt = $pdo->prepare("
            SELECT
                campaigns.*,
                advertisers.business_name,
                (
                    SELECT COUNT(*)
                    FROM ad_views
                    WHERE ad_views.campaign_id = campaigns.id
                      AND ad_views.created_at >= COALESCE(campaigns.renewed_at, '1970-01-01')
                ) AS total_views
            FROM campaigns
            INNER JOIN advertisers ON advertisers.id = campaigns.advertiser_id
            WHERE campaigns.active = 1
              AND advertisers.active = 1
              AND (campaigns.start_date IS NULL OR campaigns.start_date <= CURDATE())
              AND (campaigns.end_date IS NULL OR campaigns.end_date >= CURDATE())
              AND (
                    campaigns.max_views = 0
                    OR (
                        SELECT COUNT(*)
                        FROM ad_views
                        WHERE ad_views.campaign_id = campaigns.id
                          AND ad_views.created_at >= COALESCE(campaigns.renewed_at, '1970-01-01')
                    ) < campaigns.max_views
              )
            ORDER BY RAND()
            LIMIT 1
        ");

        $stmt->execute();

        return $stmt->fetch();
    }
}

if (!function_exists('make_ad_token')) {
    function make_ad_token(PDO $pdo, $viewId, array $ctx, $requiredSeconds) {
        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);

        $stmt = $pdo->prepare("
            INSERT INTO hotspot_ad_tokens
            (
                view_id,
                client_key,
                token_hash,
                required_seconds,
                expires_at,
                used,
                created_at
            )
            VALUES
            (
                :view_id,
                :client_key,
                :token_hash,
                :required_seconds,
                DATE_ADD(NOW(), INTERVAL 30 MINUTE),
                0,
                NOW()
            )
        ");

        $stmt->execute([
            ':view_id' => intval($viewId),
            ':client_key' => $ctx['client_key'] ?? null,
            ':token_hash' => $hash,
            ':required_seconds' => intval($requiredSeconds)
        ]);

        return $token;
    }
}
