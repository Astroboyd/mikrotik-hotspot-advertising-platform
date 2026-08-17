<?php

require_once "../config/app.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

$mac = $_GET["mac"] ?? "";
$ip = $_GET["ip"] ?? "";
$link_login = $_GET["link_login"] ?? "";
$link_orig = $_GET["link_orig"] ?? "http://neverssl.com";

function build_portal_query($mac, $ip, $link_login, $link_orig) {
    return http_build_query([
        "mac" => $mac,
        "ip" => $ip,
        "link_login" => $link_login,
        "link_orig" => $link_orig
    ]);
}

$today = date("Y-m-d");
$cookieValue = $_COOKIE["marfi_terms_accepted"] ?? "";

$acceptedToday = false;

if ($cookieValue === $today) {
    $acceptedToday = true;
}

/*
|--------------------------------------------------------------------------
| Compatibilidad con la cookie anterior
|--------------------------------------------------------------------------
| Antes el sistema guardaba "yes". Si existe, la respetamos para no molestar
| al visitante y la actualizamos al formato nuevo del día.
|--------------------------------------------------------------------------
*/
if ($cookieValue === "yes") {
    $acceptedToday = true;

    setcookie(
        "marfi_terms_accepted",
        $today,
        time() + 86400,
        "/",
        "",
        false,
        true
    );
}

$query = build_portal_query($mac, $ip, $link_login, $link_orig);

if ($acceptedToday) {
    header("Location: portal.php?" . $query);
    exit;
}

header("Location: index.php?" . $query);
exit;
