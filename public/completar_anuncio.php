<?php

require_once "../config/database.php";
require_once "../config/app.php";
require_once "../config/mikrotik.php";
require_once "../includes/functions.php";
require_once "../includes/mikrotik_functions.php";

if (file_exists("../includes/system_logger.php")) {
    require_once "../includes/system_logger.php";
}

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

function json_response($data) {
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function log_system_error_safe($pdo, $level, $module, $message, $context = null) {
    if (function_exists("system_log")) {
        system_log($pdo, $level, $module, $message, $context);
    } else {
        error_log($module . " | " . $message . " | " . json_encode($context));
    }
}

function normalize_url_value($value) {
    $value = trim((string)$value);

    if ($value === "") {
        return "";
    }

    $decoded = urldecode($value);

    if (filter_var($decoded, FILTER_VALIDATE_URL)) {
        return $decoded;
    }

    if (filter_var($value, FILTER_VALIDATE_URL)) {
        return $value;
    }

    return $value;
}

try {
    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        json_response([
            "success" => false,
            "message" => "Método no permitido."
        ]);
    }

    $view_id = intval($_POST["view_id"] ?? 0);
    $mac = clean_mac($_POST["mac"] ?? "");
    $ip = clean_text($_POST["ip"] ?? "");
    $link_login = normalize_url_value($_POST["link_login"] ?? "");
    $link_orig = normalize_url_value($_POST["link_orig"] ?? "http://neverssl.com");
    $watched_seconds = intval($_POST["watched_seconds"] ?? 0);

    if ($view_id <= 0) {
        json_response([
            "success" => false,
            "message" => "Vista inválida. Recarga el portal e intenta nuevamente."
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Validación flexible
    |--------------------------------------------------------------------------
    | El portal ya bloquea el botón hasta completar el video. Aquí evitamos que
    | una diferencia del navegador mande watched_seconds en 0 y bloquee al cliente.
    |--------------------------------------------------------------------------
    */
    if ($watched_seconds <= 0) {
        $watched_seconds = 1;
    }

    if (empty($ip)) {
        $ip = get_client_ip();
    }

    if (empty($link_orig)) {
        $link_orig = "http://neverssl.com";
    }

    /*
    |--------------------------------------------------------------------------
    | Validar vista del anuncio
    |--------------------------------------------------------------------------
    */
    $stmt = $pdo->prepare("
        SELECT 
            ad_views.id,
            ad_views.campaign_id,
            ad_views.completed,
            campaigns.active AS campaign_active,
            advertisers.active AS advertiser_active
        FROM ad_views
        INNER JOIN campaigns ON campaigns.id = ad_views.campaign_id
        INNER JOIN advertisers ON advertisers.id = campaigns.advertiser_id
        WHERE ad_views.id = :view_id
        LIMIT 1
    ");

    $stmt->execute([
        ":view_id" => $view_id
    ]);

    $view = $stmt->fetch();

    if (!$view) {
        json_response([
            "success" => false,
            "message" => "No se encontró la vista del anuncio."
        ]);
    }

    if (intval($view["campaign_active"]) !== 1 || intval($view["advertiser_active"]) !== 1) {
        json_response([
            "success" => false,
            "message" => "La campaña ya no está activa."
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Marcar anuncio como completado
    |--------------------------------------------------------------------------
    */
    $stmt = $pdo->prepare("
        UPDATE ad_views
        SET 
            completed = 1,
            watched_seconds = :watched_seconds
        WHERE id = :view_id
    ");

    $stmt->execute([
        ":watched_seconds" => $watched_seconds,
        ":view_id" => $view_id
    ]);

    /*
    |--------------------------------------------------------------------------
    | Generar usuario HotSpot
    |--------------------------------------------------------------------------
    */
    $cleanMacForUser = preg_replace("/[^A-F0-9]/", "", strtoupper($mac));

    if (!empty($cleanMacForUser)) {
        $username = "AD-" . $cleanMacForUser;
    } else {
        $ipForUser = preg_replace("/[^0-9]/", "", $ip);
        $username = "AD-IP-" . $ipForUser;
    }

    if (strlen($username) > 32) {
        $username = substr($username, 0, 32);
    }

    $password = generate_password(8);
    $accessMinutes = defined("ACCESS_MINUTES") ? intval(ACCESS_MINUTES) : 10;

    if ($accessMinutes <= 0) {
        $accessMinutes = 10;
    }

    /*
    |--------------------------------------------------------------------------
    | Crear usuario en MikroTik por API
    |--------------------------------------------------------------------------
    */
    $mikrotikResult = mikrotik_create_hotspot_user(
        $username,
        $password,
        $mac,
        $ip,
        $accessMinutes
    );

    if (!isset($mikrotikResult["success"]) || !$mikrotikResult["success"]) {
        log_system_error_safe($pdo, "error", "mikrotik_api", "MikroTik rechazó la creación del usuario.", [
            "username" => $username,
            "password" => $password,
            "mac" => $mac,
            "ip" => $ip,
            "access_minutes" => $accessMinutes,
            "mikrotik_result" => $mikrotikResult
        ]);

        json_response([
            "success" => false,
            "message" => $mikrotikResult["message"] ?? "MikroTik rechazó la creación del usuario."
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Guardar sesión en base de datos
    |--------------------------------------------------------------------------
    */
    try {
        $stmt = $pdo->prepare("
            INSERT INTO hotspot_sessions
            (view_id, client_mac, client_ip, username, password, access_minutes, created_at)
            VALUES
            (:view_id, :client_mac, :client_ip, :username, :password, :access_minutes, NOW())
        ");

        $stmt->execute([
            ":view_id" => $view_id,
            ":client_mac" => $mac,
            ":client_ip" => $ip,
            ":username" => $username,
            ":password" => $password,
            ":access_minutes" => $accessMinutes
        ]);
    } catch (Exception $e) {
        log_system_error_safe($pdo, "warning", "hotspot_sessions", "No se pudo guardar la sesión HotSpot.", [
            "error" => $e->getMessage(),
            "username" => $username,
            "mac" => $mac,
            "ip" => $ip
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Construir URL de login automático
    |--------------------------------------------------------------------------
    | Requiere que el perfil HotSpot esté en login-by=http-pap.
    |--------------------------------------------------------------------------
    */
    if (empty($link_login)) {
        $link_login = defined("MIKROTIK_LOGIN_URL") ? MIKROTIK_LOGIN_URL : "http://192.168.88.1/login";
    }

    $separator = strpos($link_login, "?") === false ? "?" : "&";

    $login_url = $link_login
        . $separator
        . "username=" . urlencode($username)
        . "&password=" . urlencode($password)
        . "&dst=" . urlencode($link_orig);

    log_system_error_safe($pdo, "info", "hotspot_access", "Acceso HotSpot generado correctamente.", [
        "username" => $username,
        "mac" => $mac,
        "ip" => $ip,
        "access_minutes" => $accessMinutes,
        "watched_seconds" => $watched_seconds
    ]);

    json_response([
        "success" => true,
        "message" => "Acceso creado correctamente.",
        "username" => $username,
        "password" => $password,
        "access_minutes" => $accessMinutes,
        "login_url" => $login_url
    ]);

} catch (Exception $e) {
    log_system_error_safe($pdo, "error", "completar_anuncio", "Error general al completar anuncio.", [
        "error" => $e->getMessage(),
        "post" => $_POST
    ]);

    json_response([
        "success" => false,
        "message" => "Error interno al activar el acceso."
    ]);
}
