<?php
require_once '../src/config.php';
require_once '../src/auth.php';
requireLogin();

// --- HANDLE CREATE FILE ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hasRole(['admin', 'records_officer'])) die("Unauthorized");

    $ref = $_POST['file_ref'];
    $title = $_POST['title'];
    $patient = $_POST['patient_name'];
    $type = $_POST['file_type'];
    $dept = $_POST['department_id'];
    $notes = $_POST['notes'];

    try {
        $stmt = $pdo->prepare("INSERT INTO files (file_ref, title, patient_name, file_type, department_id, notes, created_by, current_location, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Records', 'In')");
        $stmt->execute([$ref, $title, $patient, $type, $dept, $notes, $_SESSION['user_id']]);
        $newId = $pdo->lastInsertId();

        // Audit Log
        logAudit($pdo, 'File', $newId, 'Create File', "Created new file $ref ($title)");

        header("Location: file_detail.php?id=$newId");
        exit();
    } catch (PDOException $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Fetch Files
$search = $_GET['search'] ?? '';
$sql = "SELECT f.*, d.name as department_name 
        FROM files f 
        JOIN departments d ON f.department_id = d.id 
        WHERE f.file_ref LIKE ? OR f.patient_name LIKE ? 
        ORDER BY f.updated_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute(["%$search%", "%$search%"]);
$files = $stmt->fetchAll();

// Departments for Modal
$depts = $pdo->query("SELECT * FROM departments")->fetchAll();

$canCreate = hasRole(['admin', 'records_officer']);

include '../templates/header.php';
?>

<div class="flex justify-between items-center mb-6">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">File Records</h1>
        <p class="text-sm text-gray-500">Manage patient files and records</p>
    </div>
    <?php if ($canCreate): ?>
    <button onclick="document.getElementById('createModal').classList.remove('hidden')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded flex items-center">
        <i data-lucide="plus" class="w-4 h-4 mr-2"></i> New File
    </button>
    <?php endif; ?>
</div>

<div class="bg-white p-4 rounded-lg shadow-sm mb-6">
    <form method="GET" class="flex gap-4">
        <div class="flex-1 relative">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                   class="w-full pl-10 pr-4 py-2 border rounded-lg focus:ring-blue-500" 
                   placeholder="Search by Ref ID or Patient Name...">
            <i data-lucide="search" class="absolute left-3 top-2.5 h-5 w-5 text-gray-400"></i>
        </div>
        <button type="submit" class="bg-gray-800 text-white px-6 py-2 rounded-lg hover:bg-gray-700">Search</button>
    </form>
</div>

<div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-200">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Ref ID</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Patient</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Department</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Action</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php foreach ($files as $file): ?>
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-blue-600">
                    <a href="file_detail.php?id=<?php echo $file['id']; ?>"><?php echo htmlspecialchars($file['file_ref']); ?></a>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="text-sm text-gray-900"><?php echo htmlspecialchars($file['patient_name']); ?></div>
                    <div class="text-xs text-gray-500"><?php echo htmlspecialchars($file['title']); ?></div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?php echo htmlspecialchars($file['department_name']); ?></td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <?php
                    $color = match($file['status']) {
                        'In' => 'bg-green-100 text-green-800',
                        'Out' => 'bg-yellow-100 text-yellow-800',
                        'Missing' => 'bg-red-100 text-red-800',
                        default => 'bg-gray-100 text-gray-800'
                    };
                    ?>
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $color; ?>">
                        <?php echo htmlspecialchars($file['status']); ?>
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                    <a href="file_detail.php?id=<?php echo $file['id']; ?>" class="text-indigo-600 hover:text-indigo-900">View</a>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Create Modal -->
<div id="createModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-lg bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                <form method="POST">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <h3 class="text-lg font-medium leading-6 text-gray-900 mb-4">Create New File</h3>
                        <div class="space-y-4">
                            <div><label class="block text-sm font-medium text-gray-700">Ref ID</label><input type="text" name="file_ref" required class="mt-1 block w-full rounded border-gray-300 shadow-sm p-2 border"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Patient Name</label><input type="text" name="patient_name" required class="mt-1 block w-full rounded border-gray-300 shadow-sm p-2 border"></div>
                            <div><label class="block text-sm font-medium text-gray-700">File Title</label><input type="text" name="title" required class="mt-1 block w-full rounded border-gray-300 shadow-sm p-2 border"></div>
                            <div><label class="block text-sm font-medium text-gray-700">Type</label><input type="text" name="file_type" required class="mt-1 block w-full rounded border-gray-300 shadow-sm p-2 border"></div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Department</label>
                                <select name="department_id" class="mt-1 block w-full rounded border-gray-300 shadow-sm p-2 border">
                                    <?php foreach($depts as $d): ?>
                                    <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div><label class="block text-sm font-medium text-gray-700">Notes</label><textarea name="notes" class="mt-1 block w-full rounded border-gray-300 shadow-sm p-2 border"></textarea></div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6">
                        <button type="submit" class="inline-flex w-full justify-center rounded-md border border-transparent bg-blue-600 px-4 py-2 text-base font-medium text-white shadow-sm hover:bg-blue-700 sm:ml-3 sm:w-auto sm:text-sm">Create</button>
                        <button type="button" onclick="document.getElementById('createModal').classList.add('hidden')" class="mt-3 inline-flex w-full justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-base font-medium text-gray-700 shadow-sm hover:bg-gray-50 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>lucide.createIcons();</script>
</body>
</html>