<?php

require_once "../config/database.php";
require_once "../config/app.php";
require_once "../includes/functions.php";

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function safe_schema($pdo, $sql) {
    try {
        $pdo->exec($sql);
    } catch (Exception $e) {
        // No detener el portal por columnas ya existentes.
    }
}

function campaign_weight($planType) {
    $planType = strtolower((string)$planType);

    if ($planType === "premium") {
        return 6;
    }

    if ($planType === "plus") {
        return 3;
    }

    return 1;
}

function plan_label($planType) {
    $planType = strtolower((string)$planType);

    if ($planType === "premium") {
        return "Premium";
    }

    if ($planType === "plus") {
        return "Plus+";
    }

    return "Básico";
}

function weighted_pick_one($items) {
    if (empty($items)) {
        return null;
    }

    $totalWeight = 0;

    foreach ($items as $item) {
        $totalWeight += campaign_weight($item["plan_type"] ?? "basic");
    }

    if ($totalWeight <= 0) {
        return $items[array_rand($items)];
    }

    $random = random_int(1, $totalWeight);
    $current = 0;

    foreach ($items as $item) {
        $current += campaign_weight($item["plan_type"] ?? "basic");

        if ($random <= $current) {
            return $item;
        }
    }

    return $items[0];
}

function weighted_pick_many($items, $limit, $excludeIds = []) {
    $selected = [];
    $available = [];

    foreach ($items as $item) {
        $id = intval($item["id"] ?? 0);

        if ($id > 0 && !in_array($id, $excludeIds, true)) {
            $available[] = $item;
        }
    }

    while (!empty($available) && count($selected) < $limit) {
        $picked = weighted_pick_one($available);

        if (!$picked) {
            break;
        }

        $selected[] = $picked;
        $pickedId = intval($picked["id"]);

        $available = array_values(array_filter($available, function ($item) use ($pickedId) {
            return intval($item["id"]) !== $pickedId;
        }));
    }

    return $selected;
}

function register_impression($pdo, $campaignId, $placement, $mac, $ip, $userAgent) {
    if (!$campaignId) {
        return;
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO campaign_impressions
            (campaign_id, placement, client_mac, client_ip, user_agent)
            VALUES
            (:campaign_id, :placement, :client_mac, :client_ip, :user_agent)
        ");

        $stmt->execute([
            ":campaign_id" => $campaignId,
            ":placement" => $placement,
            ":client_mac" => !empty($mac) ? $mac : null,
            ":client_ip" => $ip,
            ":user_agent" => $userAgent
        ]);
    } catch (Exception $e) {
        // No detener portal por fallo de estadística.
    }
}

