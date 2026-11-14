<?php
require_once '../src/config.php';
require_once '../src/auth.php';
requireRole('admin');

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    
    if ($action === 'create' || $action === 'update') {
        $name = $_POST['name'];
        $email = $_POST['email'];
        $role = $_POST['role'];
        $deptId = !empty($_POST['department_id']) ? $_POST['department_id'] : null;
        
        if ($action === 'create') {
            $hash = password_hash('password', PASSWORD_BCRYPT); // Default password
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, department_id) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hash, $role, $deptId]);
        } elseif ($action === 'update') {
            $id = $_POST['id'];
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, role=?, department_id=? WHERE id=?");
            $stmt->execute([$name, $email, $role, $deptId, $id]);
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        // Prevent deleting self
        if ($id != $_SESSION['user_id']) {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
            $stmt->execute([$id]);
        }
    }
    
    // Redirect to avoid resubmission
    header("Location: users.php");
    exit();
}

// Fetch Users with Department Names
$stmt = $pdo->query("SELECT u.*, d.name as dept_name, d.code as dept_code 
                     FROM users u 
                     LEFT JOIN departments d ON u.department_id = d.id 
                     ORDER BY u.name ASC");
$users = $stmt->fetchAll();

// Fetch Departments for Dropdown
$depts = $pdo->query("SELECT * FROM departments ORDER BY name ASC")->fetchAll();

include '../templates/header.php';
?>

<div class="mb-6 flex justify-between items-center">
    <div>
        <h1 class="text-2xl font-bold text-gray-800">User Management</h1>
        <p class="text-sm text-gray-500">Manage system access, roles, and departments.</p>
    </div>
    <button onclick="openModal('create')" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded flex items-center shadow-sm">
        <i data-lucide="plus" class="w-4 h-4 mr-2"></i> Add User
    </button>
</div>

<div class="bg-white shadow-sm rounded-lg overflow-hidden border border-gray-200">
    <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
            <tr>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">User</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Role</th>
                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Department</th>
                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="bg-white divide-y divide-gray-200">
            <?php foreach($users as $u): ?>
            <tr class="hover:bg-gray-50">
                <td class="px-6 py-4 whitespace-nowrap">
                    <div class="flex items-center">
                        <div class="h-10 w-10 rounded-full bg-indigo-100 flex items-center justify-center text-indigo-600 font-bold">
                            <?php echo substr($u['name'], 0, 1); ?>
                        </div>
                        <div class="ml-4">
                            <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($u['name']); ?></div>
                            <div class="text-sm text-gray-500"><?php echo htmlspecialchars($u['email']); ?></div>
                        </div>
                    </div>
                </td>
                <td class="px-6 py-4 whitespace-nowrap">
                    <?php
                    $color = match($u['role']) {
                        'admin' => 'bg-purple-100 text-purple-800',
                        'records_officer' => 'bg-blue-100 text-blue-800',
                        'clerk' => 'bg-green-100 text-green-800',
                        'auditor' => 'bg-amber-100 text-amber-800',
                        default => 'bg-gray-100 text-gray-800'
                    };
                    $displayRole = ucwords(str_replace('_', ' ', $u['role']));
                    ?>
                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $color; ?>">
                        <?php echo $displayRole; ?>
                    </span>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                    <?php if($u['dept_name']): ?>
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800">
                            <?php echo htmlspecialchars($u['dept_name']); ?> (<?php echo htmlspecialchars($u['dept_code']); ?>)
                        </span>
                    <?php else: ?>
                        <span class="text-gray-400 italic">None</span>
                    <?php endif; ?>
                </td>
                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                    <button onclick='openModal("update", <?php echo json_encode($u); ?>)' class="text-indigo-600 hover:text-indigo-900 mr-3">Edit</button>
                    <?php if($u['id'] != $_SESSION['user_id']): ?>
                    <form method="POST" class="inline" onsubmit="return confirm('Delete this user?');">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $u['id']; ?>">
                        <button type="submit" class="text-red-600 hover:text-red-900">Delete</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- Add/Edit Modal -->
<div id="userModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center p-4 z-50">
    <div class="bg-white rounded-lg shadow-xl max-w-md w-full overflow-hidden">
        <div class="px-6 py-4 bg-gray-50 border-b flex justify-between items-center">
            <h3 id="modalTitle" class="text-lg font-bold text-gray-900">Add User</h3>
            <button onclick="closeModal()" class="text-gray-400 hover:text-gray-500">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form method="POST" class="p-6 space-y-4">
            <input type="hidden" name="action" id="formAction" value="create">
            <input type="hidden" name="id" id="userId">
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Full Name</label>
                <input type="text" name="name" id="userName" required class="mt-1 block w-full border rounded-md shadow-sm p-2">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Email</label>
                <input type="email" name="email" id="userEmail" required class="mt-1 block w-full border rounded-md shadow-sm p-2">
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Role</label>
                <select name="role" id="userRole" class="mt-1 block w-full border rounded-md shadow-sm p-2 bg-white">
                    <option value="viewer">Viewer</option>
                    <option value="clerk">Clerk</option>
                    <option value="records_officer">Records Officer</option>
                    <option value="auditor">Auditor</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            
            <div>
                <label class="block text-sm font-medium text-gray-700">Department</label>
                <select name="department_id" id="userDept" class="mt-1 block w-full border rounded-md shadow-sm p-2 bg-white">
                    <option value="">-- None --</option>
                    <?php foreach($depts as $d): ?>
                        <option value="<?php echo $d['id']; ?>"><?php echo htmlspecialchars($d['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="flex justify-end pt-4">
                <button type="button" onclick="closeModal()" class="mr-3 px-4 py-2 text-gray-700 bg-white border rounded-md hover:bg-gray-50">Cancel</button>
                <button type="submit" class="px-4 py-2 text-white bg-blue-600 rounded-md hover:bg-blue-700">Save</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(mode, user = null) {
        document.getElementById('userModal').classList.remove('hidden');
        document.getElementById('formAction').value = mode;
        
        if (mode === 'update' && user) {
            document.getElementById('modalTitle').innerText = 'Edit User';
            document.getElementById('userId').value = user.id;
            document.getElementById('userName').value = user.name;
            document.getElementById('userEmail').value = user.email;
            document.getElementById('userRole').value = user.role;
            document.getElementById('userDept').value = user.department_id || '';
        } else {
            document.getElementById('modalTitle').innerText = 'Add User';
            document.getElementById('userId').value = '';
            document.getElementById('userName').value = '';
            document.getElementById('userEmail').value = '';
            document.getElementById('userRole').value = 'viewer';
            document.getElementById('userDept').value = '';
        }
    }

    function closeModal() {
        document.getElementById('userModal').classList.add('hidden');
    }
    
    lucide.createIcons();
</script>
</body>
</html>