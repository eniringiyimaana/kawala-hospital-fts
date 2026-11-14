<?php
require_once '../src/config.php';
require_once '../src/auth.php';
requireLogin();

// --- 1. KEY METRICS ---
$totalFiles = $pdo->query("SELECT COUNT(*) FROM files")->fetchColumn();
$checkedOut = $pdo->query("SELECT COUNT(*) FROM files WHERE status = 'Out'")->fetchColumn();
$missing = $pdo->query("SELECT COUNT(*) FROM files WHERE status = 'Missing'")->fetchColumn();

// --- 2. DATA FOR CHARTS ---

// A. Files by Department
$deptStmt = $pdo->query("SELECT d.name, COUNT(f.id) as count 
                         FROM departments d 
                         LEFT JOIN files f ON d.id = f.department_id 
                         GROUP BY d.id");
$deptData = $deptStmt->fetchAll();
$deptLabels = json_encode(array_column($deptData, 'name'));
$deptCounts = json_encode(array_column($deptData, 'count'));

// B. File Status Distribution
$statusStmt = $pdo->query("SELECT status, COUNT(*) as count FROM files GROUP BY status");
$statusData = $statusStmt->fetchAll();
$statusLabels = json_encode(array_column($statusData, 'status'));
$statusCounts = json_encode(array_column($statusData, 'count'));

// C. Activity Timeline (Last 7 Days)
$activityStmt = $pdo->query("SELECT DATE(created_at) as date, COUNT(*) as count 
                             FROM movements 
                             WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) 
                             GROUP BY DATE(created_at) 
                             ORDER BY date ASC");
$activityRaw = $activityStmt->fetchAll(PDO::FETCH_KEY_PAIR); // ['2023-10-01' => 5, ...]

// Fill in missing days for a smooth line chart
$activityLabels = [];
$activityCounts = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $activityLabels[] = date('M d', strtotime($date));
    $activityCounts[] = $activityRaw[$date] ?? 0;
}
$activityLabelsJson = json_encode($activityLabels);
$activityCountsJson = json_encode($activityCounts);

include '../templates/header.php';
?>

<div class="flex justify-between mb-6">
    <h1 class="text-2xl font-bold">Dashboard</h1>
    <?php if(hasRole(['admin','auditor','records_officer'])): ?>
    <div class="relative group">
        <button class="bg-white border px-4 py-2 rounded shadow hover:bg-gray-50 flex items-center"><i data-lucide="download" class="w-4 h-4 mr-2"></i>Export</button>
        <div class="absolute right-0 mt-2 w-48 bg-white shadow-lg border rounded hidden group-hover:block z-10">
            <a href="export.php?type=files" class="block px-4 py-2 hover:bg-gray-100">Files CSV</a>
            <a href="export.php?type=movements" class="block px-4 py-2 hover:bg-gray-100">Movements CSV</a>
        </div>
    </div>
    <?php endif; ?>
</div>



<!-- Stats Cards -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-blue-500">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-blue-100 text-blue-500">
                <i data-lucide="file-text"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Total Files</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo $totalFiles; ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-yellow-500">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-yellow-100 text-yellow-500">
                <i data-lucide="arrow-up-right"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Checked Out</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo $checkedOut; ?></p>
            </div>
        </div>
    </div>
    <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-red-500">
        <div class="flex items-center">
            <div class="p-3 rounded-full bg-red-100 text-red-500">
                <i data-lucide="alert-circle"></i>
            </div>
            <div class="ml-4">
                <p class="text-sm text-gray-500">Missing Files</p>
                <p class="text-2xl font-bold text-gray-800"><?php echo $missing; ?></p>
            </div>
        </div>
    </div>
</div>

<!-- CHARTS SECTION -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
    
    <!-- Bar Chart: Department -->
    <div class="bg-white p-6 rounded-lg shadow-sm">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Files by Department</h3>
        <div class="relative h-64">
            <canvas id="deptChart"></canvas>
        </div>
    </div>

    <!-- Pie Chart: Status -->
    <div class="bg-white p-6 rounded-lg shadow-sm">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">File Status Breakdown</h3>
        <div class="relative h-64">
            <canvas id="statusChart"></canvas>
        </div>
    </div>

    <!-- Line Chart: Activity (Spans 2 columns on large screens) -->
    <div class="bg-white p-6 rounded-lg shadow-sm lg:col-span-2">
        <h3 class="text-lg font-semibold text-gray-800 mb-4">Activity Trends (Last 7 Days)</h3>
        <div class="relative h-64">
            <canvas id="activityChart"></canvas>
        </div>
    </div>
</div>

<script>
    // 1. Department Bar Chart
    const deptCtx = document.getElementById('deptChart').getContext('2d');
    new Chart(deptCtx, {
        type: 'bar',
        data: {
            labels: <?php echo $deptLabels; ?>,
            datasets: [{
                label: 'Number of Files',
                data: <?php echo $deptCounts; ?>,
                backgroundColor: 'rgba(59, 130, 246, 0.6)', // Blue-500
                borderColor: 'rgba(59, 130, 246, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.raw + ' Files'; // Custom Tooltip
                        }
                    }
                }
            },
            scales: {
                y: { beginAtZero: true }
            }
        }
    });

    // 2. Status Pie Chart
    const statusCtx = document.getElementById('statusChart').getContext('2d');
    new Chart(statusCtx, {
        type: 'doughnut',
        data: {
            labels: <?php echo $statusLabels; ?>,
            datasets: [{
                data: <?php echo $statusCounts; ?>,
                backgroundColor: [
                    '#10B981', // Green (In)
                    '#F59E0B', // Yellow (Out)
                    '#EF4444', // Red (Missing)
                    '#6B7280'  // Gray (Archived)
                ]
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right', // Legend visible on right
                    labels: { boxWidth: 20 }
                }
            }
        }
    });

    // 3. Activity Line Chart
    const actCtx = document.getElementById('activityChart').getContext('2d');
    new Chart(actCtx, {
        type: 'line',
        data: {
            labels: <?php echo $activityLabelsJson; ?>,
            datasets: [{
                label: 'File Movements',
                data: <?php echo $activityCountsJson; ?>,
                borderColor: '#8B5CF6', // Purple
                backgroundColor: 'rgba(139, 92, 246, 0.1)',
                tension: 0.3, // Curve the line
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            }
        }
    });

    lucide.createIcons();
</script>
</body>
</html>