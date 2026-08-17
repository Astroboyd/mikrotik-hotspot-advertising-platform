<?php

require_once "../config/database.php";

header("Content-Type: application/json");

$view_id = intval($_POST['view_id'] ?? 0);
$watched_seconds = intval($_POST['watched_seconds'] ?? 0);

if ($view_id <= 0) {
    echo json_encode([
        "success" => false,
        "message" => "Vista inválida."
    ]);
    exit;
}

$stmt = $pdo->prepare("
    UPDATE ad_views
    SET completed = 1,
        watched_seconds = :watched_seconds
    WHERE id = :view_id
");

$stmt->execute([
    ':watched_seconds' => $watched_seconds,
    ':view_id' => $view_id
]);

echo json_encode([
    "success" => true,
    "message" => "Anuncio registrado."
]);
