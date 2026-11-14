<aside class="bg-slate-900 w-64 flex-shrink-0 border-r border-slate-800 hidden lg:flex lg:flex-col">
    <div class="h-16 flex items-center justify-center border-b border-slate-800 bg-slate-950">
        <span class="text-xl font-bold text-white tracking-widest">KAWALA FTS</span>
    </div>

    <div class="flex-1 overflow-y-auto py-6 px-3 space-y-1">
        <?php 
        $role = $_SESSION['user_role'] ?? '';
        $nav = [
            ['link' => 'index.php', 'label' => 'Dashboard', 'icon' => 'layout-dashboard'],
            ['link' => 'files.php', 'label' => 'File Records', 'icon' => 'file-text'],
        ];
        
        if (in_array($role, ['admin', 'auditor', 'records_officer'])) {
            $nav[] = ['link' => 'movements.php', 'label' => 'Audit Log', 'icon' => 'activity'];
        }
        
        if ($role === 'admin') {
            $nav[] = ['link' => 'users.php', 'label' => 'Users', 'icon' => 'users'];
        }

        $current_page = basename($_SERVER['PHP_SELF']);
        
        foreach($nav as $item): 
            $active = ($current_page == $item['link']) ? 'bg-blue-600 text-white shadow-md' : 'text-slate-400 hover:bg-slate-800 hover:text-white';
        ?>
        <a href="<?php echo $item['link']; ?>" class="flex items-center px-4 py-3 text-sm font-medium rounded-lg transition-all duration-200 group <?php echo $active; ?>">
            <i data-lucide="<?php echo $item['icon']; ?>" class="w-5 h-5 mr-3 <?php echo ($current_page == $item['link']) ? 'text-white' : 'text-slate-500 group-hover:text-white'; ?>"></i>
            <?php echo $item['label']; ?>
        </a>
        <?php endforeach; ?>
    </div>

    <div class="p-4 border-t border-slate-800 space-y-2">
        <a href="profile.php" class="flex items-center px-4 py-2 text-sm font-medium text-slate-400 rounded-lg hover:bg-slate-800 hover:text-white transition-colors">
            <i data-lucide="user" class="w-5 h-5 mr-3"></i>
            My Profile
        </a>
        <a href="logout.php" class="flex items-center px-4 py-2 text-sm font-medium text-slate-400 rounded-lg hover:bg-red-500/10 hover:text-red-500 transition-colors">
            <i data-lucide="log-out" class="w-5 h-5 mr-3"></i>
            Sign Out
        </a>
    </div>
</aside>