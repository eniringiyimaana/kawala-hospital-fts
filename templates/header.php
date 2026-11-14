<?php
require_once '../src/config.php';
require_once '../src/auth.php';
require_once '../src/notifications.php';

// Trigger check (lightweight)
if (rand(1, 10) === 1) checkOverdueFiles($pdo); 

$myNotifs = [];
if (isset($_SESSION['user_id'])) {
    $myNotifs = getUnreadNotifications($pdo, $_SESSION['user_id']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kawala FTS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .fade-in { animation: fadeIn 0.3s ease-in-out; }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
    </style>
    <script>
        function toggleNotifs() {
            document.getElementById('notifDropdown').classList.toggle('hidden');
        }
        async function markRead(id, el) {
            await fetch('ajax_notifications.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=read&id=' + id
            });
            el.closest('li').remove();
            let badge = document.getElementById('notifBadge');
            if(badge) {
                let count = parseInt(badge.innerText) - 1;
                badge.innerText = count;
                if(count <= 0) badge.style.display = 'none';
            }
        }
    </script>
</head>
<body class="bg-gray-50 text-slate-800 font-sans antialiased h-screen flex overflow-hidden">

<!-- Sidebar -->
<?php include '../templates/sidebar.php'; ?>

<!-- Main Content -->
<div class="flex-1 flex flex-col min-w-0 overflow-hidden">
    
    <!-- Top Bar -->
    <header class="bg-white border-b border-gray-200 sticky top-0 z-30">
        <div class="px-6 py-4 flex items-center justify-between">
            <div class="flex items-center lg:hidden">
                <button class="text-gray-500 focus:outline-none"><i data-lucide="menu" class="w-6 h-6"></i></button>
            </div>
            
            <div class="flex-1 flex justify-between items-center">
                <h2 class="text-xl font-bold text-slate-800 hidden lg:block">Kawala Hospital</h2>
                
                <div class="flex items-center space-x-6 ml-auto">
                    <!-- Notifications -->
                    <div class="relative">
                        <button onclick="toggleNotifs()" class="relative text-gray-400 hover:text-gray-600 transition-colors p-1">
                            <i data-lucide="bell" class="w-6 h-6"></i>
                            <?php if (count($myNotifs) > 0): ?>
                                <span id="notifBadge" class="absolute top-0 right-0 h-4 w-4 bg-red-500 rounded-full text-[10px] text-white flex items-center justify-center font-bold border-2 border-white"><?php echo count($myNotifs); ?></span>
                            <?php endif; ?>
                        </button>
                        
                        <div id="notifDropdown" class="hidden absolute right-0 mt-3 w-80 bg-white rounded-xl shadow-lg border border-gray-100 z-50 overflow-hidden transform origin-top-right">
                            <div class="px-4 py-3 bg-gray-50 border-b border-gray-100 font-semibold text-sm text-gray-700 flex justify-between items-center">
                                <span>Notifications</span>
                            </div>
                            <ul class="max-h-80 overflow-y-auto divide-y divide-gray-50">
                                <?php if (empty($myNotifs)): ?>
                                    <li class="px-4 py-6 text-center text-sm text-gray-400">All caught up!</li>
                                <?php else: ?>
                                    <?php foreach($myNotifs as $n): ?>
                                    <li class="p-4 hover:bg-slate-50 transition-colors relative group">
                                        <div class="flex gap-3">
                                            <div class="mt-1">
                                                <?php if($n['type']=='warning'): ?>
                                                    <i data-lucide="alert-circle" class="w-5 h-5 text-amber-500"></i>
                                                <?php else: ?>
                                                    <i data-lucide="info" class="w-5 h-5 text-blue-500"></i>
                                                <?php endif; ?>
                                            </div>
                                            <div class="flex-1">
                                                <div class="flex justify-between items-start">
                                                    <p class="text-sm font-semibold text-gray-900"><?php echo htmlspecialchars($n['title']); ?></p>
                                                    <button onclick="markRead(<?php echo $n['id']; ?>, this)" class="text-gray-300 hover:text-blue-500 p-1"><i data-lucide="check" class="w-3 h-3"></i></button>
                                                </div>
                                                <p class="text-xs text-gray-600 mt-1 leading-snug"><?php echo htmlspecialchars($n['message']); ?></p>
                                                <?php if($n['related_file_id']): ?>
                                                    <a href="file_detail.php?id=<?php echo $n['related_file_id']; ?>" class="block mt-2 text-xs text-blue-600 font-medium hover:underline">View File &rarr;</a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>

                    <!-- Profile -->
                    <div class="flex items-center pl-6 border-l border-gray-200">
                        <div class="text-right mr-3 hidden sm:block">
                            <p class="text-sm font-semibold text-gray-900 leading-none"><?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                            <p class="text-xs text-gray-500 uppercase mt-1 tracking-wide font-medium"><?php echo str_replace('_', ' ', $_SESSION['user_role']); ?></p>
                        </div>
                        <div class="h-10 w-10 rounded-full bg-slate-800 text-white flex items-center justify-center font-bold text-lg shadow-sm">
                            <?php echo substr($_SESSION['user_name'], 0, 1); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <main class="flex-1 overflow-x-hidden overflow-y-auto bg-slate-50 p-6 lg:p-8">