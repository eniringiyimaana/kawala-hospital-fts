<?php
require_once '../src/config.php';
require_once '../src/auth.php';
requireLogin();

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (password_verify($current, $user['password_hash'])) {
        if ($new === $confirm) {
            if (strlen($new) >= 6) {
                $newHash = password_hash($new, PASSWORD_BCRYPT);
                $update = $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
                $update->execute([$newHash, $_SESSION['user_id']]);
                
                logAudit($pdo, 'User', $_SESSION['user_id'], 'Password Change', 'User updated own password');
                $msg = "Password updated successfully.";
                $msgType = "green";
            } else {
                $msg = "New password must be at least 6 characters.";
                $msgType = "red";
            }
        } else {
            $msg = "New passwords do not match.";
            $msgType = "red";
        }
    } else {
        $msg = "Current password is incorrect.";
        $msgType = "red";
    }
}

include '../templates/header.php';
?>

<div class="max-w-2xl mx-auto">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">My Profile</h1>

    <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex items-center gap-4">
            <div class="h-16 w-16 rounded-full bg-slate-900 text-white flex items-center justify-center text-2xl font-bold">
                <?php echo substr($_SESSION['user_name'], 0, 1); ?>
            </div>
            <div>
                <h2 class="text-xl font-bold text-gray-900"><?php echo htmlspecialchars($_SESSION['user_name']); ?></h2>
                <p class="text-gray-500 capitalize"><?php echo str_replace('_', ' ', $_SESSION['user_role']); ?></p>
            </div>
        </div>

        <div class="p-6">
            <h3 class="font-bold text-gray-800 mb-4">Security Settings</h3>
            
            <?php if($msg): ?>
                <div class="mb-4 p-3 rounded-lg text-sm font-medium <?php echo $msgType == 'green' ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700'; ?>">
                    <?php echo htmlspecialchars($msg); ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4 max-w-md">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Current Password</label>
                    <input type="password" name="current_password" required class="w-full border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">New Password</label>
                    <input type="password" name="new_password" required class="w-full border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Confirm New Password</label>
                    <input type="password" name="confirm_password" required class="w-full border border-gray-300 rounded-lg p-2.5 focus:ring-2 focus:ring-blue-500 outline-none">
                </div>
                <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-white font-medium py-2 px-4 rounded-lg transition-colors">
                    Update Password
                </button>
            </form>
        </div>
    </div>
</div>
<script>lucide.createIcons();</script>
</body>
</html>