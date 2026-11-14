<?php
require_once '../src/config.php';
require_once '../src/auth.php';
requireRole(['admin', 'auditor']);

// Fetch Audit Logs (System-wide)
$stmt = $pdo->query("
    SELECT a.*, u.name as user_name, f.file_ref 
    FROM audit_logs a 
    LEFT JOIN users u ON a.performed_by_id = u.id 
    LEFT JOIN files f ON (a.entity_type = 'File' AND a.entity_id = f.id)
    ORDER BY a.created_at DESC 
    LIMIT 100
");
$logs = $stmt->fetchAll();

include '../templates/header.php';
?>

<div class="mb-6 flex justify-between items-center">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">System Audit Log</h1>
        <p class="text-sm text-gray-500">Comprehensive track of all system activities.</p>
    </div>
    <button class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded shadow-sm text-sm font-medium hover:bg-gray-50">
        Export CSV
    </button>
</div>

<div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-200">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Time</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Entity</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Action</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Details</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php foreach($logs as $log): ?>
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    <?php echo date('Y-m-d H:i:s', strtotime($log['created_at'])); ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                    <?php echo htmlspecialchars($log['user_name'] ?? 'System'); ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-blue-600">
                    <?php if($log['entity_type'] === 'File' && $log['file_ref']): ?>
                        <a href="file_detail.php?id=<?php echo $log['entity_id']; ?>">
                            File <?php echo htmlspecialchars($log['file_ref']); ?>
                        </a>
                    <?php else: ?>
                        <?php echo htmlspecialchars($log['entity_type'] . ' #' . $log['entity_id']); ?>
                    <?php endif; ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                        <?php echo strpos($log['action'], 'Update') !== false ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800'; ?>">
                        <?php echo htmlspecialchars($log['action']); ?>
                    </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-500 max-w-xs truncate" title="<?php echo htmlspecialchars($log['details']); ?>">
                    <?php echo htmlspecialchars($log['details']); ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>lucide.createIcons();</script>
</body>
</html>