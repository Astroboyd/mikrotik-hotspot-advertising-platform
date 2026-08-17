<?php

require_once "../config/database.php";
require_once "../config/app.php";

if (file_exists("../includes/system_logger.php")) {
    require_once "../includes/system_logger.php";
}

function clean_admin_text($text) {
    return htmlspecialchars(trim((string)($text ?? "")), ENT_QUOTES, "UTF-8");
}

function admin_log_safe($pdo, $level, $module, $message, $context = null) {
    if (function_exists("system_log")) {
        system_log($pdo, $level, $module, $message, $context);
    } else {
        error_log($module . " | " . $message . " | " . json_encode($context));
    }
}

function safe_column_migration($pdo, $sql) {
    try {
        $pdo->exec($sql);
    } catch (Exception $e) {
        // No detenemos el panel si la columna ya existe o si el motor no soporta IF NOT EXISTS.
    }
}

function campaign_plan_label($plan) {
    if ($plan === "premium") {
        return "Premium";
    }

    if ($plan === "plus") {
        return "Plus+";
    }

    return "Básico";
}

function campaign_plan_class($plan) {
    if ($plan === "premium") {
        return "plan-premium";
    }

    if ($plan === "plus") {
        return "plan-plus";
    }

    return "plan-basic";
}

function media_label($mediaType) {
    return $mediaType === "video" ? "Video" : "Imagen";
}

function is_video_file($mediaType) {
    return $mediaType === "video";
}

function normalize_uploaded_files($field) {
    if (!isset($_FILES[$field])) {
        return [];
    }

    $files = $_FILES[$field];

    if (!is_array($files["name"])) {
        return [$files];
    }

    $normalized = [];
    $count = count($files["name"]);

    for ($i = 0; $i < $count; $i++) {
        $normalized[] = [
            "name" => $files["name"][$i] ?? "",
            "type" => $files["type"][$i] ?? "",
            "tmp_name" => $files["tmp_name"][$i] ?? "",
            "error" => $files["error"][$i] ?? UPLOAD_ERR_NO_FILE,
            "size" => $files["size"][$i] ?? 0,
        ];
    }

    return $normalized;
}

function detect_media_type_from_extension($extension) {
    $videoExtensions = ["mp4", "webm", "mov"];
    $imageExtensions = ["jpg", "jpeg", "png", "webp"];

    if (in_array($extension, $videoExtensions, true)) {
        return "video";
    }

    if (in_array($extension, $imageExtensions, true)) {
        return "image";
    }

    return "";
}

function create_safe_upload_name($businessName, $planType, $mediaType, $originalName) {
    $safeBusiness = preg_replace("/[^a-zA-Z0-9_-]/", "-", strtolower($businessName));
    $safeBusiness = trim($safeBusiness, "-");

    if ($safeBusiness === "") {
        $safeBusiness = "negocio";
    }

    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $unique = bin2hex(random_bytes(4));

    return "ad-" . $planType . "-" . $mediaType . "-" . $safeBusiness . "-" . date("Ymd-His") . "-" . $unique . "." . $extension;
}

