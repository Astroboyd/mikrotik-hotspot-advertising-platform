<?php

require_once "../config/database.php";
require_once "../config/app.php";

function clean_export_text($value) {
    $value = trim((string)($value ?? ""));
    $value = str_replace(["\r", "\n", "\t"], " ", $value);
    return $value;
}

function plan_label_export($plan) {
    if ($plan === "premium") {
        return "Premium";
    }

    if ($plan === "plus") {
        return "Plus+";
    }

    return "Básico";
}

function media_label_export($media) {
    return $media === "video" ? "Video" : "Imagen";
}

$scope = $_GET["scope"] ?? "all";
$advertiserId = intval($_GET["advertiser_id"] ?? 0);

$where = "";
$params = [];

if ($scope === "business" && $advertiserId > 0) {
    $where = "WHERE advertisers.id = :advertiser_id";
    $params[":advertiser_id"] = $advertiserId;
}

$stmt = $pdo->prepare("
    SELECT
        advertisers.id AS advertiser_id,
        advertisers.business_name,
        advertisers.contact_name,
        advertisers.phone,
        advertisers.email,
        advertisers.plan_name,
        advertisers.package_description,
        advertisers.max_videos,
        advertisers.max_images,
        advertisers.renewed_at AS advertiser_renewed_at,

        campaigns.id AS campaign_id,
        campaigns.title,
        campaigns.video_url,
        campaigns.plan_type,
        campaigns.media_type,
        campaigns.duration_seconds,
        campaigns.max_views,
        campaigns.start_date,
        campaigns.end_date,
        campaigns.active,
        campaigns.renewed_at AS campaign_renewed_at,
        campaigns.display_order,

        (
            SELECT COUNT(*)
            FROM ad_views
            WHERE ad_views.campaign_id = campaigns.id
        ) AS total_views_historical,

        (
            SELECT COUNT(*)
            FROM ad_views
            WHERE ad_views.campaign_id = campaigns.id
              AND ad_views.completed = 1
        ) AS completed_views_historical,

        (
            SELECT COUNT(*)
            FROM ad_views
            WHERE ad_views.campaign_id = campaigns.id
              AND ad_views.created_at >= COALESCE(campaigns.renewed_at, '1970-01-01')
        ) AS total_views_current,

        (
            SELECT COUNT(*)
            FROM ad_views
            WHERE ad_views.campaign_id = campaigns.id
              AND ad_views.completed = 1
              AND ad_views.created_at >= COALESCE(campaigns.renewed_at, '1970-01-01')
        ) AS completed_views_current,

        (
            SELECT COUNT(*)
            FROM campaign_impressions
            WHERE campaign_impressions.campaign_id = campaigns.id
        ) AS impressions_historical,

        (
            SELECT COUNT(*)
            FROM campaign_impressions
            WHERE campaign_impressions.campaign_id = campaigns.id
              AND campaign_impressions.created_at >= COALESCE(campaigns.renewed_at, '1970-01-01')
        ) AS impressions_current

    FROM advertisers
    INNER JOIN campaigns ON campaigns.advertiser_id = advertisers.id
    $where
    ORDER BY advertisers.business_name ASC, campaigns.id DESC
");

$stmt->execute($params);
$rows = $stmt->fetchAll();

$fileName = $scope === "business" && $advertiserId > 0
    ? "marfinet-estadisticas-negocio-" . $advertiserId . "-" . date("Ymd-His") . ".csv"
    : "marfinet-estadisticas-general-" . date("Ymd-His") . ".csv";

header("Content-Type: text/csv; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$fileName\"");
header("Pragma: no-cache");
header("Expires: 0");

$output = fopen("php://output", "w");
fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

$businesses = [];

foreach ($rows as $row) {
    $businessId = intval($row["advertiser_id"]);

    if (!isset($businesses[$businessId])) {
        $businesses[$businessId] = [
            "info" => $row,
            "materials" => [],
            "impressions_historical" => 0,
            "impressions_current" => 0,
            "views_historical" => 0,
            "views_current" => 0,
            "completed_historical" => 0,
            "completed_current" => 0,
            "videos" => 0,
            "images" => 0,
        ];
    }

    $businesses[$businessId]["materials"][] = $row;
    $businesses[$businessId]["impressions_historical"] += intval($row["impressions_historical"] ?? 0);
    $businesses[$businessId]["impressions_current"] += intval($row["impressions_current"] ?? 0);
    $businesses[$businessId]["views_historical"] += intval($row["total_views_historical"] ?? 0);
    $businesses[$businessId]["views_current"] += intval($row["total_views_current"] ?? 0);
    $businesses[$businessId]["completed_historical"] += intval($row["completed_views_historical"] ?? 0);
    $businesses[$businessId]["completed_current"] += intval($row["completed_views_current"] ?? 0);

    if (($row["media_type"] ?? "") === "video") {
        $businesses[$businessId]["videos"]++;
    } else {
        $businesses[$businessId]["images"]++;
    }
}

fputcsv($output, ["MARFINET ADS - RESUMEN POR NEGOCIO"]);
fputcsv($output, [
    "ID Negocio",
    "Negocio",
    "Contacto",
    "Teléfono",
    "Correo",
    "Plan contratado",
    "Paquete",
    "Videos registrados",
    "Videos contratados",
    "Imágenes registradas",
    "Imágenes contratadas",
    "Impresiones históricas",
    "Impresiones ciclo actual",
    "Vistas históricas",
    "Vistas ciclo actual",
    "Completadas históricas",
    "Completadas ciclo actual",
    "Conversión histórica %",
    "Conversión ciclo actual %",
    "Última renovación negocio"
]);

foreach ($businesses as $businessId => $business) {
    $info = $business["info"];
    $historicalViews = intval($business["views_historical"]);
    $historicalCompleted = intval($business["completed_historical"]);
    $currentViews = intval($business["views_current"]);
    $currentCompleted = intval($business["completed_current"]);
    $historicalRate = $historicalViews > 0 ? round(($historicalCompleted / $historicalViews) * 100, 2) : 0;
    $currentRate = $currentViews > 0 ? round(($currentCompleted / $currentViews) * 100, 2) : 0;

    fputcsv($output, [
        $businessId,
        clean_export_text($info["business_name"]),
        clean_export_text($info["contact_name"]),
        clean_export_text($info["phone"]),
        clean_export_text($info["email"]),
        clean_export_text($info["plan_name"]),
        clean_export_text($info["package_description"]),
        intval($business["videos"]),
        intval($info["max_videos"] ?? 0),
        intval($business["images"]),
        intval($info["max_images"] ?? 0),
        intval($business["impressions_historical"]),
        intval($business["impressions_current"]),
        $historicalViews,
        $currentViews,
        $historicalCompleted,
        $currentCompleted,
        $historicalRate,
        $currentRate,
        clean_export_text($info["advertiser_renewed_at"])
    ]);
}

fputcsv($output, []);
fputcsv($output, ["DETALLE POR MATERIAL PUBLICITARIO"]);
fputcsv($output, [
    "ID Negocio",
    "Negocio",
    "ID Material",
    "Material",
    "Plan material",
    "Tipo",
    "Estado",
    "Duración obligatoria",
    "Máximo vistas ciclo",
    "Fecha inicio",
    "Fecha fin",
    "Última renovación material",
    "Impresiones históricas",
    "Impresiones ciclo actual",
    "Vistas históricas",
    "Vistas ciclo actual",
    "Completadas históricas",
    "Completadas ciclo actual",
    "Conversión histórica %",
    "Conversión ciclo actual %",
    "Prioridad",
    "Archivo"
]);

foreach ($businesses as $businessId => $business) {
    foreach ($business["materials"] as $row) {
        $historicalViews = intval($row["total_views_historical"] ?? 0);
        $historicalCompleted = intval($row["completed_views_historical"] ?? 0);
        $currentViews = intval($row["total_views_current"] ?? 0);
        $currentCompleted = intval($row["completed_views_current"] ?? 0);
        $historicalRate = $historicalViews > 0 ? round(($historicalCompleted / $historicalViews) * 100, 2) : 0;
        $currentRate = $currentViews > 0 ? round(($currentCompleted / $currentViews) * 100, 2) : 0;

        fputcsv($output, [
            intval($row["advertiser_id"]),
            clean_export_text($row["business_name"]),
            intval($row["campaign_id"]),
            clean_export_text($row["title"]),
            plan_label_export($row["plan_type"] ?? "basic"),
            media_label_export($row["media_type"] ?? "image"),
            intval($row["active"]) === 1 ? "Activa" : "Pausada",
            intval($row["duration_seconds"]) === 0 ? "Completo / libre" : intval($row["duration_seconds"]) . " segundos",
            intval($row["max_views"]) === 0 ? "Sin límite" : intval($row["max_views"]),
            clean_export_text($row["start_date"]),
            clean_export_text($row["end_date"]),
            clean_export_text($row["campaign_renewed_at"]),
            intval($row["impressions_historical"] ?? 0),
            intval($row["impressions_current"] ?? 0),
            $historicalViews,
            $currentViews,
            $historicalCompleted,
            $currentCompleted,
            $historicalRate,
            $currentRate,
            intval($row["display_order"] ?? 0),
            clean_export_text($row["video_url"])
        ]);
    }
}

fclose($output);
exit;
