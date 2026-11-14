<?php
require_once '../src/config.php';
require_once '../src/auth.php';
requireLogin();

$id = $_GET['id'] ?? 0;

// --- HANDLE POST REQUESTS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. FILE UPLOAD LOGIC
    if (isset($_FILES['attachment'])) {
        if (!hasRole(['admin', 'records_officer'])) die("Unauthorized");
        
        $file = $_FILES['attachment'];
        $fileName = basename($file['name']);
        $targetDir = "../uploads/";
        
        // Ensure upload directory exists
        if (!is_dir($targetDir)) mkdir($targetDir, 0777, true);
        
        // Generate unique name to prevent overwrites
        $uniqueName = uniqid() . "_" . $fileName;
        $targetPath = $targetDir . $uniqueName;
        
        $allowedTypes = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (in_array($ext, $allowedTypes) && $file['size'] < 5000000) { // 5MB limit
            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $stmt = $pdo->prepare("INSERT INTO attachments (file_id, file_name, file_path, uploaded_by) VALUES (?, ?, ?, ?)");
                $stmt->execute([$id, $fileName, $uniqueName, $_SESSION['user_id']]);
                logAudit($pdo, 'File', $id, 'Upload', "Uploaded attachment: $fileName");
            } else {
                $error = "Failed to move uploaded file.";
            }
        } else {
            $error = "Invalid file type or size (Max 5MB).";
        }
        header("Location: file_detail.php?id=$id");
        exit();
    }

    // 2. MOVEMENT LOGIC
    if (isset($_POST['action'])) {
        if (!hasRole(['admin', 'records_officer', 'clerk'])) die("Unauthorized");
        $action = $_POST['action'];
        
        $stmt = $pdo->prepare("INSERT INTO movements (file_id, from_location, to_location, action, performed_by, reason) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$id, $_POST['from_location'], $_POST['to_location'], $action, $_SESSION['user_id'], $_POST['reason']]);

        $newStatus = ($action == 'Check-out') ? 'Out' : 'In';
        if ($action == 'Missing') $newStatus = 'Missing';
        
        $stmt = $pdo->prepare("UPDATE files SET status = ?, current_location = ? WHERE id = ?");
        $stmt->execute([$newStatus, $_POST['to_location'], $id]);
        
        logAudit($pdo, 'File', $id, $action, "Moved to {$_POST['to_location']}");
        header("Location: file_detail.php?id=$id");
        exit();
    }
}

// Fetch Data
$stmt = $pdo->prepare("SELECT * FROM files WHERE id = ?");
$stmt->execute([$id]);
$file = $stmt->fetch();
if (!$file) die("File Not Found");

$movements = $pdo->prepare("SELECT m.*, u.name as user_name FROM movements m JOIN users u ON m.performed_by = u.id WHERE file_id = ? ORDER BY created_at DESC");
$movements->execute([$id]);
$history = $movements->fetchAll();

$atts = $pdo->prepare("SELECT a.*, u.name as uploader FROM attachments a JOIN users u ON a.uploaded_by = u.id WHERE file_id = ? ORDER BY created_at DESC");
$atts->execute([$id]);
$attachments = $atts->fetchAll();

include '../templates/header.php';
?>

