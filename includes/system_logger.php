<?php

function system_log($pdo, $level, $module, $message, $context = null) {
    try {
        $stmt = $pdo->prepare("
            INSERT INTO system_logs
            (level, module, message, context, ip_address, user_agent)
            VALUES
            (:level, :module, :message, :context, :ip_address, :user_agent)
        ");

        $stmt->execute([
            ":level" => $level,
            ":module" => $module,
            ":message" => $message,
            ":context" => $context ? json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            ":ip_address" => $_SERVER["REMOTE_ADDR"] ?? null,
            ":user_agent" => $_SERVER["HTTP_USER_AGENT"] ?? null
        ]);
    } catch (Exception $e) {
        error_log("MarfiNet Ads Logger Error: " . $e->getMessage());
    }
}
