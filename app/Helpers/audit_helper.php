<?php

if (!function_exists('log_audit')) {
    function log_audit(string $action, string $tableName, int $recordId, ?array $oldValues = null, ?array $newValues = null): void
    {
        $auditModel = new \App\Models\AuditLogModel();

        $auditModel->insert([
            'user_id'    => $_SESSION['user_id'] ?? null,
            'user_name'  => $_SESSION['user_name'] ?? null,
            'action'     => $action,
            'table_name' => $tableName,
            'record_id'  => $recordId,
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => $newValues ? json_encode($newValues) : null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        ]);
    }
}

if (!function_exists('create_notification')) {
    function create_notification(int $userId, string $title, string $message, string $type = 'system', ?int $referenceId = null): void
    {
        $notifModel = new \App\Models\NotificationModel();
        $notifModel->insert([
            'user_id'      => $userId,
            'title'        => $title,
            'message'      => $message,
            'type'         => $type,
            'reference_id' => $referenceId,
        ]);
    }
}