<div class="max-w-6xl mx-auto">
    <!-- Header -->
    <div class="flex items-center justify-between mb-6">
        <div class="flex items-center gap-4">
            <a href="files.php" class="p-2 border rounded-full hover:bg-white"><i data-lucide="arrow-left" class="w-5 h-5 text-gray-600"></i></a>
            <div>
                <h1 class="text-2xl font-bold text-gray-900"><?php echo htmlspecialchars($file['file_ref']); ?></h1>
                <div class="flex items-center gap-2 text-sm text-gray-500">
                    <span class="font-medium text-gray-900"><?php echo htmlspecialchars($file['patient_name']); ?></span>
                    <span>&bull;</span>
                    <span><?php echo htmlspecialchars($file['title']); ?></span>
                </div>
            </div>
        </div>
        <span class="px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800 border border-blue-200"><?php echo htmlspecialchars($file['status']); ?></span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- LEFT COLUMN -->
        <div class="lg:col-span-2 space-y-6">
            
            <!-- File Info -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2">Details</h3>
                <dl class="grid grid-cols-2 gap-x-4 gap-y-6">
                    <div><dt class="text-xs text-gray-500 uppercase font-bold">Location</dt><dd class="mt-1 text-sm font-medium text-gray-900 flex items-center"><i data-lucide="map-pin" class="w-3 h-3 mr-1 text-gray-400"></i><?php echo htmlspecialchars($file['current_location']); ?></dd></div>
                    <div><dt class="text-xs text-gray-500 uppercase font-bold">Type</dt><dd class="mt-1 text-sm text-gray-900"><?php echo htmlspecialchars($file['file_type']); ?></dd></div>
                    <div class="col-span-2"><dt class="text-xs text-gray-500 uppercase font-bold">Notes</dt><dd class="mt-1 text-sm text-gray-700 bg-gray-50 p-3 rounded-lg border border-gray-100"><?php echo htmlspecialchars($file['notes'] ?: 'No notes available.'); ?></dd></div>
                </dl>
            </div>

            <!-- Attachments Section -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <div class="flex justify-between items-center mb-4 border-b pb-2">
                    <h3 class="text-lg font-bold text-gray-800">Attachments</h3>
                    <?php if(hasRole(['admin', 'records_officer'])): ?>
                    <button onclick="document.getElementById('uploadModal').classList.remove('hidden')" class="text-sm text-blue-600 hover:underline flex items-center"><i data-lucide="upload" class="w-3 h-3 mr-1"></i> Upload</button>
                    <?php endif; ?>
                </div>
                
                <?php if(empty($attachments)): ?>
                    <p class="text-sm text-gray-500 italic">No files attached.</p>
                <?php else: ?>
                    <ul class="divide-y divide-gray-100">
                        <?php foreach($attachments as $a): ?>
                        <li class="py-3 flex justify-between items-center">
                            <div class="flex items-center">
                                <i data-lucide="file" class="w-4 h-4 text-gray-400 mr-3"></i>
                                <div>
                                    <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($a['file_name']); ?></p>
                                    <p class="text-xs text-gray-500">By <?php echo htmlspecialchars($a['uploader']); ?> &bull; <?php echo date('M d, Y', strtotime($a['uploaded_at'])); ?></p>
                                </div>
                            </div>
                            <a href="../uploads/<?php echo $a['file_path']; ?>" download class="p-2 text-gray-400 hover:text-blue-600 transition-colors"><i data-lucide="download" class="w-4 h-4"></i></a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <!-- History -->
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4 border-b pb-2">Movement History</h3>
                <div class="space-y-6">
                    <?php foreach($history as $m): ?>
                    <div class="relative pl-6 border-l-2 border-gray-100 pb-2">
                        <div class="absolute -left-[9px] top-0 w-4 h-4 rounded-full bg-white border-2 border-gray-300"></div>
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-sm font-bold text-gray-900"><?php echo htmlspecialchars($m['action']); ?></p>
                                <p class="text-xs text-gray-500 mt-0.5"><?php echo htmlspecialchars($m['from_location']); ?> &rarr; <span class="text-gray-900 font-medium"><?php echo htmlspecialchars($m['to_location']); ?></span></p>
                                <p class="text-xs text-gray-400 mt-1 italic">"<?php echo htmlspecialchars($m['reason']); ?>"</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-500"><?php echo date('M d, Y', strtotime($m['created_at'])); ?></p>
                                <p class="text-xs text-blue-600 font-medium"><?php echo htmlspecialchars($m['user_name']); ?></p>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN: Actions -->
        <div>
            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6 sticky top-6">
                <h3 class="text-lg font-bold text-gray-800 mb-4">Quick Actions</h3>
                <?php if(hasRole(['admin', 'records_officer', 'clerk'])): ?>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="from_location" value="<?php echo htmlspecialchars($file['current_location']); ?>">
                    <div>
                        <label class="block text-xs font-bold text-gray-700 mb-1">Action</label>
                        <select name="action" class="w-full border border-gray-300 rounded-lg p-2 text-sm">
                            <option value="Check-out">Check Out</option>
                            <option value="Check-in">Check In</option>
                            <?php if(!hasRole('clerk')): ?><option value="Transfer">Transfer</option><?php endif; ?>
                        </select>
                    </div>
                    <div><label class="block text-xs font-bold text-gray-700 mb-1">Destination</label><input type="text" name="to_location" required class="w-full border border-gray-300 rounded-lg p-2 text-sm" placeholder="e.g. Radiology"></div>
                    <div><label class="block text-xs font-bold text-gray-700 mb-1">Reason</label><textarea name="reason" required rows="2" class="w-full border border-gray-300 rounded-lg p-2 text-sm"></textarea></div>
                    <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-2.5 rounded-lg shadow-sm text-sm">Confirm Movement</button>
                </form>
                <?php else: ?>
                    <div class="bg-gray-50 p-4 rounded-lg text-center text-sm text-gray-500 italic">Read-only access mode.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Upload Modal -->
<div id="uploadModal" class="hidden fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-xl w-full max-w-sm p-6">
        <h3 class="font-bold text-lg mb-4">Upload Document</h3>
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Select File (PDF, IMG)</label>
                <input type="file" name="attachment" required class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
                <p class="text-xs text-gray-400 mt-1">Max 5MB.</p>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <button type="button" onclick="document.getElementById('uploadModal').classList.add('hidden')" class="px-4 py-2 border rounded-lg text-sm hover:bg-gray-50">Cancel</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm hover:bg-blue-700">Upload</button>
            </div>
        </form>
    </div>
</div>

<script>lucide.createIcons();</script>
</body>
</html>