/*
|--------------------------------------------------------------------------
| Migración segura mínima
|--------------------------------------------------------------------------
*/
safe_schema($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS ad_type ENUM('video', 'flyer') DEFAULT 'video'");
safe_schema($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS is_premium TINYINT(1) DEFAULT 0");
safe_schema($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS plan_type ENUM('premium','plus','basic') DEFAULT 'basic'");
safe_schema($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS media_type ENUM('video','image') DEFAULT 'video'");
safe_schema($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS click_url VARCHAR(500) NULL");
safe_schema($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS display_order INT DEFAULT 0");
safe_schema($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS renewed_at DATETIME NULL");

try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS campaign_impressions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            campaign_id INT NOT NULL,
            placement VARCHAR(30) NOT NULL,
            client_mac VARCHAR(40) NULL,
            client_ip VARCHAR(80) NULL,
            user_agent TEXT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_campaign_id (campaign_id),
            INDEX idx_placement (placement),
            INDEX idx_created_at (created_at)
        )
    ");
} catch (Exception $e) {
    // No detener portal.
}

$client_ip = get_client_ip();
$user_agent = $_SERVER["HTTP_USER_AGENT"] ?? "";

$mac = clean_mac($_GET["mac"] ?? $_POST["mac"] ?? "");
$ip = clean_text($_GET["ip"] ?? $_POST["ip"] ?? $client_ip);
$link_login = trim($_GET["link_login"] ?? $_POST["link_login"] ?? "");
$link_orig = trim($_GET["link_orig"] ?? $_POST["link_orig"] ?? "http://neverssl.com");

if (empty($link_orig)) {
    $link_orig = "http://neverssl.com";
}

/*
|--------------------------------------------------------------------------
| 1. Buscar candidatos para video de activación
|--------------------------------------------------------------------------
| Solo Plus+ y Premium en formato video pueden activar internet.
|--------------------------------------------------------------------------
*/
$activationCandidates = [];

try {
    $stmt = $pdo->prepare("
        SELECT 
            campaigns.*,
            advertisers.business_name
        FROM campaigns
        INNER JOIN advertisers ON advertisers.id = campaigns.advertiser_id
        WHERE campaigns.active = 1
          AND advertisers.active = 1
          AND campaigns.media_type = 'video'
          AND campaigns.plan_type IN ('premium', 'plus')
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
        ORDER BY campaigns.display_order DESC, RAND()
    ");

    $stmt->execute();
    $activationCandidates = $stmt->fetchAll();

    /*
    |--------------------------------------------------------------------------
    | Compatibilidad con campañas antiguas marcadas como is_premium
    |--------------------------------------------------------------------------
    */
    if (empty($activationCandidates)) {
        $stmt = $pdo->prepare("
            SELECT 
                campaigns.*,
                advertisers.business_name
            FROM campaigns
            INNER JOIN advertisers ON advertisers.id = campaigns.advertiser_id
            WHERE campaigns.active = 1
              AND advertisers.active = 1
              AND campaigns.ad_type = 'video'
              AND campaigns.is_premium = 1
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
            ORDER BY campaigns.display_order DESC, RAND()
        ");

        $stmt->execute();
        $activationCandidates = $stmt->fetchAll();
    }
} catch (Exception $e) {
    $activationCandidates = [];
}

$activationVideo = weighted_pick_one($activationCandidates);

/*
|--------------------------------------------------------------------------
| 2. Buscar todos los anuncios disponibles para los espacios inferiores
|--------------------------------------------------------------------------
| Aquí entran Premium, Plus+ y Básico.
| Premium y Plus+ tienen más peso, pero Básico también puede salir.
|--------------------------------------------------------------------------
*/
$allAds = [];

try {
    $stmt = $pdo->prepare("
        SELECT 
            campaigns.*,
            advertisers.business_name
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
        ORDER BY campaigns.display_order DESC, RAND()
    ");

    $stmt->execute();
    $allAds = $stmt->fetchAll();
} catch (Exception $e) {
    $allAds = [];
}

$activationId = $activationVideo ? intval($activationVideo["id"]) : 0;
$displayAds = weighted_pick_many($allAds, 6, [$activationId]);

/*
|--------------------------------------------------------------------------
| 3. Registrar vista de autenticación del video principal
|--------------------------------------------------------------------------
*/
$view_id = 0;

if ($activationVideo && !empty($activationVideo["id"])) {
    try {
        $insertView = $pdo->prepare("
            INSERT INTO ad_views
            (campaign_id, router_id, client_mac, client_ip, user_agent, completed, watched_seconds)
            VALUES
            (:campaign_id, NULL, :client_mac, :client_ip, :user_agent, 0, 0)
        ");

        $insertView->execute([
            ":campaign_id" => $activationVideo["id"],
            ":client_mac" => !empty($mac) ? $mac : null,
            ":client_ip" => $ip,
            ":user_agent" => $user_agent
        ]);

        $view_id = (int)$pdo->lastInsertId();
    } catch (Exception $e) {
        $view_id = 0;
    }
}

/*
|--------------------------------------------------------------------------
| 4. Registrar impresiones
|--------------------------------------------------------------------------
*/
if ($activationVideo) {
    register_impression($pdo, intval($activationVideo["id"]), "activation", $mac, $ip, $user_agent);
}

foreach ($displayAds as $ad) {
    register_impression($pdo, intval($ad["id"]), "landing_slot", $mac, $ip, $user_agent);
}

$access_minutes = defined("ACCESS_MINUTES") ? intval(ACCESS_MINUTES) : 10;

$configured_required_seconds = 0;

if ($activationVideo && isset($activationVideo["duration_seconds"])) {
    $configured_required_seconds = intval($activationVideo["duration_seconds"]);
}

$has_activation_video = $activationVideo && !empty($activationVideo["video_url"]);

$activation_business = $activationVideo["business_name"] ?? "MarfiNet Ads";
$activation_title = $activationVideo["title"] ?? "Video publicitario";
$activation_url = $activationVideo["video_url"] ?? "";
$activation_plan = $activationVideo["plan_type"] ?? "premium";

$portalPayload = [
    "view_id" => $view_id,
    "mac" => $mac,
    "ip" => $ip,
    "link_login" => $link_login,
    "link_orig" => $link_orig,
    "access_minutes" => $access_minutes,
    "required_seconds" => $configured_required_seconds,
    "has_video" => $has_activation_video ? 1 : 0
];

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>MarfiNet Ads | Navegación Patrocinada</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="assets/css/style.css?v=20260707b">
    <link rel="stylesheet" href="assets/css/ads-plans.css?v=20260708a">
</head>

<body class="marfi-body">

<main class="welcome-wrapper">
    <section class="welcome-card">

        <div class="welcome-brand">
            <div class="marfi-logo">M</div>
            <div>
                <p class="small-label">MarfiNet Ads</p>
                <h1>Conexión patrocinada</h1>
            </div>
        </div>

        <section class="activation-section">

            <div class="activation-video-card">
                <?php if ($has_activation_video): ?>
                    <span class="ad-pill ad-pill-left"><?= h($activation_business) ?></span>
                    <span class="ad-pill ad-pill-right"><?= h(plan_label($activation_plan)) ?></span>

                    <video
                        id="premiumVideo"
                        class="activation-video"
                        playsinline
                        autoplay
                        controls
                        preload="metadata"
                    >
                        <source src="<?= h($activation_url) ?>" type="video/mp4">
                        Tu navegador no soporta la reproducción de video.
                    </video>
                <?php else: ?>
                    <div class="empty-ad-box">
                        <div>
                            <strong>No hay video de activación disponible.</strong>
                            <p>
                                Debes tener al menos una campaña Plus+ o Premium activa con formato video.
                            </p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <p id="adTimer" class="activation-timer">
                <?= $has_activation_video ? "Visualiza el anuncio para activar tu internet." : "Campaña Plus+ o Premium en video requerida." ?>
            </p>

            <div class="ad-progress">
                <div id="adBarFill" class="ad-progress-fill"></div>
            </div>

            <button
                id="continueBrowsing"
                class="btn-main"
                disabled
                style="opacity:.5;cursor:not-allowed;width:100%;"
            >
                <?= $has_activation_video ? "Ver anuncio completo para continuar" : "Sin video disponible" ?>
            </button>

            <div class="connection-note">
                <strong>Nota de conexión:</strong>
                Tu sesión durará <?= intval($access_minutes) ?> minutos. Cuando el tiempo finalice,
                abre el navegador nuevamente para visualizar otra publicidad y renovar tu acceso.
            </div>

        </section>

        <?php if (!empty($displayAds)): ?>
            <section class="ads-section">
                <h2 class="ads-section-title">Publicidad disponible mientras se activa tu conexión</h2>

                <div class="landing-ads-grid">
                    <?php foreach ($displayAds as $ad): ?>
                        <?php
                            $adMediaType = $ad["media_type"] ?? ($ad["ad_type"] === "flyer" ? "image" : "video");
                            $adUrl = $ad["video_url"] ?? "";
                            $adBusiness = $ad["business_name"] ?? "Comercio aliado";
                            $adTitle = $ad["title"] ?? "Publicidad";
                            $adPlan = $ad["plan_type"] ?? "basic";
                        ?>

                        <article class="landing-ad-card <?= h($adPlan) ?>">
                            <div class="landing-ad-media-wrap">
                                <span class="slot-plan-badge"><?= h(plan_label($adPlan)) ?></span>

                                <?php if ($adMediaType === "video"): ?>
                                    <video class="landing-ad-media" muted playsinline preload="metadata" controls>
                                        <source src="<?= h($adUrl) ?>" type="video/mp4">
                                    </video>
                                <?php else: ?>
                                    <img class="landing-ad-media" src="<?= h($adUrl) ?>" alt="<?= h($adTitle) ?>" loading="lazy">
                                <?php endif; ?>
                            </div>

                            <div class="landing-ad-footer">
                                <strong><?= h($adBusiness) ?></strong>
                                <span><?= h($adTitle) ?></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <p class="portal-help-text">
            Si el portal no aparece automáticamente después de los <?= intval($access_minutes) ?> minutos,
            abre el navegador y visita <strong>http://neverssl.com</strong>.
        </p>

        <div class="made-by" style="margin-top:24px;">
            <span>Servicio para MarfiNet</span>
            <strong>Desarrollado por Mint Evolution</strong>
        </div>

    </section>
</main>

<script>
const portalPayload = <?= json_encode($portalPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

const video = document.getElementById("premiumVideo");
const button = document.getElementById("continueBrowsing");
const timer = document.getElementById("adTimer");
const bar = document.getElementById("adBarFill");

let completed = false;
let maxWatched = 0;
let watchedSeconds = 0;
let lastSafeTime = 0;
let requiredSeconds = Number(portalPayload.required_seconds || 0);

function unlockAccessButton() {
    if (completed) {
        return;
    }

    completed = true;

    button.disabled = false;
    button.style.opacity = "1";
    button.style.cursor = "pointer";
    button.innerText = "Activar Internet " + portalPayload.access_minutes + " minutos";

    timer.innerText = "Anuncio completado. Ya puedes activar tu internet.";
    bar.style.width = "100%";
}

if (video) {
    video.addEventListener("loadedmetadata", function () {
        if (!requiredSeconds || requiredSeconds <= 0) {
            requiredSeconds = Math.ceil(video.duration || 0);
        }

        if (!requiredSeconds || requiredSeconds <= 0) {
            requiredSeconds = 15;
        }

        timer.innerText = "Visualiza el anuncio para activar tu internet.";
    });

    video.addEventListener("timeupdate", function () {
        if (!video.duration) {
            return;
        }

        if (video.currentTime > lastSafeTime + 2 && !completed) {
            video.currentTime = lastSafeTime;
            return;
        }

        maxWatched = Math.max(maxWatched, video.currentTime);
        watchedSeconds = Math.floor(maxWatched);
        lastSafeTime = Math.max(lastSafeTime, video.currentTime);

        const totalRequired = requiredSeconds > 0 ? requiredSeconds : Math.ceil(video.duration);
        const progressPercent = Math.min(100, Math.floor((maxWatched / totalRequired) * 100));
        const remaining = Math.max(0, Math.ceil(totalRequired - maxWatched));

        bar.style.width = progressPercent + "%";

        if (!completed) {
            timer.innerText = remaining > 0
                ? "Tiempo restante del anuncio: " + remaining + " segundos"
                : "Anuncio completado. Ya puedes activar tu internet.";
        }

        if (maxWatched >= totalRequired) {
            unlockAccessButton();
        }
    });

    video.addEventListener("ended", function () {
        watchedSeconds = Math.max(
            watchedSeconds,
            Math.floor(video.duration || requiredSeconds || 1)
        );

        unlockAccessButton();
    });

    video.addEventListener("error", function () {
        timer.innerText = "No se pudo cargar el anuncio. Intenta recargar la página.";
    });

    video.muted = false;
    video.volume = 1.0;

    video.play().catch(function () {
        video.pause();
        video.currentTime = 0;

        timer.innerText =
            "Tu navegador bloqueó la reproducción automática con sonido. " +
            "Presiona ▶ para iniciar el anuncio.";
    });
}

button.addEventListener("click", async function () {
    if (!completed) {
        alert("Debes visualizar el anuncio completo antes de activar internet.");
        return;
    }

    if (!portalPayload.view_id || Number(portalPayload.view_id) <= 0) {
        alert("No se pudo registrar la vista del anuncio. Recarga la página e intenta nuevamente.");
        return;
    }

    button.disabled = true;
    button.style.opacity = "0.7";
    button.style.cursor = "wait";
    button.innerText = "Autorizando en MikroTik...";

    const secondsToSend = Math.max(
        1,
        Math.floor(watchedSeconds || maxWatched || requiredSeconds || 1)
    );

    const formData = new FormData();
    formData.append("view_id", portalPayload.view_id);
    formData.append("mac", portalPayload.mac || "");
    formData.append("ip", portalPayload.ip || "");
    formData.append("link_login", portalPayload.link_login || "");
    formData.append("link_orig", portalPayload.link_orig || "http://neverssl.com");
    formData.append("watched_seconds", secondsToSend);

    try {
        const response = await fetch("completar_anuncio.php", {
            method: "POST",
            body: formData,
            cache: "no-store"
        });

        const result = await response.json();

        if (result.success && result.login_url) {
            window.location.href = result.login_url;
            return;
        }

        alert("Error de MikroTik: " + (result.message || "No se pudo activar el acceso."));

        button.disabled = false;
        button.style.opacity = "1";
        button.style.cursor = "pointer";
        button.innerText = "Reintentar activación";

    } catch (error) {
        console.error(error);

        alert("Error conectando con el servidor AWS.");

        button.disabled = false;
        button.style.opacity = "1";
        button.style.cursor = "pointer";
        button.innerText = "Reintentar activación";
    }
});
</script>

</body>
</html>
