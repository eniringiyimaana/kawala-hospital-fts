<?php
require_once '../src/config.php';
require_once '../src/auth.php';
requireRole(['admin', 'records_officer', 'auditor']);

$type = $_GET['type'] ?? 'files';
$filename = "kawala_{$type}_" . date('Y-m-d') . ".csv";

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

if ($type === 'files') {
    fputcsv($output, ['Ref ID', 'Patient Name', 'Title', 'Type', 'Department', 'Location', 'Status', 'Created At']);
    $stmt = $pdo->query("SELECT f.file_ref, f.patient_name, f.title, f.file_type, d.name, f.current_location, f.status, f.created_at FROM files f LEFT JOIN departments d ON f.department_id = d.id ORDER BY f.created_at DESC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) fputcsv($output, $row);

} elseif ($type === 'movements') {
    fputcsv($output, ['Time', 'File Ref', 'Action', 'From', 'To', 'User', 'Reason']);
    $stmt = $pdo->query("SELECT m.created_at, f.file_ref, m.action, m.from_location, m.to_location, u.name, m.reason FROM movements m JOIN files f ON m.file_id = f.id JOIN users u ON m.performed_by = u.id ORDER BY m.created_at DESC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) fputcsv($output, $row);

} elseif ($type === 'audit' && hasRole(['admin', 'auditor'])) {
    fputcsv($output, ['Time', 'User', 'Entity Type', 'Entity ID', 'Action', 'Details']);
    $stmt = $pdo->query("SELECT a.created_at, u.name, a.entity_type, a.entity_id, a.action, a.details FROM audit_logs a LEFT JOIN users u ON a.performed_by_id = u.id ORDER BY a.created_at DESC");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) fputcsv($output, $row);
}

fclose($output);
exit();
?>