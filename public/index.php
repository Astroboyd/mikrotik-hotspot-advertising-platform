<?php

require_once "../config/app.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$mac = $_POST["mac"] ?? $_GET["mac"] ?? "";
$ip = $_POST["ip"] ?? $_GET["ip"] ?? "";
$link_login = $_POST["link_login"] ?? $_GET["link_login"] ?? "";
$link_orig = $_POST["link_orig"] ?? $_GET["link_orig"] ?? "http://neverssl.com";

if (empty($link_orig)) {
    $link_orig = "http://neverssl.com";
}

$today = date("Y-m-d");
$cookieValue = $_COOKIE["marfi_terms_accepted"] ?? "";

$portal_url = "portal.php?" . http_build_query([
    "mac" => $mac,
    "ip" => $ip,
    "link_login" => $link_login,
    "link_orig" => $link_orig
]);

/*
|--------------------------------------------------------------------------
| Si ya aceptó los términos hoy, no mostramos index otra vez.
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    if ($cookieValue === $today || $cookieValue === "yes") {
        setcookie(
            "marfi_terms_accepted",
            $today,
            time() + 86400,
            "/",
            "",
            false,
            true
        );

        header("Location: " . $portal_url);
        exit;
    }
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accepted = $_POST["accept_terms"] ?? "";

    if ($accepted !== "yes") {
        $error = "Debes aceptar los términos y condiciones para continuar.";
    } else {
        setcookie(
            "marfi_terms_accepted",
            $today,
            time() + 86400,
            "/",
            "",
            false,
            true
        );

        header("Location: " . $portal_url);
        exit;
    }
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>MarfiNet Ads | Acceso patrocinado</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="assets/css/style.css?v=20260707a">
</head>
<body class="marfi-body">

<main class="welcome-wrapper">

    <section class="welcome-card">

        <div class="welcome-brand">
            <div class="marfi-logo">M</div>

            <div>
                <p class="small-label">MarfiNet Ads</p>
                <h1>Internet patrocinado por publicidad local</h1>
            </div>
        </div>

        <p class="welcome-text">
            Para activar tu acceso gratuito a internet, deberás visualizar un anuncio patrocinado
            por comercios aliados de la zona.
        </p>

        <div class="welcome-info">
            <div>
                <span>Acceso</span>
                <strong><?= intval(ACCESS_MINUTES) ?> minutos</strong>
            </div>

            <div>
                <span>Servicio</span>
                <strong>WiFi patrocinado</strong>
            </div>

            <div>
                <span>Privacidad</span>
                <strong>Datos protegidos</strong>
            </div>
        </div>

        <div class="privacy-summary">
            <h2>Compromiso de privacidad</h2>
            <p>
                MarfiNet se compromete a no utilizar tus datos con fines personales.
                La información técnica de conexión se usa únicamente para permitir el acceso
                a la red, validar la visualización de anuncios, proteger el servicio y mantener
                el funcionamiento correcto del HotSpot.
            </p>
        </div>

        <form class="accept-box" action="index.php" method="POST" onsubmit="return validateTerms();">

            <input type="hidden" name="mac" value="<?= h($mac) ?>">
            <input type="hidden" name="ip" value="<?= h($ip) ?>">
            <input type="hidden" name="link_login" value="<?= h($link_login) ?>">
            <input type="hidden" name="link_orig" value="<?= h($link_orig) ?>">

            <label class="check-row">
                <input type="checkbox" id="acceptTerms" name="accept_terms" value="yes">
                <span>
                    Acepto los
                    <a href="terminos.php" target="_blank">términos y condiciones</a>
                    del servicio MarfiNet Ads.
                </span>
            </label>

            <button type="submit" class="btn-main" id="continueButton">
                Continuar y ver anuncio
            </button>

            <p id="termsError" class="terms-error" style="<?= !empty($error) ? '' : 'display:none;' ?> color:red; margin-top:10px; font-size:0.9em;">
                <?= !empty($error) ? h($error) : "Debes aceptar los términos y condiciones para continuar." ?>
            </p>

        </form>

        <div class="made-by">
            <span>Servicio para MarfiNet</span>
            <strong>Desarrollado por Mint Evolution</strong>
        </div>

    </section>

</main>

<script>
function validateTerms() {
    const checkbox = document.getElementById("acceptTerms");
    const error = document.getElementById("termsError");

    if (!checkbox.checked) {
        error.style.display = "block";
        return false;
    }

    error.style.display = "none";
    return true;
}
</script>

</body>
</html>
