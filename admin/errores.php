<?php
require_once "../config/database.php";

function e_admin_error($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$level = strtolower(trim($_GET["level"] ?? ""));
$allowedLevels = ["", "error", "warning", "info"];
if (!in_array($level, $allowedLevels, true)) {
    $level = "";
}

$params = [];
$where = "";
if ($level !== "") {
    $where = "WHERE level = :level";
    $params[":level"] = $level;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM system_logs $where ORDER BY id DESC LIMIT 250");
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
} catch (Exception $e) {
    $logs = [];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Errores del sistema | MarfiNet Ads</title>
    <link rel="stylesheet" href="../public/assets/css/admin.css?v=20260615a">
    <link rel="stylesheet" href="../public/assets/css/admin-plans.css?v=20260707a">
    <link rel="stylesheet" href="../public/assets/css/admin-business.css?v=20260813a">
    <style>
        .error-page{max-width:1200px;margin:0 auto;padding:28px}.error-toolbar{display:flex;gap:10px;flex-wrap:wrap;margin:18px 0}.error-toolbar a{text-decoration:none}.error-list{display:grid;gap:14px}.error-card{padding:18px;border:1px solid rgba(255,255,255,.08);border-radius:16px;background:rgba(8,18,20,.68)}.error-head{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap}.error-card pre{white-space:pre-wrap;overflow-wrap:anywhere;padding:12px;border-radius:10px;background:rgba(0,0,0,.22)}
    </style>
</head>
<body>
<main class="error-page">
    <header class="topbar">
        <div><p>Diagnóstico</p><h1>Errores del sistema</h1></div>
        <a class="topbar-button" href="dashboard.php">Volver al dashboard</a>
    </header>

    <div class="error-toolbar">
        <a class="secondary-button small-link" href="errores.php">Todos</a>
        <a class="secondary-button small-link" href="errores.php?level=error">Errores</a>
        <a class="secondary-button small-link" href="errores.php?level=warning">Warnings</a>
        <a class="secondary-button small-link" href="errores.php?level=info">Info</a>
    </div>

    <section class="error-list">
        <?php if (empty($logs)): ?>
            <article class="error-card">No hay registros para mostrar.</article>
        <?php endif; ?>

        <?php foreach ($logs as $log): ?>
            <article class="error-card">
                <div class="error-head">
                    <strong><?= e_admin_error(strtoupper($log["level"] ?? "INFO")) ?> · <?= e_admin_error($log["module"] ?? "system") ?></strong>
                    <span><?= e_admin_error($log["created_at"] ?? "") ?></span>
                </div>
                <p><?= e_admin_error($log["message"] ?? "") ?></p>
                <?php if (!empty($log["ip_address"])): ?><small>IP: <?= e_admin_error($log["ip_address"]) ?></small><?php endif; ?>
                <?php if (!empty($log["context"])): ?>
                    <details><summary>Ver detalles técnicos</summary><pre><?= e_admin_error($log["context"]) ?></pre></details>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
</main>
</body>
</html>