function store_uploaded_media($file, $businessName, $planType, $requestedMediaType, $uploadDir, $publicUploadPath, &$errorMessage) {
    $errorMessage = "";

    if (($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $errorMessage = "Uno de los archivos no fue recibido correctamente.";
        return null;
    }

    $originalName = $file["name"] ?? "";
    $tmpName = $file["tmp_name"] ?? "";
    $fileSize = intval($file["size"] ?? 0);
    $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $detectedMediaType = detect_media_type_from_extension($extension);

    if ($detectedMediaType === "") {
        $errorMessage = "Formato no permitido en el archivo: " . $originalName;
        return null;
    }

    if ($planType === "premium" && $detectedMediaType !== "video") {
        $errorMessage = "El plan Premium solo puede usar videos como anuncio de activación.";
        return null;
    }

    if ($requestedMediaType !== "auto" && $requestedMediaType !== $detectedMediaType) {
        $errorMessage = "El archivo " . $originalName . " no coincide con el tipo seleccionado.";
        return null;
    }

    $maxVideoSize = 300 * 1024 * 1024;
    $maxImageSize = 15 * 1024 * 1024;

    if ($detectedMediaType === "video" && $fileSize > $maxVideoSize) {
        $errorMessage = "El video " . $originalName . " supera el tamaño máximo permitido de 300MB.";
        return null;
    }

    if ($detectedMediaType === "image" && $fileSize > $maxImageSize) {
        $errorMessage = "La imagen " . $originalName . " supera el tamaño máximo permitido de 15MB.";
        return null;
    }

    $fileName = create_safe_upload_name($businessName, $planType, $detectedMediaType, $originalName);
    $destination = $uploadDir . $fileName;

    if (!move_uploaded_file($tmpName, $destination)) {
        $errorMessage = "No se pudo mover el archivo " . $originalName . " al directorio uploads.";
        return null;
    }

    chmod($destination, 0664);

    return [
        "file_name" => $fileName,
        "original_name" => $originalName,
        "media_type" => $detectedMediaType,
        "media_url" => $publicUploadPath . $fileName,
        "real_path" => $destination,
    ];
}

function upload_real_path_from_url($mediaUrl, $uploadDir) {
    $path = parse_url((string)$mediaUrl, PHP_URL_PATH);

    if (!$path) {
        $path = (string)$mediaUrl;
    }

    $baseName = basename($path);

    if ($baseName === "" || $baseName === "." || $baseName === "..") {
        return null;
    }

    return rtrim($uploadDir, "/") . "/" . $baseName;
}

function current_date_or_null($dateValue) {
    $dateValue = trim((string)$dateValue);
    return $dateValue !== "" ? $dateValue : null;
}

safe_column_migration($pdo, "ALTER TABLE advertisers ADD COLUMN IF NOT EXISTS plan_name VARCHAR(100) NULL");
safe_column_migration($pdo, "ALTER TABLE advertisers ADD COLUMN IF NOT EXISTS package_description VARCHAR(255) NULL");
safe_column_migration($pdo, "ALTER TABLE advertisers ADD COLUMN IF NOT EXISTS max_videos INT DEFAULT 0");
safe_column_migration($pdo, "ALTER TABLE advertisers ADD COLUMN IF NOT EXISTS max_images INT DEFAULT 0");
safe_column_migration($pdo, "ALTER TABLE advertisers ADD COLUMN IF NOT EXISTS renewed_at DATETIME NULL");
safe_column_migration($pdo, "ALTER TABLE advertisers ADD COLUMN IF NOT EXISTS updated_at DATETIME NULL");
safe_column_migration($pdo, "ALTER TABLE advertisers ADD COLUMN IF NOT EXISTS active TINYINT(1) DEFAULT 1");

safe_column_migration($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS ad_type ENUM('video', 'flyer') DEFAULT 'video'");
safe_column_migration($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS is_premium TINYINT(1) DEFAULT 0");
safe_column_migration($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS plan_type ENUM('premium','plus','basic') DEFAULT 'basic'");
safe_column_migration($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS media_type ENUM('video','image') DEFAULT 'video'");
safe_column_migration($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS click_url VARCHAR(500) NULL");
safe_column_migration($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS display_order INT DEFAULT 0");
safe_column_migration($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS renewed_at DATETIME NULL");
safe_column_migration($pdo, "ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS updated_at DATETIME NULL");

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

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS campaign_renewals (
            id INT AUTO_INCREMENT PRIMARY KEY,
            campaign_id INT NOT NULL,
            advertiser_id INT NOT NULL,
            previous_start_date DATE NULL,
            previous_end_date DATE NULL,
            previous_max_views INT DEFAULT 0,
            renewed_by VARCHAR(100) NULL,
            notes VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_campaign_id (campaign_id),
            INDEX idx_advertiser_id (advertiser_id),
            INDEX idx_created_at (created_at)
        )
    ");
} catch (Exception $e) {
    admin_log_safe($pdo, "warning", "migration", "No se pudieron crear tablas de estadísticas/renovaciones.", [
        "error" => $e->getMessage()
    ]);
}

try {
    $pdo->exec("
        UPDATE campaigns
        SET plan_type = 'premium',
            media_type = 'video',
            ad_type = 'video',
            is_premium = 1
        WHERE is_premium = 1
    ");

    $pdo->exec("
        UPDATE campaigns
        SET plan_type = 'basic',
            media_type = 'image'
        WHERE ad_type = 'flyer'
          AND plan_type = 'basic'
    ");

    $pdo->exec("UPDATE campaigns SET renewed_at = NOW() WHERE renewed_at IS NULL");
    $pdo->exec("UPDATE advertisers SET renewed_at = NOW() WHERE renewed_at IS NULL");
} catch (Exception $e) {
    // No detenemos el panel por backfill.
}

$message = "";
$messageType = "ok";

$uploadDir = __DIR__ . "/../uploads/";
$publicUploadPath = "../uploads/";

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

/*
|--------------------------------------------------------------------------
| Actualizar negocio
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "update_business") {
    $advertiserId = intval($_POST["advertiser_id"] ?? 0);
    $businessName = trim($_POST["business_name"] ?? "");
    $contactName = trim($_POST["contact_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $planName = trim($_POST["plan_name"] ?? "");
    $packageDescription = trim($_POST["package_description"] ?? "");
    $maxVideos = max(0, intval($_POST["max_videos"] ?? 0));
    $maxImages = max(0, intval($_POST["max_images"] ?? 0));
    $active = intval($_POST["active"] ?? 1) === 1 ? 1 : 0;

    if ($advertiserId <= 0 || $businessName === "") {
        $message = "Debes seleccionar un negocio válido y colocar su nombre.";
        $messageType = "error";
    } else {
        try {
            $stmt = $pdo->prepare("
                UPDATE advertisers
                SET business_name = :business_name,
                    contact_name = :contact_name,
                    phone = :phone,
                    email = :email,
                    plan_name = :plan_name,
                    package_description = :package_description,
                    max_videos = :max_videos,
                    max_images = :max_images,
                    active = :active,
                    updated_at = NOW()
                WHERE id = :id
            ");

            $stmt->execute([
                ":business_name" => $businessName,
                ":contact_name" => $contactName,
                ":phone" => $phone,
                ":email" => $email,
                ":plan_name" => $planName !== "" ? $planName : null,
                ":package_description" => $packageDescription !== "" ? $packageDescription : null,
                ":max_videos" => $maxVideos,
                ":max_images" => $maxImages,
                ":active" => $active,
                ":id" => $advertiserId,
            ]);

            $message = "Negocio actualizado correctamente.";
            $messageType = "ok";
        } catch (Exception $e) {
            $message = "Error al actualizar el negocio: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

/*
|--------------------------------------------------------------------------
| Renovar negocio completo
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "renew_business") {
    $advertiserId = intval($_POST["advertiser_id"] ?? 0);
    $renewDays = max(0, intval($_POST["renew_days"] ?? 30));
    $endDateSql = $renewDays > 0 ? "DATE_ADD(CURDATE(), INTERVAL " . $renewDays . " DAY)" : "NULL";

    if ($advertiserId <= 0) {
        $message = "Negocio inválido para renovar.";
        $messageType = "error";
    } else {
        try {
            $pdo->beginTransaction();

            $pdo->exec("
                INSERT INTO campaign_renewals
                (campaign_id, advertiser_id, previous_start_date, previous_end_date, previous_max_views, renewed_by, notes)
                SELECT id, advertiser_id, start_date, end_date, max_views, 'admin', 'Renovación completa del negocio'
                FROM campaigns
                WHERE advertiser_id = " . intval($advertiserId)
            );

            $stmt = $pdo->prepare("
                UPDATE advertisers
                SET active = 1,
                    renewed_at = NOW(),
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([":id" => $advertiserId]);

            $stmt = $pdo->prepare("
                UPDATE campaigns
                SET active = 1,
                    renewed_at = NOW(),
                    start_date = CURDATE(),
                    end_date = $endDateSql,
                    updated_at = NOW()
                WHERE advertiser_id = :id
            ");
            $stmt->execute([":id" => $advertiserId]);

            $pdo->commit();

            $message = "Negocio renovado correctamente. Sus campañas vuelven a entrar en rotación.";
            $messageType = "ok";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = "Error al renovar el negocio: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

/*
|--------------------------------------------------------------------------
| Renovar campaña individual
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "renew_campaign") {
    $campaignId = intval($_POST["campaign_id"] ?? 0);
    $renewDays = max(0, intval($_POST["renew_days"] ?? 30));
    $endDateSql = $renewDays > 0 ? "DATE_ADD(CURDATE(), INTERVAL " . $renewDays . " DAY)" : "NULL";

    if ($campaignId <= 0) {
        $message = "Campaña inválida para renovar.";
        $messageType = "error";
    } else {
        try {
            $pdo->beginTransaction();

            $pdo->exec("
                INSERT INTO campaign_renewals
                (campaign_id, advertiser_id, previous_start_date, previous_end_date, previous_max_views, renewed_by, notes)
                SELECT id, advertiser_id, start_date, end_date, max_views, 'admin', 'Renovación individual de campaña'
                FROM campaigns
                WHERE id = " . intval($campaignId) . "
                LIMIT 1
            ");

            $stmt = $pdo->prepare("
                UPDATE campaigns
                SET active = 1,
                    renewed_at = NOW(),
                    start_date = CURDATE(),
                    end_date = $endDateSql,
                    updated_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([":id" => $campaignId]);

            $pdo->commit();

            $message = "Campaña renovada correctamente. El conteo del ciclo actual inicia de nuevo.";
            $messageType = "ok";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = "Error al renovar la campaña: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

/*
|--------------------------------------------------------------------------
| Activar / desactivar campaña
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "toggle_campaign") {
    $campaignId = intval($_POST["campaign_id"] ?? 0);

    if ($campaignId > 0) {
        try {
            $stmt = $pdo->prepare("UPDATE campaigns SET active = IF(active = 1, 0, 1), updated_at = NOW() WHERE id = :id");
            $stmt->execute([":id" => $campaignId]);

            $message = "Estado de la campaña actualizado correctamente.";
            $messageType = "ok";
        } catch (Exception $e) {
            $message = "Error al actualizar la campaña.";
            $messageType = "error";
        }
    }
}

/*
|--------------------------------------------------------------------------
| Eliminar campaña
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "delete_campaign") {
    $campaignId = intval($_POST["campaign_id"] ?? 0);

    if ($campaignId > 0) {
        try {
            $stmt = $pdo->prepare("
                SELECT
                    campaigns.id,
                    campaigns.title,
                    campaigns.video_url,
                    advertisers.business_name
                FROM campaigns
                INNER JOIN advertisers ON advertisers.id = campaigns.advertiser_id
                WHERE campaigns.id = :id
                LIMIT 1
            ");

            $stmt->execute([":id" => $campaignId]);
            $campaignToDelete = $stmt->fetch();

            if (!$campaignToDelete) {
                $message = "La campaña no existe o ya fue eliminada.";
                $messageType = "error";
            } else {
                $mediaUrl = $campaignToDelete["video_url"] ?? "";

                $pdo->beginTransaction();

                $stmt = $pdo->prepare("DELETE FROM ad_views WHERE campaign_id = :id");
                $stmt->execute([":id" => $campaignId]);

                $stmt = $pdo->prepare("DELETE FROM campaign_impressions WHERE campaign_id = :id");
                $stmt->execute([":id" => $campaignId]);

                $stmt = $pdo->prepare("DELETE FROM campaign_renewals WHERE campaign_id = :id");
                $stmt->execute([":id" => $campaignId]);

                $stmt = $pdo->prepare("DELETE FROM campaigns WHERE id = :id");
                $stmt->execute([":id" => $campaignId]);

                $pdo->commit();

                if (!empty($mediaUrl)) {
                    $possiblePath = upload_real_path_from_url($mediaUrl, $uploadDir);

                    if ($possiblePath && file_exists($possiblePath)) {
                        unlink($possiblePath);
                    }
                }

                $message = "Campaña eliminada correctamente.";
                $messageType = "ok";
            }
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $message = "Error al eliminar campaña: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

/*
|--------------------------------------------------------------------------
| Editar campaña
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "update_campaign") {
    $campaignId = intval($_POST["campaign_id"] ?? 0);
    $title = trim($_POST["title"] ?? "");
    $planType = trim($_POST["plan_type"] ?? "basic");
    $requestedMediaType = trim($_POST["media_type"] ?? "auto");
    $clickUrl = trim($_POST["click_url"] ?? "");
    $displayOrder = intval($_POST["display_order"] ?? 0);
    $durationSeconds = max(0, intval($_POST["duration_seconds"] ?? 0));
    $maxViews = max(0, intval($_POST["max_views"] ?? 0));
    $startDate = current_date_or_null($_POST["start_date"] ?? "");
    $endDate = current_date_or_null($_POST["end_date"] ?? "");
    $active = intval($_POST["active"] ?? 1) === 1 ? 1 : 0;

    $validPlans = ["premium", "plus", "basic"];
    $validMediaTypes = ["auto", "video", "image"];

    if (!in_array($planType, $validPlans, true)) {
        $planType = "basic";
    }

    if (!in_array($requestedMediaType, $validMediaTypes, true)) {
        $requestedMediaType = "auto";
    }

    if ($planType === "premium") {
        $requestedMediaType = "video";
    }

    if ($campaignId <= 0 || $title === "") {
        $message = "Campaña inválida o título vacío.";
        $messageType = "error";
    } else {
        try {
            $stmt = $pdo->prepare("
                SELECT campaigns.*, advertisers.business_name
                FROM campaigns
                INNER JOIN advertisers ON advertisers.id = campaigns.advertiser_id
                WHERE campaigns.id = :id
                LIMIT 1
            ");
            $stmt->execute([":id" => $campaignId]);
            $currentCampaign = $stmt->fetch();

            if (!$currentCampaign) {
                $message = "La campaña no existe.";
                $messageType = "error";
            } else {
                $newMediaUrl = $currentCampaign["video_url"];
                $newMediaType = $currentCampaign["media_type"] ?: ($currentCampaign["ad_type"] === "flyer" ? "image" : "video");
                $newUploadedPath = null;
                $oldFileToDelete = null;

                if (isset($_FILES["media"]) && ($_FILES["media"]["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $uploadError = "";
                    $stored = store_uploaded_media($_FILES["media"], $currentCampaign["business_name"], $planType, $requestedMediaType, $uploadDir, $publicUploadPath, $uploadError);

                    if (!$stored) {
                        throw new Exception($uploadError);
                    }

                    $newMediaUrl = $stored["media_url"];
                    $newMediaType = $stored["media_type"];
                    $newUploadedPath = $stored["real_path"];
                    $oldFileToDelete = upload_real_path_from_url($currentCampaign["video_url"], $uploadDir);
                }

                if ($planType === "premium" && $newMediaType !== "video") {
                    if ($newUploadedPath && file_exists($newUploadedPath)) {
                        unlink($newUploadedPath);
                    }

                    throw new Exception("El plan Premium debe tener un video. Reemplaza el archivo por un video o cambia el plan.");
                }

                $adType = $newMediaType === "image" ? "flyer" : "video";
                $isPremium = $planType === "premium" ? 1 : 0;

                $stmt = $pdo->prepare("
                    UPDATE campaigns
                    SET title = :title,
                        video_url = :video_url,
                        duration_seconds = :duration_seconds,
                        max_views = :max_views,
                        start_date = :start_date,
                        end_date = :end_date,
                        active = :active,
                        ad_type = :ad_type,
                        is_premium = :is_premium,
                        plan_type = :plan_type,
                        media_type = :media_type,
                        click_url = :click_url,
                        display_order = :display_order,
                        updated_at = NOW()
                    WHERE id = :id
                ");

                $stmt->execute([
                    ":title" => $title,
                    ":video_url" => $newMediaUrl,
                    ":duration_seconds" => $durationSeconds,
                    ":max_views" => $maxViews,
                    ":start_date" => $startDate,
                    ":end_date" => $endDate,
                    ":active" => $active,
                    ":ad_type" => $adType,
                    ":is_premium" => $isPremium,
                    ":plan_type" => $planType,
                    ":media_type" => $newMediaType,
                    ":click_url" => $clickUrl !== "" ? $clickUrl : null,
                    ":display_order" => $displayOrder,
                    ":id" => $campaignId,
                ]);

                if ($oldFileToDelete && file_exists($oldFileToDelete) && $oldFileToDelete !== $newUploadedPath) {
                    unlink($oldFileToDelete);
                }

                $message = "Campaña actualizada correctamente.";
                $messageType = "ok";
            }
        } catch (Exception $e) {
            $message = "Error al editar la campaña: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

/*
|--------------------------------------------------------------------------
| Subir material publicitario a negocio nuevo o existente
|--------------------------------------------------------------------------
*/
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "upload_campaign") {
    $advertiserId = intval($_POST["advertiser_id"] ?? 0);
    $businessName = trim($_POST["business_name"] ?? "");
    $contactName = trim($_POST["contact_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $planName = trim($_POST["plan_name"] ?? "");
    $packageDescription = trim($_POST["package_description"] ?? "");
    $maxVideos = max(0, intval($_POST["max_videos"] ?? 0));
    $maxImages = max(0, intval($_POST["max_images"] ?? 0));

    $title = trim($_POST["title"] ?? "");
    $planType = trim($_POST["plan_type"] ?? "basic");
    $requestedMediaType = trim($_POST["media_type"] ?? "auto");
    $clickUrl = trim($_POST["click_url"] ?? "");
    $displayOrder = intval($_POST["display_order"] ?? 0);
    $durationSeconds = max(0, intval($_POST["duration_seconds"] ?? 0));
    $maxViews = max(0, intval($_POST["max_views"] ?? 0));
    $startDate = current_date_or_null($_POST["start_date"] ?? "");
    $endDate = current_date_or_null($_POST["end_date"] ?? "");

    $validPlans = ["premium", "plus", "basic"];
    $validMediaTypes = ["auto", "video", "image"];

    if (!in_array($planType, $validPlans, true)) {
        $planType = "basic";
    }

    if (!in_array($requestedMediaType, $validMediaTypes, true)) {
        $requestedMediaType = "auto";
    }

    if ($planType === "premium") {
        $requestedMediaType = "video";
    }

    $uploadedFiles = normalize_uploaded_files("media");
    $uploadedFiles = array_values(array_filter($uploadedFiles, function ($file) {
        return ($file["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    }));

    if ($advertiserId <= 0 && $businessName === "") {
        $message = "Debes seleccionar un negocio existente o crear uno nuevo.";
        $messageType = "error";
    } elseif ($title === "") {
        $message = "Debes colocar un título base para el material publicitario.";
        $messageType = "error";
    } elseif (empty($uploadedFiles)) {
        $message = "Debes seleccionar al menos un video o imagen.";
        $messageType = "error";
    } else {
        $storedFiles = [];

        try {
            $pdo->beginTransaction();

            if ($advertiserId > 0) {
                $stmt = $pdo->prepare("SELECT * FROM advertisers WHERE id = :id LIMIT 1");
                $stmt->execute([":id" => $advertiserId]);
                $advertiser = $stmt->fetch();

                if (!$advertiser) {
                    throw new Exception("El negocio seleccionado no existe.");
                }

                $businessName = $advertiser["business_name"];
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO advertisers
                    (business_name, contact_name, phone, email, active, plan_name, package_description, max_videos, max_images, renewed_at, updated_at)
                    VALUES
                    (:business_name, :contact_name, :phone, :email, 1, :plan_name, :package_description, :max_videos, :max_images, NOW(), NOW())
                ");

                $stmt->execute([
                    ":business_name" => $businessName,
                    ":contact_name" => $contactName,
                    ":phone" => $phone,
                    ":email" => $email,
                    ":plan_name" => $planName !== "" ? $planName : null,
                    ":package_description" => $packageDescription !== "" ? $packageDescription : null,
                    ":max_videos" => $maxVideos,
                    ":max_images" => $maxImages,
                ]);

                $advertiserId = intval($pdo->lastInsertId());
            }

            $createdCount = 0;

            foreach ($uploadedFiles as $index => $file) {
                $uploadError = "";
                $stored = store_uploaded_media($file, $businessName, $planType, $requestedMediaType, $uploadDir, $publicUploadPath, $uploadError);

                if (!$stored) {
                    throw new Exception($uploadError);
                }

                $storedFiles[] = $stored["real_path"];

                $mediaType = $stored["media_type"];
                $mediaUrl = $stored["media_url"];
                $adType = $mediaType === "image" ? "flyer" : "video";
                $isPremium = $planType === "premium" ? 1 : 0;
                $campaignTitle = count($uploadedFiles) > 1
                    ? $title . " - " . pathinfo($stored["original_name"], PATHINFO_FILENAME)
                    : $title;

                $stmt = $pdo->prepare("
                    INSERT INTO campaigns
                    (
                        advertiser_id,
                        title,
                        video_url,
                        duration_seconds,
                        max_views,
                        start_date,
                        end_date,
                        active,
                        ad_type,
                        is_premium,
                        plan_type,
                        media_type,
                        click_url,
                        display_order,
                        renewed_at,
                        updated_at
                    )
                    VALUES
                    (
                        :advertiser_id,
                        :title,
                        :video_url,
                        :duration_seconds,
                        :max_views,
                        :start_date,
                        :end_date,
                        1,
                        :ad_type,
                        :is_premium,
                        :plan_type,
                        :media_type,
                        :click_url,
                        :display_order,
                        NOW(),
                        NOW()
                    )
                ");

                $stmt->execute([
                    ":advertiser_id" => $advertiserId,
                    ":title" => $campaignTitle,
                    ":video_url" => $mediaUrl,
                    ":duration_seconds" => $durationSeconds,
                    ":max_views" => $maxViews,
                    ":start_date" => $startDate,
                    ":end_date" => $endDate,
                    ":ad_type" => $adType,
                    ":is_premium" => $isPremium,
                    ":plan_type" => $planType,
                    ":media_type" => $mediaType,
                    ":click_url" => $clickUrl !== "" ? $clickUrl : null,
                    ":display_order" => $displayOrder,
                ]);

                $createdCount++;
            }

            $pdo->commit();

            $message = $createdCount === 1
                ? "Material publicitario agregado correctamente al negocio."
                : $createdCount . " materiales publicitarios agregados correctamente al negocio.";
            $messageType = "ok";
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            foreach ($storedFiles as $storedPath) {
                if (file_exists($storedPath)) {
                    unlink($storedPath);
                }
            }

            $message = "Error al guardar el material: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

/*
|--------------------------------------------------------------------------
| Estadísticas generales
|--------------------------------------------------------------------------
*/
$totalViews = intval($pdo->query("SELECT COUNT(*) FROM ad_views")->fetchColumn());
$completedViews = intval($pdo->query("SELECT COUNT(*) FROM ad_views WHERE completed = 1")->fetchColumn());
$totalCampaigns = intval($pdo->query("SELECT COUNT(*) FROM campaigns")->fetchColumn());
$activeCampaigns = intval($pdo->query("SELECT COUNT(*) FROM campaigns WHERE active = 1")->fetchColumn());
$totalAdvertisers = intval($pdo->query("SELECT COUNT(*) FROM advertisers")->fetchColumn());

try {
    $totalImpressions = intval($pdo->query("SELECT COUNT(*) FROM campaign_impressions")->fetchColumn());
} catch (Exception $e) {
    $totalImpressions = 0;
}

$completionRate = $totalViews > 0 ? round(($completedViews / $totalViews) * 100, 1) : 0;

/*
|--------------------------------------------------------------------------
| Negocios con estadísticas agrupadas
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT
        advertisers.id,
        advertisers.business_name,
        advertisers.contact_name,
        advertisers.phone,
        advertisers.email,
        advertisers.active,
        advertisers.plan_name,
        advertisers.package_description,
        advertisers.max_videos,
        advertisers.max_images,
        advertisers.renewed_at,
        (
            SELECT COUNT(*)
            FROM campaigns
            WHERE campaigns.advertiser_id = advertisers.id
        ) AS total_campaigns,
        (
            SELECT COUNT(*)
            FROM campaigns
            WHERE campaigns.advertiser_id = advertisers.id
              AND campaigns.active = 1
        ) AS active_campaigns,
        (
            SELECT COUNT(*)
            FROM campaigns
            WHERE campaigns.advertiser_id = advertisers.id
              AND campaigns.media_type = 'video'
        ) AS total_videos,
        (
            SELECT COUNT(*)
            FROM campaigns
            WHERE campaigns.advertiser_id = advertisers.id
              AND campaigns.media_type = 'image'
        ) AS total_images,
        (
            SELECT COUNT(*)
            FROM campaign_impressions
            INNER JOIN campaigns ON campaigns.id = campaign_impressions.campaign_id
            WHERE campaigns.advertiser_id = advertisers.id
        ) AS total_impressions,
        (
            SELECT COUNT(*)
            FROM ad_views
            INNER JOIN campaigns ON campaigns.id = ad_views.campaign_id
            WHERE campaigns.advertiser_id = advertisers.id
        ) AS total_views,
        (
            SELECT COUNT(*)
            FROM ad_views
            INNER JOIN campaigns ON campaigns.id = ad_views.campaign_id
            WHERE campaigns.advertiser_id = advertisers.id
              AND ad_views.completed = 1
        ) AS completed_views,
        (
            SELECT COUNT(*)
            FROM ad_views
            INNER JOIN campaigns ON campaigns.id = ad_views.campaign_id
            WHERE campaigns.advertiser_id = advertisers.id
              AND ad_views.created_at >= COALESCE(campaigns.renewed_at, advertisers.renewed_at, '1970-01-01')
        ) AS current_views,
        (
            SELECT COUNT(*)
            FROM ad_views
            INNER JOIN campaigns ON campaigns.id = ad_views.campaign_id
            WHERE campaigns.advertiser_id = advertisers.id
              AND ad_views.completed = 1
              AND ad_views.created_at >= COALESCE(campaigns.renewed_at, advertisers.renewed_at, '1970-01-01')
        ) AS current_completed_views
    FROM advertisers
    ORDER BY advertisers.business_name ASC
");
$advertisers = $stmt->fetchAll();

/*
|--------------------------------------------------------------------------
| Materiales / campañas con estadísticas
|--------------------------------------------------------------------------
*/
$stmt = $pdo->query("
    SELECT
        campaigns.id,
        campaigns.advertiser_id,
        campaigns.title,
        campaigns.video_url,
        campaigns.duration_seconds,
        campaigns.max_views,
        campaigns.active,
        campaigns.start_date,
        campaigns.end_date,
        campaigns.ad_type,
        campaigns.is_premium,
        campaigns.plan_type,
        campaigns.media_type,
        campaigns.click_url,
        campaigns.display_order,
        campaigns.renewed_at,
        advertisers.business_name,
        advertisers.phone,
        advertisers.email,
        (
            SELECT COUNT(*)
            FROM ad_views
            WHERE ad_views.campaign_id = campaigns.id
        ) AS total_views,
        (
            SELECT COUNT(*)
            FROM ad_views
            WHERE ad_views.campaign_id = campaigns.id
              AND ad_views.completed = 1
        ) AS completed_views,
        (
            SELECT COUNT(*)
            FROM ad_views
            WHERE ad_views.campaign_id = campaigns.id
              AND ad_views.created_at >= COALESCE(campaigns.renewed_at, '1970-01-01')
        ) AS current_views,
        (
            SELECT COUNT(*)
            FROM ad_views
            WHERE ad_views.campaign_id = campaigns.id
              AND ad_views.completed = 1
              AND ad_views.created_at >= COALESCE(campaigns.renewed_at, '1970-01-01')
        ) AS current_completed_views,
        (
            SELECT COUNT(*)
            FROM campaign_impressions
            WHERE campaign_impressions.campaign_id = campaigns.id
        ) AS total_impressions,
        (
            SELECT COUNT(*)
            FROM campaign_impressions
            WHERE campaign_impressions.campaign_id = campaigns.id
              AND campaign_impressions.created_at >= COALESCE(campaigns.renewed_at, '1970-01-01')
        ) AS current_impressions
    FROM campaigns
    INNER JOIN advertisers ON advertisers.id = campaigns.advertiser_id
    ORDER BY advertisers.business_name ASC, campaigns.id DESC
");

$campaigns = $stmt->fetchAll();
$campaignsByAdvertiser = [];

foreach ($campaigns as $campaign) {
    $campaignsByAdvertiser[intval($campaign["advertiser_id"])][] = $campaign;
}

/*
|--------------------------------------------------------------------------
| Últimas visualizaciones
|--------------------------------------------------------------------------
*/
$recentViews = [];

try {
    $stmt = $pdo->query("
        SELECT
            ad_views.id,
            ad_views.client_ip,
            ad_views.completed,
            ad_views.watched_seconds,
            ad_views.created_at,
            campaigns.title,
            advertisers.business_name
        FROM ad_views
        INNER JOIN campaigns ON campaigns.id = ad_views.campaign_id
        INNER JOIN advertisers ON advertisers.id = campaigns.advertiser_id
        ORDER BY ad_views.id DESC
        LIMIT 10
    ");

    $recentViews = $stmt->fetchAll();
} catch (Exception $e) {
    $recentViews = [];
}

/*
|--------------------------------------------------------------------------
| Errores del sistema
|--------------------------------------------------------------------------
*/
$systemLogs = [];

try {
    $stmt = $pdo->query("
        SELECT
            id,
            level,
            module,
            message,
            context,
            ip_address,
            created_at
        FROM system_logs
        ORDER BY id DESC
        LIMIT 30
    ");

    $systemLogs = $stmt->fetchAll();
} catch (Exception $e) {
    $systemLogs = [];
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Admin | MarfiNet Ads</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <link rel="stylesheet" href="../public/assets/css/admin.css?v=20260615a">
    <link rel="stylesheet" href="../public/assets/css/admin-plans.css?v=20260707a">
    <link rel="stylesheet" href="../public/assets/css/admin-business.css?v=20260804a">
</head>
<body>

<div class="admin-layout">

    <aside class="sidebar">
        <div class="brand">
            <div class="brand-icon">M</div>
            <div>
                <strong>MarfiNet Ads</strong>
                <span>Panel administrativo</span>
            </div>
        </div>

        <nav>
            <a href="#resumen" class="active">Resumen</a>
            <a href="#subir">Agregar material</a>
            <a href="#negocios">Negocios</a>
            <a href="#visitas">Últimas visitas</a>
            <a href="#errores">Errores del sistema</a>
            <a href="export_estadisticas.php">Exportar CSV general</a>
            <a href="../public/portal.php" target="_blank">Ver portal público</a>
            <a href="errores.php">Panel de errores</a>
        </nav>

        <div class="sidebar-credit">
            <span>Desarrollado por</span>
            <strong>Mint Evolution</strong>
        </div>
    </aside>

    <main class="content">

        <header class="topbar">
            <div>
                <p>Administración</p>
                <h1>Dashboard MarfiNet Ads</h1>
            </div>

            <div class="topbar-actions">
                <a class="topbar-button" href="export_estadisticas.php">
                    Exportar estadísticas
                </a>
                <a class="topbar-button" href="../public/portal.php" target="_blank">
                    Abrir portal
                </a>
            </div>
        </header>

        <?php if ($message !== ""): ?>
            <div class="alert <?= $messageType === "error" ? "alert-error" : "alert-ok" ?>">
                <?= clean_admin_text($message) ?>
            </div>
        <?php endif; ?>

        <section id="resumen" class="stats-grid">
            <article>
                <span>Impresiones</span>
                <strong><?= $totalImpressions ?></strong>
                <p>Anuncios mostrados en portal</p>
            </article>

            <article>
                <span>Activaciones</span>
                <strong><?= $completedViews ?></strong>
                <p><?= $completionRate ?>% de finalización</p>
            </article>

            <article>
                <span>Materiales activos</span>
                <strong><?= $activeCampaigns ?></strong>
                <p><?= $totalCampaigns ?> materiales totales</p>
            </article>

            <article>
                <span>Negocios</span>
                <strong><?= $totalAdvertisers ?></strong>
                <p>Clientes publicitarios registrados</p>
            </article>
        </section>

        <section id="subir" class="panel-card">
            <div class="section-title">
                <div>
                    <p>Nuevo material</p>
                    <h2>Agregar videos o imágenes a un negocio</h2>
                </div>
                <span>Negocio + varios materiales</span>
            </div>

            <form class="upload-form" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="upload_campaign">

                <div class="form-grid">
                    <label class="full">
                        Seleccionar negocio existente
                        <select name="advertiser_id" id="advertiserSelect">
                            <option value="0">Crear negocio nuevo</option>
                            <?php foreach ($advertisers as $advertiser): ?>
                                <option value="<?= intval($advertiser["id"]) ?>">
                                    <?= clean_admin_text($advertiser["business_name"]) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="plan-help">Si eliges un negocio existente, los archivos se agregan dentro de ese negocio.</small>
                    </label>

                    <label class="new-business-field">
                        Nombre del negocio nuevo
                        <input type="text" name="business_name" id="businessNameInput" placeholder="Ej: Mint Evolution">
                    </label>

                    <label class="new-business-field">
                        Contacto
                        <input type="text" name="contact_name" placeholder="Nombre del encargado">
                    </label>

                    <label class="new-business-field">
                        Teléfono
                        <input type="text" name="phone" placeholder="Número de contacto">
                    </label>

                    <label class="new-business-field">
                        Correo
                        <input type="email" name="email" placeholder="correo@negocio.com">
                    </label>

                    <label class="new-business-field">
                        Plan contratado del negocio
                        <input type="text" name="plan_name" placeholder="Ej: Plan Premium 2 videos + carrusel">
                    </label>

                    <label class="new-business-field">
                        Máximo videos contratados
                        <input type="number" name="max_videos" value="0" min="0">
                    </label>

                    <label class="new-business-field">
                        Máximo imágenes contratadas
                        <input type="number" name="max_images" value="0" min="0">
                    </label>

                    <label class="full new-business-field">
                        Descripción del paquete
                        <input type="text" name="package_description" placeholder="Ej: 2 videos + carrusel de 5 imágenes por 30 días">
                    </label>

                    <label class="full">
                        Título base del material
                        <input type="text" name="title" placeholder="Ej: Promoción agosto / Carrusel menú / Video institucional" required>
                        <small>Si subes varios archivos, el sistema creará un material por archivo dentro del mismo negocio.</small>
                    </label>

                    <div class="full plan-row">
                        <label>
                            Plan del material
                            <select name="plan_type" id="planType">
                                <option value="premium">Premium - mayor prioridad</option>
                                <option value="plus">Plus+ - destacado</option>
                                <option value="basic" selected>Básico - aparición menor</option>
                            </select>
                            <small class="plan-help">Premium solo acepta video. Plus+ y Básico aceptan video o imagen.</small>
                        </label>

                        <label>
                            Tipo de archivo
                            <select name="media_type" id="mediaType">
                                <option value="auto" selected>Detectar automático</option>
                                <option value="image">Solo imágenes</option>
                                <option value="video">Solo videos</option>
                            </select>
                            <small class="plan-help">Para carrusel de imágenes usa “Solo imágenes” o “Detectar automático”.</small>
                        </label>

                        <label>
                            Prioridad visual
                            <input type="number" name="display_order" value="0" min="0">
                            <small class="plan-help">Mayor número aparece primero.</small>
                        </label>
                    </div>

                    <label>
                        Segundos obligatorios
                        <input type="number" name="duration_seconds" value="0" min="0">
                        <small>En videos de activación, 0 significa video completo.</small>
                    </label>

                    <label>
                        Máximo de vistas del ciclo
                        <input type="number" name="max_views" value="0" min="0">
                        <small>0 significa sin límite. Al renovar, el conteo del ciclo reinicia.</small>
                    </label>

                    <label>
                        Fecha inicio
                        <input type="date" name="start_date">
                    </label>

                    <label>
                        Fecha fin
                        <input type="date" name="end_date">
                    </label>

                    <label class="full">
                        Enlace opcional
                        <input type="url" name="click_url" placeholder="https://negocio.com o red social">
                        <small class="plan-help">Se guarda para futuras métricas/clicks.</small>
                    </label>

                    <label class="full file-box">
                        Archivos publicitarios
                        <input type="file" name="media[]" id="mediaInput" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime" multiple required>
                        <small class="plan-help">Puedes seleccionar varios videos o varias imágenes. Videos: MP4, WEBM, MOV. Imágenes: JPG, PNG, WEBP.</small>
                    </label>
                </div>

                <button type="submit" class="primary-button">
                    Agregar material al negocio
                </button>

                <p class="form-note">
                    Ejemplo: crea el negocio “Mint Evolution” una sola vez y luego sube allí sus 2 videos y su carrusel de imágenes.
                    Las estadísticas se agrupan por negocio y también por cada material.
                </p>
            </form>
        </section>

        <section id="negocios" class="panel-card">
            <div class="section-title">
                <div>
                    <p>Clientes publicitarios</p>
                    <h2>Negocios y materiales registrados</h2>
                </div>
                <span><?= count($advertisers) ?> negocios</span>
            </div>

            <div class="business-list">
                <?php if (empty($advertisers)): ?>
                    <div class="empty-state">
                        No hay negocios registrados todavía.
                    </div>
                <?php endif; ?>

                <?php foreach ($advertisers as $advertiser): ?>
                    <?php
                        $advertiserId = intval($advertiser["id"]);
                        $businessCampaigns = $campaignsByAdvertiser[$advertiserId] ?? [];
                        $businessViews = intval($advertiser["total_views"] ?? 0);
                        $businessCompleted = intval($advertiser["completed_views"] ?? 0);
                        $businessRate = $businessViews > 0 ? round(($businessCompleted / $businessViews) * 100, 1) : 0;
                        $maxVideos = intval($advertiser["max_videos"] ?? 0);
                        $maxImages = intval($advertiser["max_images"] ?? 0);
                        $totalVideos = intval($advertiser["total_videos"] ?? 0);
                        $totalImages = intval($advertiser["total_images"] ?? 0);
                    ?>

                    <article class="business-card">
                        <div class="business-header">
                            <div>
                                <span class="business-label">Negocio #<?= $advertiserId ?></span>
                                <h3><?= clean_admin_text($advertiser["business_name"]) ?></h3>
                                <p>
                                    <?= clean_admin_text($advertiser["plan_name"] ?: "Sin plan comercial definido") ?>
                                    <?php if (!empty($advertiser["package_description"])): ?>
                                        · <?= clean_admin_text($advertiser["package_description"]) ?>
                                    <?php endif; ?>
                                </p>
                            </div>

                            <span class="status <?= intval($advertiser["active"]) === 1 ? "on" : "off" ?>">
                                <?= intval($advertiser["active"]) === 1 ? "Activo" : "Pausado" ?>
                            </span>
                        </div>

                        <div class="business-stats mini-stats">
                            <div>
                                <span>Materiales</span>
                                <strong><?= intval($advertiser["total_campaigns"] ?? 0) ?></strong>
                            </div>
                            <div>
                                <span>Videos</span>
                                <strong><?= $totalVideos ?><?= $maxVideos > 0 ? "/" . $maxVideos : "" ?></strong>
                            </div>
                            <div>
                                <span>Imágenes</span>
                                <strong><?= $totalImages ?><?= $maxImages > 0 ? "/" . $maxImages : "" ?></strong>
                            </div>
                            <div>
                                <span>Impresiones</span>
                                <strong><?= intval($advertiser["total_impressions"] ?? 0) ?></strong>
                            </div>
                            <div>
                                <span>Activaciones</span>
                                <strong><?= $businessCompleted ?></strong>
                            </div>
                            <div>
                                <span>Conversión</span>
                                <strong><?= $businessRate ?>%</strong>
                            </div>
                        </div>

                        <?php if (($maxVideos > 0 && $totalVideos >= $maxVideos) || ($maxImages > 0 && $totalImages >= $maxImages)): ?>
                            <div class="business-warning">
                                Este negocio ya alcanzó o igualó parte del paquete contratado. Puedes seguir agregando material si el cliente contrató un extra.
                            </div>
                        <?php endif; ?>

                        <div class="business-actions">
                            <form method="POST" class="inline-renew-form" onsubmit="return confirm('¿Renovar todo este negocio y reactivar sus campañas?');">
                                <input type="hidden" name="action" value="renew_business">
                                <input type="hidden" name="advertiser_id" value="<?= $advertiserId ?>">
                                <label>
                                    Días
                                    <input type="number" name="renew_days" value="30" min="0">
                                </label>
                                <button type="submit" class="primary-button small-button">Renovar negocio</button>
                            </form>

                            <a class="secondary-button small-link" href="export_estadisticas.php?scope=business&advertiser_id=<?= $advertiserId ?>">
                                Exportar estadísticas del negocio
                            </a>
                        </div>

                        <details class="business-edit">
                            <summary>Editar datos del negocio</summary>

                            <form method="POST" class="edit-form">
                                <input type="hidden" name="action" value="update_business">
                                <input type="hidden" name="advertiser_id" value="<?= $advertiserId ?>">

                                <div class="form-grid compact-grid">
                                    <label>
                                        Nombre del negocio
                                        <input type="text" name="business_name" value="<?= clean_admin_text($advertiser["business_name"]) ?>" required>
                                    </label>

                                    <label>
                                        Contacto
                                        <input type="text" name="contact_name" value="<?= clean_admin_text($advertiser["contact_name"]) ?>">
                                    </label>

                                    <label>
                                        Teléfono
                                        <input type="text" name="phone" value="<?= clean_admin_text($advertiser["phone"]) ?>">
                                    </label>

                                    <label>
                                        Correo
                                        <input type="email" name="email" value="<?= clean_admin_text($advertiser["email"]) ?>">
                                    </label>

                                    <label>
                                        Plan contratado
                                        <input type="text" name="plan_name" value="<?= clean_admin_text($advertiser["plan_name"]) ?>">
                                    </label>

                                    <label>
                                        Estado
                                        <select name="active">
                                            <option value="1" <?= intval($advertiser["active"]) === 1 ? "selected" : "" ?>>Activo</option>
                                            <option value="0" <?= intval($advertiser["active"]) === 0 ? "selected" : "" ?>>Pausado</option>
                                        </select>
                                    </label>

                                    <label>
                                        Máximo videos contratados
                                        <input type="number" name="max_videos" value="<?= intval($advertiser["max_videos"] ?? 0) ?>" min="0">
                                    </label>

                                    <label>
                                        Máximo imágenes contratadas
                                        <input type="number" name="max_images" value="<?= intval($advertiser["max_images"] ?? 0) ?>" min="0">
                                    </label>

                                    <label class="full">
                                        Descripción del paquete
                                        <input type="text" name="package_description" value="<?= clean_admin_text($advertiser["package_description"]) ?>">
                                    </label>
                                </div>

                                <button type="submit" class="secondary-button">Guardar negocio</button>
                            </form>
                        </details>

                        <div class="campaign-list nested-campaigns">
                            <?php if (empty($businessCampaigns)): ?>
                                <div class="empty-state">Este negocio aún no tiene materiales publicitarios.</div>
                            <?php endif; ?>

                            <?php foreach ($businessCampaigns as $campaign): ?>
                                <?php
                                    $campaignViews = intval($campaign["total_views"] ?? 0);
                                    $campaignCompleted = intval($campaign["completed_views"] ?? 0);
                                    $campaignCurrentViews = intval($campaign["current_views"] ?? 0);
                                    $campaignCurrentCompleted = intval($campaign["current_completed_views"] ?? 0);
                                    $campaignRate = $campaignViews > 0 ? round(($campaignCompleted / $campaignViews) * 100, 1) : 0;
                                    $campaignCurrentRate = $campaignCurrentViews > 0 ? round(($campaignCurrentCompleted / $campaignCurrentViews) * 100, 1) : 0;
                                    $campaignPlan = $campaign["plan_type"] ?: (intval($campaign["is_premium"]) === 1 ? "premium" : "basic");
                                    $campaignMedia = $campaign["media_type"] ?: ($campaign["ad_type"] === "flyer" ? "image" : "video");
                                    $campaignImpressions = intval($campaign["total_impressions"] ?? 0);
                                    $campaignCurrentImpressions = intval($campaign["current_impressions"] ?? 0);
                                ?>

                                <article class="campaign-card compact-campaign-card">
                                    <div class="campaign-video media-preview">
                                        <?php if (is_video_file($campaignMedia)): ?>
                                            <video controls preload="metadata">
                                                <source src="<?= clean_admin_text($campaign["video_url"]) ?>" type="video/mp4">
                                            </video>
                                        <?php else: ?>
                                            <img src="<?= clean_admin_text($campaign["video_url"]) ?>" alt="<?= clean_admin_text($campaign["title"]) ?>">
                                        <?php endif; ?>
                                    </div>

                                    <div class="campaign-info">
                                        <div class="campaign-head">
                                            <div>
                                                <span class="business-name">Material #<?= intval($campaign["id"]) ?></span>
                                                <h3><?= clean_admin_text($campaign["title"]) ?></h3>

                                                <span class="plan-badge <?= campaign_plan_class($campaignPlan) ?>">
                                                    <?= campaign_plan_label($campaignPlan) ?>
                                                </span>

                                                <span class="media-badge">
                                                    <?= media_label($campaignMedia) ?>
                                                </span>
                                            </div>

                                            <span class="status <?= intval($campaign["active"]) === 1 ? "on" : "off" ?>">
                                                <?= intval($campaign["active"]) === 1 ? "Activa" : "Pausada" ?>
                                            </span>
                                        </div>

                                        <div class="mini-stats">
                                            <div>
                                                <span>Imp. históricas</span>
                                                <strong><?= $campaignImpressions ?></strong>
                                            </div>

                                            <div>
                                                <span>Imp. ciclo</span>
                                                <strong><?= $campaignCurrentImpressions ?></strong>
                                            </div>

                                            <div>
                                                <span>Activaciones</span>
                                                <strong><?= $campaignCompleted ?></strong>
                                            </div>

                                            <div>
                                                <span>Ciclo actual</span>
                                                <strong><?= $campaignCurrentCompleted ?></strong>
                                            </div>

                                            <div>
                                                <span>Conv. hist.</span>
                                                <strong><?= $campaignRate ?>%</strong>
                                            </div>

                                            <div>
                                                <span>Conv. ciclo</span>
                                                <strong><?= $campaignCurrentRate ?>%</strong>
                                            </div>
                                        </div>

                                        <div class="campaign-meta">
                                            <span>Duración: <?= intval($campaign["duration_seconds"]) === 0 ? "Completo/Libre" : intval($campaign["duration_seconds"]) . "s" ?></span>
                                            <span>Límite ciclo: <?= intval($campaign["max_views"]) === 0 ? "∞" : intval($campaign["max_views"]) ?></span>
                                            <span>Inicio: <?= $campaign["start_date"] ?: "Sin fecha" ?></span>
                                            <span>Fin: <?= $campaign["end_date"] ?: "Sin fecha" ?></span>
                                            <span>Renovada: <?= $campaign["renewed_at"] ?: "Sin renovar" ?></span>
                                            <span>Prioridad: <?= intval($campaign["display_order"]) ?></span>
                                        </div>

                                        <div class="campaign-actions">
                                            <form method="POST">
                                                <input type="hidden" name="action" value="toggle_campaign">
                                                <input type="hidden" name="campaign_id" value="<?= intval($campaign["id"]) ?>">

                                                <button type="submit" class="secondary-button">
                                                    <?= intval($campaign["active"]) === 1 ? "Pausar" : "Activar" ?>
                                                </button>
                                            </form>

                                            <form method="POST" class="inline-renew-form" onsubmit="return confirm('¿Renovar esta campaña?');">
                                                <input type="hidden" name="action" value="renew_campaign">
                                                <input type="hidden" name="campaign_id" value="<?= intval($campaign["id"]) ?>">
                                                <input type="number" name="renew_days" value="30" min="0" title="Días de renovación">
                                                <button type="submit" class="primary-button small-button">Renovar</button>
                                            </form>

                                            <form method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar este material? Se eliminarán también sus visitas e impresiones registradas.');">
                                                <input type="hidden" name="action" value="delete_campaign">
                                                <input type="hidden" name="campaign_id" value="<?= intval($campaign["id"]) ?>">

                                                <button type="submit" class="danger-button">
                                                    Eliminar
                                                </button>
                                            </form>
                                        </div>

                                        <details class="campaign-edit">
                                            <summary>Editar material</summary>

                                            <form method="POST" enctype="multipart/form-data" class="edit-form">
                                                <input type="hidden" name="action" value="update_campaign">
                                                <input type="hidden" name="campaign_id" value="<?= intval($campaign["id"]) ?>">

                                                <div class="form-grid compact-grid">
                                                    <label class="full">
                                                        Título
                                                        <input type="text" name="title" value="<?= clean_admin_text($campaign["title"]) ?>" required>
                                                    </label>

                                                    <label>
                                                        Plan
                                                        <select name="plan_type">
                                                            <option value="premium" <?= $campaignPlan === "premium" ? "selected" : "" ?>>Premium</option>
                                                            <option value="plus" <?= $campaignPlan === "plus" ? "selected" : "" ?>>Plus+</option>
                                                            <option value="basic" <?= $campaignPlan === "basic" ? "selected" : "" ?>>Básico</option>
                                                        </select>
                                                    </label>

                                                    <label>
                                                        Tipo si reemplazas archivo
                                                        <select name="media_type">
                                                            <option value="auto">Detectar automático</option>
                                                            <option value="video">Video</option>
                                                            <option value="image">Imagen</option>
                                                        </select>
                                                    </label>

                                                    <label>
                                                        Estado
                                                        <select name="active">
                                                            <option value="1" <?= intval($campaign["active"]) === 1 ? "selected" : "" ?>>Activa</option>
                                                            <option value="0" <?= intval($campaign["active"]) === 0 ? "selected" : "" ?>>Pausada</option>
                                                        </select>
                                                    </label>

                                                    <label>
                                                        Segundos obligatorios
                                                        <input type="number" name="duration_seconds" value="<?= intval($campaign["duration_seconds"]) ?>" min="0">
                                                    </label>

                                                    <label>
                                                        Máximo de vistas del ciclo
                                                        <input type="number" name="max_views" value="<?= intval($campaign["max_views"]) ?>" min="0">
                                                    </label>

                                                    <label>
                                                        Prioridad visual
                                                        <input type="number" name="display_order" value="<?= intval($campaign["display_order"]) ?>" min="0">
                                                    </label>

                                                    <label>
                                                        Fecha inicio
                                                        <input type="date" name="start_date" value="<?= clean_admin_text($campaign["start_date"]) ?>">
                                                    </label>

                                                    <label>
                                                        Fecha fin
                                                        <input type="date" name="end_date" value="<?= clean_admin_text($campaign["end_date"]) ?>">
                                                    </label>

                                                    <label class="full">
                                                        Enlace opcional
                                                        <input type="url" name="click_url" value="<?= clean_admin_text($campaign["click_url"]) ?>">
                                                    </label>

                                                    <label class="full file-box">
                                                        Reemplazar archivo publicitario opcional
                                                        <input type="file" name="media" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime">
                                                        <small>Si no seleccionas archivo, se conserva el actual.</small>
                                                    </label>
                                                </div>

                                                <button type="submit" class="secondary-button">Guardar cambios del material</button>
                                            </form>
                                        </details>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section id="visitas" class="panel-card">
            <div class="section-title">
                <div>
                    <p>Actividad reciente</p>
                    <h2>Últimas activaciones</h2>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Negocio</th>
                            <th>Material</th>
                            <th>IP</th>
                            <th>Estado</th>
                            <th>Segundos</th>
                            <th>Fecha</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($recentViews)): ?>
                            <tr>
                                <td colspan="6">No hay visualizaciones recientes.</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($recentViews as $view): ?>
                            <tr>
                                <td><?= clean_admin_text($view["business_name"]) ?></td>
                                <td><?= clean_admin_text($view["title"]) ?></td>
                                <td><?= clean_admin_text($view["client_ip"]) ?></td>
                                <td>
                                    <span class="status <?= intval($view["completed"]) === 1 ? "on" : "off" ?>">
                                        <?= intval($view["completed"]) === 1 ? "Completado" : "Pendiente" ?>
                                    </span>
                                </td>
                                <td><?= intval($view["watched_seconds"]) ?>s</td>
                                <td><?= clean_admin_text($view["created_at"] ?? "-") ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section id="errores" class="panel-card">
            <div class="section-title">
                <div>
                    <p>Diagnóstico interno</p>
                    <h2>Errores del sistema</h2>
                </div>
                <span><?= count($systemLogs) ?> registros</span>
            </div>

            <div class="logs-list">
                <?php if (empty($systemLogs)): ?>
                    <div class="empty-state">
                        No hay errores registrados por ahora.
                    </div>
                <?php endif; ?>

                <?php foreach ($systemLogs as $log): ?>
                    <article class="log-card <?= clean_admin_text($log["level"]) ?>">
                        <div class="log-head">
                            <div>
                                <span class="log-level"><?= clean_admin_text(strtoupper($log["level"])) ?></span>
                                <strong><?= clean_admin_text($log["module"]) ?></strong>
                            </div>

                            <small><?= clean_admin_text($log["created_at"]) ?></small>
                        </div>

                        <p><?= clean_admin_text($log["message"]) ?></p>

                        <?php if (!empty($log["ip_address"])): ?>
                            <span class="log-ip">IP: <?= clean_admin_text($log["ip_address"]) ?></span>
                        <?php endif; ?>

                        <?php if (!empty($log["context"])): ?>
                            <details>
                                <summary>Ver detalles técnicos</summary>
                                <pre><?= clean_admin_text($log["context"]) ?></pre>
                            </details>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

    </main>

</div>

<script>
const advertiserSelect = document.getElementById("advertiserSelect");
const businessNameInput = document.getElementById("businessNameInput");
const newBusinessFields = document.querySelectorAll(".new-business-field");
const planType = document.getElementById("planType");
const mediaType = document.getElementById("mediaType");
const mediaInput = document.getElementById("mediaInput");

function syncBusinessFields() {
    const isNew = advertiserSelect.value === "0";

    newBusinessFields.forEach(function(field) {
        field.style.display = isNew ? "block" : "none";
    });

    if (isNew) {
        businessNameInput.setAttribute("required", "required");
    } else {
        businessNameInput.removeAttribute("required");
    }
}

function syncPlanFields() {
    if (planType.value === "premium") {
        mediaType.value = "video";
        mediaType.setAttribute("disabled", "disabled");
        mediaInput.setAttribute("accept", "video/mp4,video/webm,video/quicktime");
    } else {
        mediaType.removeAttribute("disabled");
        syncMediaAccept();
    }
}

function syncMediaAccept() {
    if (mediaType.value === "video") {
        mediaInput.setAttribute("accept", "video/mp4,video/webm,video/quicktime");
    } else if (mediaType.value === "image") {
        mediaInput.setAttribute("accept", "image/jpeg,image/png,image/webp");
    } else {
        mediaInput.setAttribute("accept", "image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime");
    }
}

advertiserSelect.addEventListener("change", syncBusinessFields);
planType.addEventListener("change", syncPlanFields);
mediaType.addEventListener("change", syncMediaAccept);

syncBusinessFields();
syncPlanFields();
</script>

</body>
</html>
