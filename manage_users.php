<?php
// add_user.php - Add / Edit / Delete users
require_once 'config.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header('Location: login.php');
    exit();
}

$message = '';
$error   = '';

// ─── DELETE ───────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $deleteId = (int)($_POST['delete_id'] ?? 0);

    if ($deleteId === (int)$_SESSION['user_id']) {
        $error = 'You cannot delete your own account.';
    } elseif ($deleteId > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$deleteId]);
            $message = 'User deleted successfully.';
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// ─── UPDATE ───────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $updateId       = (int)($_POST['edit_id']       ?? 0);
    $editUsername   = trim($_POST['edit_username']  ?? '');
    $editRole       = $_POST['edit_role']            ?? 'user';
    $editPassword   = $_POST['edit_password']        ?? '';
    $editConfirm    = $_POST['edit_confirm_password']?? '';

    if (empty($editUsername)) {
        $error = 'Username is required.';
    } elseif (!empty($editPassword) && $editPassword !== $editConfirm) {
        $error = 'Passwords do not match.';
    } elseif (!empty($editPassword) && strlen($editPassword) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        try {
            // Check duplicate username (excluding current user)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
            $stmt->execute([$editUsername, $updateId]);
            if ($stmt->fetch()) {
                $error = 'Username already taken by another user.';
            } else {
                if (!empty($editPassword)) {
                    $hashed = password_hash($editPassword, PASSWORD_DEFAULT);
                    $stmt   = $pdo->prepare("UPDATE users SET username = ?, role = ?, password = ? WHERE id = ?");
                    $stmt->execute([$editUsername, $editRole, $hashed, $updateId]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?");
                    $stmt->execute([$editUsername, $editRole, $updateId]);
                }
                $message = 'User updated successfully.';
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// ─── ADD ──────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add') {
    $username         = trim($_POST['username']         ?? '');
    $password         = $_POST['password']               ?? '';
    $confirm_password = $_POST['confirm_password']       ?? '';
    $role             = $_POST['role']                   ?? 'user';

    if (empty($username) || empty($password)) {
        $error = 'Username and password are required.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $error = 'Username already exists.';
            } else {
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
                $stmt->execute([$username, $hashed_password, $role]);
                $message  = 'User added successfully!';
                $_POST    = [];
            }
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    }
}

// ─── FETCH DATA ───────────────────────────────────────────────────────────────
$stmt        = $pdo->query("SELECT id, username, role, created_at FROM users ORDER BY created_at DESC LIMIT 10");
$recentUsers = $stmt->fetchAll();

$stmt       = $pdo->query("SELECT COUNT(*) as total FROM users");
$totalUsers = $stmt->fetch()['total'];

$openAddPanel  = ($message || $error) && isset($_POST['action']) && $_POST['action'] === 'add'  ? 'true' : 'false';
$openEditPanel = ($message || $error) && isset($_POST['action']) && $_POST['action'] === 'update'? 'true' : 'false';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add User | Data Monitor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body { background:#f8fafc; font-family:system-ui,-apple-system,sans-serif; }

        ::-webkit-scrollbar { width:6px; height:6px; }
        ::-webkit-scrollbar-track { background:#e2e8f0; border-radius:10px; }
        ::-webkit-scrollbar-thumb { background:#ea580c; border-radius:10px; }
        ::-webkit-scrollbar-thumb:hover { background:#c2410c; }

        .sidebar {
            background:linear-gradient(180deg,#1e293b 0%,#0f172a 100%);
            box-shadow:4px 0 20px rgba(0,0,0,.1);
            position:relative;
        }
        .sidebar::after {
            content:''; position:absolute; top:0; right:0; width:1px; height:100%;
            background:linear-gradient(180deg,#ea580c 0%,#f97316 50%,#ea580c 100%);
            opacity:.3;
        }
        .logo-container { border-bottom:1px solid rgba(255,255,255,.08); }
        .logo-icon { background:linear-gradient(135deg,#ea580c 0%,#f97316 100%); box-shadow:0 4px 12px rgba(234,88,12,.3); }

        .nav-item { position:relative; transition:all .3s cubic-bezier(.4,0,.2,1); margin:4px 12px; border-radius:12px; }
        .nav-link-custom { display:flex; align-items:center; gap:12px; padding:10px 16px; border-radius:12px; color:#94a3b8; transition:all .3s ease; font-size:.875rem; font-weight:500; }
        .nav-link-custom i { width:20px; font-size:1rem; transition:all .3s ease; }
        .nav-link-custom:hover { background:rgba(234,88,12,.12); color:#f97316; transform:translateX(4px); }
        .nav-link-custom:hover i { color:#f97316; transform:scale(1.05); }
        .nav-item.active { background:linear-gradient(135deg,#ea580c 0%,#f97316 100%); box-shadow:0 4px 12px rgba(234,88,12,.3); }
        .nav-item.active .nav-link-custom { color:white; }
        .nav-item.active .nav-link-custom i { color:white; }

        .user-profile { border-top:1px solid rgba(255,255,255,.08); background:rgba(0,0,0,.2); }
        .user-avatar { background:linear-gradient(135deg,#ea580c 0%,#f97316 100%); box-shadow:0 2px 8px rgba(234,88,12,.3); }
        .logout-btn { transition:all .3s ease; }
        .logout-btn:hover { background:rgba(239,68,68,.15); color:#f87171; transform:translateX(4px); }

        .btn-gradient { background:linear-gradient(135deg,#ea580c 0%,#f97316 100%); transition:all .3s ease; }
        .btn-gradient:hover { background:linear-gradient(135deg,#c2410c 0%,#ea580c 100%); transform:translateY(-2px); box-shadow:0 8px 20px rgba(234,88,12,.3); }

        .table-hover tr { transition:all .2s ease; }
        .table-hover tr:hover { background:#fff7ed; }

        /* Slide Panel */
        .slide-panel { position:fixed; top:0; right:-500px; width:440px; height:100vh; background:white; box-shadow:-5px 0 30px rgba(0,0,0,.15); transition:right .4s cubic-bezier(.4,0,.2,1); z-index:1000; overflow-y:auto; }
        .slide-panel.open { right:0; }
        .overlay { position:fixed; inset:0; background:rgba(0,0,0,.3); backdrop-filter:blur(2px); z-index:999; display:none; }
        .overlay.show { display:block; }

        /* Tab Trigger */
        .tab-trigger { position:fixed; right:0; top:50%; transform:translateY(-50%); background:linear-gradient(135deg,#ea580c 0%,#f97316 100%); color:white; padding:16px 10px; border-radius:12px 0 0 12px; cursor:pointer; z-index:998; writing-mode:vertical-rl; text-orientation:mixed; font-weight:700; font-size:13px; letter-spacing:1px; box-shadow:-3px 0 15px rgba(234,88,12,.4); transition:all .3s ease; display:flex; align-items:center; gap:8px; }
        .tab-trigger:hover { padding-right:14px; background:linear-gradient(135deg,#c2410c 0%,#ea580c 100%); box-shadow:-5px 0 20px rgba(234,88,12,.5); }
        .tab-trigger.hidden-tab { display:none; }

        input:focus, select:focus { border-color:#ea580c!important; box-shadow:0 0 0 3px rgba(234,88,12,.1)!important; outline:none; }

        .stat-card { transition:all .3s cubic-bezier(.4,0,.2,1); border:1px solid #e2e8f0; }
        .stat-card:hover { transform:translateY(-2px); box-shadow:0 10px 25px -5px rgba(0,0,0,.1); border-color:#fed7aa; }

        .data-table { border-collapse:separate; border-spacing:0; width:100%; }
        .data-table thead th { background:#f8fafc; color:#475569; font-weight:600; font-size:.7rem; text-transform:uppercase; letter-spacing:.05em; border-bottom:2px solid #e2e8f0; padding:12px 16px; }
        .data-table tbody td { padding:12px 16px; border-bottom:1px solid #f1f5f9; }

        .badge-admin { background:#fef3c7; color:#d97706; border:1px solid #fde68a; padding:4px 10px; border-radius:20px; font-size:.7rem; font-weight:600; display:inline-flex; align-items:center; gap:4px; }
        .badge-user  { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; padding:4px 10px; border-radius:20px; font-size:.7rem; font-weight:600; display:inline-flex; align-items:center; gap:4px; }

        /* Action Buttons */
        .action-btn { display:inline-flex; align-items:center; justify-content:center; width:30px; height:30px; border-radius:8px; transition:all .2s ease; cursor:pointer; border:none; }
        .edit-btn  { background:#eff6ff; color:#3b82f6; }
        .edit-btn:hover  { background:#3b82f6; color:white; transform:scale(1.1); }
        .del-btn   { background:#fef2f2; color:#ef4444; }
        .del-btn:hover   { background:#ef4444; color:white; transform:scale(1.1); }

        /* Delete Confirm Modal */
        .modal-backdrop { position:fixed; inset:0; background:rgba(0,0,0,.45); backdrop-filter:blur(3px); z-index:2000; display:none; align-items:center; justify-content:center; }
        .modal-backdrop.show { display:flex; }
        .modal-box { background:white; border-radius:20px; padding:32px; max-width:400px; width:90%; box-shadow:0 25px 60px rgba(0,0,0,.2); animation:popIn .25s ease; }
        @keyframes popIn { from { transform:scale(.9); opacity:0; } to { transform:scale(1); opacity:1; } }
    </style>
</head>
<body>
<div class="flex h-screen">

    <!-- Sidebar -->
    <aside class="w-72 sidebar flex flex-col">
        <div class="logo-container px-5 py-5">
            <div class="flex items-center gap-3">
                <div class="logo-icon w-10 h-10 rounded-xl flex items-center justify-center">
                    <i class="fas fa-chart-line text-white text-lg"></i>
                </div>
                <div>
                    <h1 class="text-white text-lg font-bold tracking-tight">Data Monitor</h1>
                    <p class="text-orange-400/70 text-xs font-medium">Admin Control Panel</p>
                </div>
            </div>
        </div>
        <nav class="flex-1 py-5">
            <div class="px-3 mb-2">
                <p class="text-white/40 text-xs font-semibold uppercase tracking-wider px-3 mb-2">Main</p>
                <div class="nav-item">
                    <a href="admin_dashboard.php" class="nav-link-custom"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a>
                </div>
            </div>
            <div class="px-3 mt-4">
                <p class="text-white/40 text-xs font-semibold uppercase tracking-wider px-3 mb-2">Management</p>
                <div class="nav-item"><a href="manage_records.php" class="nav-link-custom"><i class="fas fa-database"></i><span>Manage Records</span></a></div>
                <div class="nav-item"><a href="bulk_upload.php"    class="nav-link-custom"><i class="fas fa-upload"></i><span>Bulk Upload</span></a></div>
                <div class="nav-item active"><a href="add_user.php" class="nav-link-custom"><i class="fas fa-users"></i><span>User Management</span></a></div>
            </div>
            <div class="px-3 mt-4">
                <p class="text-white/40 text-xs font-semibold uppercase tracking-wider px-3 mb-2">Analytics</p>
                <div class="nav-item"><a href="admin_dashboard.php?tab=activity" class="nav-link-custom"><i class="fas fa-chart-line"></i><span>User Activity</span></a></div>
            </div>
        </nav>
        <div class="user-profile p-4">
            <div class="flex items-center gap-3 mb-3">
                <div class="user-avatar w-10 h-10 rounded-xl flex items-center justify-center">
                    <i class="fas fa-user-circle text-white text-xl"></i>
                </div>
                <div class="flex-1">
                    <p class="text-white text-sm font-semibold"><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                    <div class="flex items-center gap-1">
                        <span class="w-1.5 h-1.5 bg-green-500 rounded-full"></span>
                        <p class="text-white/50 text-xs">Administrator</p>
                    </div>
                </div>
            </div>
            <a href="logout.php" class="logout-btn flex items-center gap-2 px-3 py-2 text-sm text-white/60 hover:text-red-400 rounded-lg transition w-full">
                <i class="fas fa-sign-out-alt"></i><span>Logout</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 overflow-y-auto bg-gray-50">
        <div class="p-8">
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-800">
                    <i class="fas fa-user-plus text-orange-500 mr-2"></i>User Management
                </h1>
                <p class="text-gray-500 mt-1">View, edit and manage all system users</p>
            </div>

            <!-- Flash Messages (non-panel actions) -->
            <?php if ($message && !in_array($_POST['action'] ?? '', ['add'])): ?>
            <div id="flashMessage" class="bg-green-50 border-l-4 border-green-500 text-green-700 p-3 rounded-lg mb-6 text-sm flex items-center gap-2 transition-all duration-500">
                <i class="fas fa-check-circle"></i><?php echo htmlspecialchars($message); ?>
            </div>
            <?php endif; ?>
            <?php if ($error && !in_array($_POST['action'] ?? '', ['add', 'update'])): ?>
            <div id="flashMessage" class="bg-red-50 border-l-4 border-red-500 text-red-700 p-3 rounded-lg mb-6 text-sm flex items-center gap-2 transition-all duration-500">
                <i class="fas fa-exclamation-circle"></i><?php echo htmlspecialchars($error); ?>
            </div>
            <?php endif; ?>

            <!-- Stats -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                <div class="stat-card bg-white rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div><p class="text-xs text-gray-500 font-medium">Total Users</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo $totalUsers; ?></p></div>
                        <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center"><i class="fas fa-users text-orange-500 text-lg"></i></div>
                    </div>
                </div>
                <div class="stat-card bg-white rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div><p class="text-xs text-gray-500 font-medium">Admins</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo count(array_filter($recentUsers, fn($u) => $u['role']==='admin')); ?></p></div>
                        <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center"><i class="fas fa-shield-alt text-purple-500 text-lg"></i></div>
                    </div>
                </div>
                <div class="stat-card bg-white rounded-2xl p-5">
                    <div class="flex items-center justify-between">
                        <div><p class="text-xs text-gray-500 font-medium">Regular Users</p>
                            <p class="text-2xl font-bold text-gray-800"><?php echo count(array_filter($recentUsers, fn($u) => $u['role']==='user')); ?></p></div>
                        <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center"><i class="fas fa-user text-green-500 text-lg"></i></div>
                    </div>
                </div>
            </div>

            <!-- Recent Users Table -->
            <div class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                        <i class="fas fa-list text-orange-500"></i>Recent Users
                    </h2>
                    <span class="text-xs bg-gray-100 text-gray-600 px-3 py-1 rounded-full">
                        Showing <?php echo count($recentUsers); ?> of <?php echo $totalUsers; ?>
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th class="px-6 py-3 text-left">ID</th>
                                <th class="px-6 py-3 text-left">Username</th>
                                <th class="px-6 py-3 text-left">Role</th>
                                <th class="px-6 py-3 text-left">Joined Date</th>
                                <th class="px-6 py-3 text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentUsers)): ?>
                                <tr><td colspan="5" class="px-6 py-12 text-center text-gray-500"><i class="fas fa-info-circle mr-2"></i>No users found</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentUsers as $user): ?>
                                <tr class="table-hover">
                                    <td class="px-6 py-3 text-sm text-gray-600 font-mono">#<?php echo $user['id']; ?></td>
                                    <td class="px-6 py-3">
                                        <div class="flex items-center gap-2">
                                            <div class="w-8 h-8 bg-gray-100 rounded-lg flex items-center justify-center">
                                                <i class="fas fa-user-circle text-orange-500"></i>
                                            </div>
                                            <span class="text-sm font-medium text-gray-800"><?php echo htmlspecialchars($user['username']); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-3">
                                        <?php if ($user['role'] === 'admin'): ?>
                                            <span class="badge-admin"><i class="fas fa-shield-alt"></i> Admin</span>
                                        <?php else: ?>
                                            <span class="badge-user"><i class="fas fa-user"></i> User</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-3 text-sm text-gray-500">
                                        <i class="far fa-calendar-alt text-gray-400 mr-1"></i>
                                        <?php echo date('d M Y, h:i A', strtotime($user['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-3">
                                        <div class="flex items-center justify-center gap-2">
                                            <!-- Edit Button -->
                                            <button class="action-btn edit-btn"
                                                    title="Edit User"
                                                    onclick="openEditPanel(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars(addslashes($user['username'])); ?>', '<?php echo $user['role']; ?>')">
                                                <i class="fas fa-pencil-alt text-xs"></i>
                                            </button>
                                            <!-- Delete Button (disabled for own account) -->
                                            <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <button class="action-btn del-btn"
                                                    title="Delete User"
                                                    onclick="confirmDelete(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars(addslashes($user['username'])); ?>')">
                                                <i class="fas fa-trash-alt text-xs"></i>
                                            </button>
                                            <?php else: ?>
                                            <button class="action-btn" style="background:#f1f5f9;color:#94a3b8;cursor:not-allowed;" title="Cannot delete yourself" disabled>
                                                <i class="fas fa-trash-alt text-xs"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="px-6 py-4 bg-gray-50 border-t border-gray-100 flex justify-between items-center">
                    <a href="manage_users.php" class="text-orange-600 text-sm font-semibold hover:text-orange-700 flex items-center gap-1 transition">
                        <i class="fas fa-users"></i> Manage All Users <i class="fas fa-arrow-right ml-1"></i>
                    </a>
                    <a href="admin_dashboard.php" class="text-gray-500 text-sm hover:text-gray-700 flex items-center gap-1 transition">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- ════════════════════════════════════════════════
     ADD USER — Slide Panel
════════════════════════════════════════════════ -->
<div class="slide-panel" id="addPanel">
    <div class="bg-gradient-to-r from-orange-500 to-orange-600 px-6 py-5 sticky top-0">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-white/20 rounded-full flex items-center justify-center">
                    <i class="fas fa-user-plus text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-white font-bold text-lg">Add New User</h2>
                    <p class="text-white/70 text-xs">Create a new user account</p>
                </div>
            </div>
            <button onclick="closePanel('add')" class="w-8 h-8 bg-white/20 hover:bg-white/30 rounded-full flex items-center justify-center transition">
                <i class="fas fa-times text-white"></i>
            </button>
        </div>
    </div>
    <div class="px-6 py-6">
        <?php if ($message && ($_POST['action'] ?? '') === 'add'): ?>
        <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-3 rounded-lg mb-4 text-sm flex items-center gap-2">
            <i class="fas fa-check-circle"></i><?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>
        <?php if ($error && ($_POST['action'] ?? '') === 'add'): ?>
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-3 rounded-lg mb-4 text-sm flex items-center gap-2">
            <i class="fas fa-exclamation-circle"></i><?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="add">
            <div>
                <label class="block text-gray-700 text-xs font-semibold mb-1"><i class="fas fa-user mr-1 text-orange-500"></i>Username *</label>
                <input type="text" name="username" required value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                       class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg" placeholder="Enter username">
            </div>
            <div>
                <label class="block text-gray-700 text-xs font-semibold mb-1"><i class="fas fa-tag mr-1 text-orange-500"></i>Role *</label>
                <select name="role" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                    <option value="user"  <?php echo ($_POST['role'] ?? '') === 'user'  ? 'selected' : ''; ?>>User</option>
                    <option value="admin" <?php echo ($_POST['role'] ?? '') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            <div>
                <label class="block text-gray-700 text-xs font-semibold mb-1"><i class="fas fa-lock mr-1 text-orange-500"></i>Password * <span class="text-gray-400 font-normal">(min 6 chars)</span></label>
                <div class="relative">
                    <input type="password" name="password" id="add_password" required
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg pr-10" placeholder="Enter password">
                    <button type="button" onclick="toggleVis('add_password','add_pw_icon')" class="absolute right-3 top-2.5 text-gray-400 hover:text-orange-500">
                        <i id="add_pw_icon" class="fas fa-eye text-sm"></i>
                    </button>
                </div>
            </div>
            <div>
                <label class="block text-gray-700 text-xs font-semibold mb-1"><i class="fas fa-check-circle mr-1 text-orange-500"></i>Confirm Password *</label>
                <div class="relative">
                    <input type="password" name="confirm_password" id="add_confirm" required
                           class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg pr-10" placeholder="Confirm password">
                    <button type="button" onclick="toggleVis('add_confirm','add_conf_icon')" class="absolute right-3 top-2.5 text-gray-400 hover:text-orange-500">
                        <i id="add_conf_icon" class="fas fa-eye text-sm"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="btn-gradient w-full text-white py-2.5 rounded-lg font-bold text-sm flex items-center justify-center gap-2">
                <i class="fas fa-user-plus"></i> Add User
            </button>
            <button type="button" onclick="closePanel('add')" class="w-full text-gray-500 border border-gray-300 py-2.5 rounded-lg font-semibold text-sm hover:bg-gray-50 transition flex items-center justify-center gap-2">
                <i class="fas fa-times"></i> Cancel
            </button>
        </form>
    </div>
</div>

<!-- ════════════════════════════════════════════════
     EDIT USER — Slide Panel
════════════════════════════════════════════════ -->
<div class="slide-panel" id="editPanel">
    <div class="bg-gradient-to-r from-blue-500 to-blue-600 px-6 py-5 sticky top-0">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 bg-white/20 rounded-full flex items-center justify-center">
                    <i class="fas fa-user-edit text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-white font-bold text-lg">Edit User</h2>
                    <p class="text-white/70 text-xs">Update user details</p>
                </div>
            </div>
            <button onclick="closePanel('edit')" class="w-8 h-8 bg-white/20 hover:bg-white/30 rounded-full flex items-center justify-center transition">
                <i class="fas fa-times text-white"></i>
            </button>
        </div>
    </div>
    <div class="px-6 py-6">
        <?php if ($message && ($_POST['action'] ?? '') === 'update'): ?>
        <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-3 rounded-lg mb-4 text-sm flex items-center gap-2">
            <i class="fas fa-check-circle"></i><?php echo htmlspecialchars($message); ?>
        </div>
        <?php endif; ?>
        <?php if ($error && ($_POST['action'] ?? '') === 'update'): ?>
        <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-3 rounded-lg mb-4 text-sm flex items-center gap-2">
            <i class="fas fa-exclamation-circle"></i><?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="edit_id" id="editId">

            <div>
                <label class="block text-gray-700 text-xs font-semibold mb-1"><i class="fas fa-user mr-1 text-blue-500"></i>Username *</label>
                <input type="text" name="edit_username" id="editUsername" required
                       class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg" placeholder="Username">
            </div>
            <div>
                <label class="block text-gray-700 text-xs font-semibold mb-1"><i class="fas fa-tag mr-1 text-blue-500"></i>Role *</label>
                <select name="edit_role" id="editRole" class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg">
                    <option value="user">User</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="bg-blue-50 rounded-xl p-4 border border-blue-100">
                <p class="text-xs text-blue-600 font-semibold mb-3"><i class="fas fa-lock mr-1"></i>Change Password <span class="font-normal text-blue-400">(leave blank to keep current)</span></p>
                <div class="space-y-3">
                    <div class="relative">
                        <input type="password" name="edit_password" id="edit_password"
                               class="w-full px-3 py-2 text-sm border border-blue-200 rounded-lg bg-white pr-10" placeholder="New password">
                        <button type="button" onclick="toggleVis('edit_password','edit_pw_icon')" class="absolute right-3 top-2.5 text-gray-400 hover:text-blue-500">
                            <i id="edit_pw_icon" class="fas fa-eye text-sm"></i>
                        </button>
                    </div>
                    <div class="relative">
                        <input type="password" name="edit_confirm_password" id="edit_confirm"
                               class="w-full px-3 py-2 text-sm border border-blue-200 rounded-lg bg-white pr-10" placeholder="Confirm new password">
                        <button type="button" onclick="toggleVis('edit_confirm','edit_conf_icon')" class="absolute right-3 top-2.5 text-gray-400 hover:text-blue-500">
                            <i id="edit_conf_icon" class="fas fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white py-2.5 rounded-lg font-bold text-sm flex items-center justify-center gap-2 transition">
                <i class="fas fa-save"></i> Save Changes
            </button>
            <button type="button" onclick="closePanel('edit')" class="w-full text-gray-500 border border-gray-300 py-2.5 rounded-lg font-semibold text-sm hover:bg-gray-50 transition flex items-center justify-center gap-2">
                <i class="fas fa-times"></i> Cancel
            </button>
        </form>
    </div>
</div>

<!-- Tab Trigger (Add) -->
<div class="tab-trigger" id="tabTrigger" onclick="openPanel('add')">
    <i class="fas fa-user-plus" style="writing-mode:horizontal-tb;font-size:16px;"></i>
    Add New User
</div>

<!-- Overlay -->
<div class="overlay" id="overlay" onclick="closeBoth()"></div>

<!-- ════════════════════════════════════════════════
     DELETE CONFIRM MODAL
════════════════════════════════════════════════ -->
<div class="modal-backdrop" id="deleteModal">
    <div class="modal-box">
        <div class="text-center mb-6">
            <div class="w-16 h-16 bg-red-100 rounded-full flex items-center justify-center mx-auto mb-4">
                <i class="fas fa-trash-alt text-red-500 text-2xl"></i>
            </div>
            <h3 class="text-xl font-bold text-gray-800">Delete User?</h3>
            <p class="text-gray-500 text-sm mt-1">You are about to delete <span id="deleteUsername" class="font-semibold text-gray-700"></span>. This action cannot be undone.</p>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="delete_id" id="deleteUserId">
            <div class="flex gap-3">
                <button type="button" onclick="closeDeleteModal()"
                        class="flex-1 py-2.5 border border-gray-300 text-gray-600 rounded-xl font-semibold text-sm hover:bg-gray-50 transition">
                    Cancel
                </button>
                <button type="submit"
                        class="flex-1 py-2.5 bg-gradient-to-r from-red-500 to-red-600 hover:from-red-600 hover:to-red-700 text-white rounded-xl font-bold text-sm transition flex items-center justify-center gap-2">
                    <i class="fas fa-trash-alt"></i> Yes, Delete
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    /* ── Panel helpers ─────────────────────────── */
    function openPanel(type) {
        const panel  = type === 'add' ? 'addPanel' : 'editPanel';
        document.getElementById(panel).classList.add('open');
        document.getElementById('overlay').classList.add('show');
        document.getElementById('tabTrigger').classList.add('hidden-tab');
        document.body.style.overflow = 'hidden';
    }

    function closePanel(type) {
        const panel = type === 'add' ? 'addPanel' : 'editPanel';
        document.getElementById(panel).classList.remove('open');
        // only hide overlay if both panels are closed
        if (!document.getElementById('addPanel').classList.contains('open') &&
            !document.getElementById('editPanel').classList.contains('open')) {
            document.getElementById('overlay').classList.remove('show');
            document.getElementById('tabTrigger').classList.remove('hidden-tab');
            document.body.style.overflow = '';
        }
    }

    function closeBoth() {
        closePanel('add');
        closePanel('edit');
    }

    /* ── Edit panel ────────────────────────────── */
    function openEditPanel(id, username, role) {
        document.getElementById('editId').value       = id;
        document.getElementById('editUsername').value = username;
        document.getElementById('editRole').value     = role;
        // clear password fields
        document.getElementById('edit_password').value = '';
        document.getElementById('edit_confirm').value  = '';
        openPanel('edit');
    }

    /* ── Delete modal ──────────────────────────── */
    function confirmDelete(id, username) {
        document.getElementById('deleteUserId').value   = id;
        document.getElementById('deleteUsername').textContent = username;
        document.getElementById('deleteModal').classList.add('show');
    }

    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.remove('show');
    }

    /* ── Password toggle ───────────────────────── */
    function toggleVis(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon  = document.getElementById(iconId);
        input.type = input.type === 'password' ? 'text' : 'password';
        icon.classList.toggle('fa-eye');
        icon.classList.toggle('fa-eye-slash');
    }

    /* ── Auto-hide flash message after 4 s ─────── */
    const flash = document.getElementById('flashMessage');
    if (flash) {
        setTimeout(() => {
            flash.style.opacity = '0';
            flash.style.transform = 'translateY(-6px)';
            setTimeout(() => flash.remove(), 500);
        }, 4000);
    }

    /* ── Auto-open panels after form submission ── */
    <?php if ($openAddPanel === 'true'): ?>
        window.addEventListener('DOMContentLoaded', () => openPanel('add'));
    <?php endif; ?>
    <?php if ($openEditPanel === 'true'): ?>
        window.addEventListener('DOMContentLoaded', () => openPanel('edit'));
    <?php endif; ?>
</script>
</body>
</html>