<?php
// mini_ad.php - Portal Publicitario Estilo Landing (Corregido)

require_once "../config/database.php";
require_once "../config/app.php";
require_once "../includes/functions.php";

$client_ip = get_client_ip();
$user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';

/*
|--------------------------------------------------------------------------
| AUTO-MIGRACIÓN DE BASE DE DATOS
|--------------------------------------------------------------------------
| Previene errores 404/500 en Apache creando las columnas faltantes 
| automáticamente si el administrador no las creó manualmente.
*/
try {
    $pdo->query("SELECT ad_type, is_premium FROM campaigns LIMIT 1");
} catch (Exception $e) {
    $pdo->exec("ALTER TABLE campaigns ADD COLUMN ad_type ENUM('video', 'flyer') DEFAULT 'video'");
    $pdo->exec("ALTER TABLE campaigns ADD COLUMN is_premium TINYINT(1) DEFAULT 0");
}
try {
    $pdo->exec("ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS renewed_at DATETIME NULL");
} catch (Exception $e) {
    // La columna ya existe o el motor no requiere migración.
}

/*
|--------------------------------------------------------------------------
| 1. SELECCIÓN DEL VIDEO PREMIUM (Espacio Superior)
|--------------------------------------------------------------------------
*/
$stmt_video = $pdo->prepare("
    SELECT campaigns.*, advertisers.business_name, COUNT(ad_views.id) AS total_views
    FROM campaigns
    INNER JOIN advertisers ON advertisers.id = campaigns.advertiser_id
    LEFT JOIN ad_views ON ad_views.campaign_id = campaigns.id
      AND ad_views.created_at >= COALESCE(campaigns.renewed_at, '1970-01-01')
    WHERE campaigns.active = 1
      AND advertisers.active = 1
      AND campaigns.ad_type = 'video'
      AND campaigns.is_premium = 1
      AND (campaigns.start_date IS NULL OR campaigns.start_date <= CURDATE())
      AND (campaigns.end_date IS NULL OR campaigns.end_date >= CURDATE())
    GROUP BY campaigns.id
    HAVING campaigns.max_views = 0 OR total_views < campaigns.max_views
    ORDER BY RAND()
    LIMIT 1
");
$stmt_video->execute();
$premium_video = $stmt_video->fetch();

// Fallback: Si no hay premium, busca cualquier video normal
if (!$premium_video) {
    $stmt_video_fallback = $pdo->prepare("
        SELECT campaigns.*, advertisers.business_name 
        FROM campaigns 
        INNER JOIN advertisers ON advertisers.id = campaigns.advertiser_id
        WHERE campaigns.active = 1 AND advertisers.active = 1 AND campaigns.ad_type = 'video'
        ORDER BY RAND() LIMIT 1
    ");
    $stmt_video_fallback->execute();
    $premium_video = $stmt_video_fallback->fetch();
}

/*
|--------------------------------------------------------------------------
| 2. SELECCIÓN DE FLYERS ESTÁNDAR (Mosaico Inferior)
|--------------------------------------------------------------------------
*/
$stmt_flyers = $pdo->prepare("
    SELECT campaigns.*, advertisers.business_name
    FROM campaigns
    INNER JOIN advertisers ON advertisers.id = campaigns.advertiser_id
    WHERE campaigns.active = 1
      AND advertisers.active = 1
      AND campaigns.ad_type = 'flyer'
      AND (campaigns.start_date IS NULL OR campaigns.start_date <= CURDATE())
      AND (campaigns.end_date IS NULL OR campaigns.end_date >= CURDATE())
    ORDER BY RAND()
    LIMIT 6
");
$stmt_flyers->execute();
$flyers = $stmt_flyers->fetchAll();

// Configuración del tiempo
$seconds_to_continue = 15; 
$view_id = 0;

if ($premium_video) {
    $insertView = $pdo->prepare("
        INSERT INTO ad_views 
        (campaign_id, router_id, client_mac, client_ip, user_agent, completed, watched_seconds)
        VALUES
        (:campaign_id, NULL, NULL, :client_ip, :user_agent, 0, 0)
    ");
    $insertView->execute([
        ':campaign_id' => $premium_video['id'],
        ':client_ip'   => $client_ip,
        ':user_agent'  => $user_agent
    ]);
    $view_id = $pdo->lastInsertId();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>MarfiNet Ads | Navegación Patrocinada</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        :root { --primary-color: #0066cc; --bg-dark: #111827; --card-bg: #1f2937; }
        body { font-family: system-ui, -apple-system, sans-serif; background-color: var(--bg-dark); color: #f3f4f6; margin: 0; padding: 0; }
        .landing-container { max-width: 600px; margin: 0 auto; padding: 15px; box-sizing: border-box; }
        
        /* Contenedor Premium de Video */
        .premium-video-box { background: #000; border-radius: 12px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.5); position: relative; margin-bottom: 20px; border: 2px solid var(--primary-color); }
        .video-player { width: 100%; display: block; aspect-ratio: 16/9; object-fit: cover; }
        .ad-branding-bar { padding: 10px 15px; background: rgba(0,0,0,0.8); display: flex; justify-content: space-between; align-items: center; font-size: 0.9em; }
        .badge-premium { background: gold; color: #000; padding: 2px 6px; font-weight: bold; border-radius: 4px; font-size: 0.8em; }
        
        /* Barra de Control Interactiva */
        .control-panel { background: var(--card-bg); border-radius: 10px; padding: 15px; text-align: center; margin-bottom: 25px; }
        .progress-container { background: #374151; height: 6px; border-radius: 3px; margin: 10px 0; overflow: hidden; }
        .progress-bar-fill { background: var(--primary-color); width: 0%; height: 100%; transition: width 0.2s linear; }
        .btn-access { width: 100%; padding: 12px; border: none; border-radius: 8px; font-size: 1em; font-weight: bold; cursor: not-allowed; background: #4b5563; color: #9ca3af; transition: all 0.3s ease; }
        .btn-access.ready { background: var(--primary-color); color: #fff; cursor: pointer; }
        
        /* Mosaico de Anuncios Secundarios */
        .flyers-section-title { font-size: 1.1em; font-weight: bold; margin-bottom: 12px; color: #9ca3af; text-transform: uppercase; letter-spacing: 0.05em; }
        .flyers-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 12px; }
        .flyer-card { background: var(--card-bg); border-radius: 8px; overflow: hidden; border: 1px solid #374151; }
        .flyer-img { width: 100%; aspect-ratio: 1/1; object-fit: cover; display: block; }
        .flyer-footer { padding: 8px; font-size: 0.8em; text-align: center; color: #e5e7eb; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    </style>
</head>
<body>

<div class="landing-container">

    <!-- SECCIÓN PREMIUM SUPERIOR -->
    <section class="premium-video-box">
        <div class="ad-branding-bar">
            <span>Anuncio: <strong><?= htmlspecialchars($premium_video['business_name'] ?? 'Patrocinador') ?></strong></span>
            <?php if (isset($premium_video['is_premium']) && $premium_video['is_premium'] == 1): ?>
                <span class="badge-premium">PREMIUM</span>
            <?php endif; ?>
        </div>
        
        <?php if ($premium_video && !empty($premium_video['video_url'])): ?>
            <!-- Se corrigió la variable a video_url para cargar el archivo correcto -->
            <video id="miniAdVideo" class="video-player" playsinline muted autoplay>
                <source src="<?= htmlspecialchars($premium_video['video_url']) ?>" type="video/mp4">
                Tu navegador no soporta reproducción de video.
            </video>
        <?php else: ?>
            <div class="video-player" style="display:flex; justify-content:center; align-items:center; background:#222;">
                <p>Cargando patrocinador...</p>
            </div>
        <?php endif; ?>
    </section>

    <!-- PANEL DE CONTROL Y ACCESO -->
    <div class="control-panel">
        <div id="adTimer">Iniciando anuncio obligatorio...</div>
        <div class="progress-container">
            <div id="adBarFill" class="progress-bar-fill"></div>
        </div>
        <button id="continueBrowsing" class="btn-access" disabled>Por favor espera...</button>
        <p style="font-size: 0.75em; color: #9ca3af; margin-top: 15px; line-height: 1.4;">
            <strong>Nota:</strong> Tu sesión gratuita tiene un límite de tiempo. Si te quedas sin internet después, escribe <strong>marfi.net</strong> en tu navegador para volver a conectarte.
        </p>
    </div>

    <!-- MOSAICO COMPLETO DE FLYERS LOCALES -->
    <?php if (!empty($flyers)): ?>
        <h2 class="flyers-section-title">Comercios Aliados de la Zona</h2>
        <section class="flyers-grid">
            <?php foreach ($flyers as $flyer): ?>
                <div class="flyer-card">
                    <!-- Se corrigió la variable a video_url para mostrar la imagen -->
                    <img src="<?= htmlspecialchars($flyer['video_url']) ?>" class="flyer-img" alt="Publicidad">
                    <div class="flyer-footer">
                        <?= htmlspecialchars($flyer['business_name']) ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

</div>

<script>
    const button = document.getElementById("continueBrowsing");
    const timer = document.getElementById("adTimer");
    const bar = document.getElementById("adBarFill");

    let requiredSeconds = <?= $seconds_to_continue ?>;
    let current = 0;

    const interval = setInterval(() => {
        current++;
        const remaining = Math.max(0, requiredSeconds - current);
        const percent = Math.min(100, Math.floor((current / requiredSeconds) * 100));

        timer.innerText = remaining > 0 
            ? "Puedes continuar en " + remaining + " segundos..." 
            : "Ya puedes continuar navegando.";
        
        bar.style.width = percent + "%";

        if (current >= requiredSeconds) {
            clearInterval(interval);
            button.disabled = false;
            button.classList.add("ready");
            button.innerText = "Activar Internet Gratis";
        }
    }, 1000);

    // RESTAURADA LÓGICA ORIGINAL: Redirige al test de red porque el MikroTik YA los logueó.
    button.addEventListener("click", () => {
        window.location.href = "http://neverssl.com";
    });

    // Forzar reproducción de video
    const video = document.getElementById("miniAdVideo");
    if (video) {
        video.play().catch(() => {
            video.muted = true;
            video.play().catch(() => {});
        });
    }

    // Registrar visualización original
    <?php if ($view_id > 0): ?>
    setTimeout(() => {
        fetch("registrar_mini_anuncio.php", {
            method: "POST",
            body: new URLSearchParams({
                view_id: "<?= $view_id ?>",
                watched_seconds: requiredSeconds
            })
        }).catch(e => console.log(e));
    }, requiredSeconds * 1000);
    <?php endif; ?>
</script>

</body>
</html>
