<?php
// src/notifications.php

function createNotification($pdo, $userId, $title, $message, $type = 'info', $fileId = null) {
    // Check for duplicate unread notification to avoid spam
    $stmt = $pdo->prepare("SELECT id FROM notifications WHERE user_id = ? AND related_file_id = ? AND type = ? AND is_read = 0");
    $stmt->execute([$userId, $fileId, $type]);
    if ($stmt->fetch()) {
        return; // Already notified
    }

    $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, related_file_id) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $title, $message, $type, $fileId]);
}

function checkOverdueFiles($pdo) {
    // Find files that are OUT and past their expected return date
    // We get the last 'Check-out' movement for files currently 'Out'
    $sql = "
        SELECT f.id, f.file_ref, f.patient_name, f.created_by, m.expected_return_date 
        FROM files f 
        JOIN movements m ON f.id = m.file_id 
        WHERE f.status = 'Out' 
        AND m.action = 'Check-out' 
        AND m.expected_return_date IS NOT NULL 
        AND m.expected_return_date < NOW()
        -- Ensure we only check the latest movement by verifying the timestamp is the max for this file
        AND m.created_at = (SELECT MAX(created_at) FROM movements m2 WHERE m2.file_id = f.id)
    ";
    
    $stmt = $pdo->query($sql);
    $overdueFiles = $stmt->fetchAll();

    foreach ($overdueFiles as $file) {
        $msg = "File {$file['file_ref']} ({$file['patient_name']}) is overdue. Expected return: " . $file['expected_return_date'];
        
        // Notify the creator of the file (Records Officer)
        createNotification($pdo, $file['created_by'], "Overdue File Alert", $msg, 'warning', $file['id']);
        
        // Also Notify Admins
        $admins = $pdo->query("SELECT id FROM users WHERE role = 'admin'")->fetchAll();
        foreach ($admins as $admin) {
            createNotification($pdo, $admin['id'], "Overdue File Alert", $msg, 'warning', $file['id']);
        }
    }
}

function getUnreadNotifications($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}
?>