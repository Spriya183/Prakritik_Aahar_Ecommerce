<?php
require_once '../../common/session.php';
require_once '../../common/db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../../user/views/login.php');
    exit;
}
$msg = '';
// Handle delete user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'], $_POST['user_id'])) {
    $uid = intval($_POST['user_id']);
    if ($uid == $_SESSION['user']['id']) {
        $msg = '<div class="msg-error">You cannot delete your own account.</div>';
    } else {
        $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$uid]);
        $msg = '<div class="msg-success">User deleted successfully!</div>';
    }
}
// Handle edit user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_user'], $_POST['user_id'])) {
    $uid = intval($_POST['user_id']);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = $_POST['role'] ?? 'user';
    $status = $_POST['status'] ?? 'active';
    $valid_statuses = ['active','inactive','blocked','pending','suspended'];
    if ($name && $email && in_array($role, ['admin','user']) && in_array($status, $valid_statuses)) {
        $stmt = $pdo->prepare('UPDATE users SET name=?, email=?, role=?, status=? WHERE id=?');
        $ok = $stmt->execute([$name, $email, $role, $status, $uid]);
        $msg = $ok ? '<div class="msg-success">User updated successfully!</div>' : '<div class="msg-error">Failed to update user.</div>';
    } else {
        $msg = '<div class="msg-error">Please fill all required fields.</div>';
    }
}
// Fetch all users
$users = $pdo->query('SELECT * FROM users ORDER BY id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users | Admin | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <style>
        :root { --green: #4CAF50; --brown: #795548; --cream: #FFF8E1; }
        body { margin: 0; font-family: 'Lato', 'Merriweather', Arial, sans-serif; background: var(--cream); color: #333; }
        .admin-layout { display: flex; min-height: 100vh; }
        .sidebar { width: 230px; background: var(--green); color: var(--cream); display: flex; flex-direction: column; padding: 2rem 1rem 1rem 1rem; min-height: 100vh; }
        .sidebar h2 { font-family: 'Merriweather', serif; font-size: 1.5rem; margin: 0 0 2rem 0; color: #FFF8E1; text-align: center; }
        .sidebar a { color: var(--cream); text-decoration: none; font-size: 1.08rem; margin: 0.7rem 0; padding: 0.6rem 1rem; border-radius: 6px; display: block; transition: background 0.2s; }
        .sidebar a:hover, .sidebar a.active { background: #388E3C; }
        .main-content { flex: 1; padding: 2.5rem 2rem; }
        .section-title { color: var(--green); font-family: 'Merriweather', serif; font-size: 2rem; margin-bottom: 1.5rem; }
        .msg-success { background: #e8f5e9; color: #388E3C; border: 1px solid #4CAF50; padding: 0.7rem 1rem; border-radius: 6px; margin-bottom: 1rem; text-align: center; }
        .msg-error { background: #ffebee; color: #E53935; border: 1px solid #E53935; padding: 0.7rem 1rem; border-radius: 6px; margin-bottom: 1rem; text-align: center; }
        .user-table { width: 100%; border-collapse: collapse; margin-top: 2rem; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px #0001; }
        .user-table th, .user-table td { padding: 0.8rem; text-align: left; }
        .user-table th { background: var(--green); color: var(--cream); }
        .user-table tr:nth-child(even) { background: #FFF8E1; }
        .user-table tr:hover { background: #f1f8e9; }
        .user-table .actions button, .user-table .actions form { display:inline; }
        .user-table .actions button { margin-right: 3px; }
        .status-badge { display:inline-block; padding:0.3em 0.9em; border-radius:12px; font-size:0.98em; font-weight:600; letter-spacing:0.5px; }
        .status-active { background:#e8f5e9; color:#388E3C; border:1px solid #4CAF50; }
        .status-inactive { background:#fffde7; color:#bfa600; border:1px solid #ffe082; }
        .status-blocked { background:#ffebee; color:#E53935; border:1px solid #E53935; }
        .status-pending { background:#e3f2fd; color:#1976d2; border:1px solid #90caf9; }
        .status-suspended { background:#f3e5f5; color:#6a1b9a; border:1px solid #ce93d8; }
        .modal-bg { display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:#0008; z-index:1000; align-items:center; justify-content:center; }
        .modal-bg.active { display:flex; }
        .modal { background:#fff; border-radius:12px; box-shadow:0 2px 16px #0003; padding:2rem 2.5rem; min-width:320px; max-width:95vw; }
        .modal h3 { color:var(--green); font-family:'Merriweather',serif; margin-top:0; }
        .modal label { color:#795548; font-weight:500; }
        .modal input, .modal select { padding:0.6rem; border-radius:6px; border:1px solid #ccc; font-size:1rem; margin-bottom:0.7rem; }
        .modal .modal-actions { display:flex; gap:1rem; justify-content:flex-end; margin-top:1rem; }
        .modal .modal-btn { background:var(--green); color:var(--cream); border:none; padding:0.6rem 1.5rem; border-radius:6px; font-size:1rem; font-weight:bold; cursor:pointer; }
        .modal .modal-btn.cancel { background:#E53935; }
        .modal .modal-btn:hover { opacity:0.9; }
        @media (max-width: 900px) { .admin-layout { flex-direction: column; } .sidebar { width: 100%; min-height: unset; flex-direction: row; overflow-x: auto; padding: 1rem 0.2rem; } .sidebar h2 { display: none; } .sidebar a { margin: 0 0.5rem; font-size: 1rem; padding: 0.6rem 0.7rem; } }
    </style>
</head>
<body>
<div class="admin-layout">
    <nav class="sidebar">
        <h2>Admin Panel</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_products.php">Manage Products</a>
        <a href="orders.php">Orders</a>
        <a href="payments.php">Payments</a>
        <a href="users.php" class="active">Users</a>
        <a href="categories.php">Categories</a>
        <a href="places.php">Places</a>
        <a href="../../user/views/logout.php">Logout</a>
    </nav>
    <main class="main-content">
        <div class="section-title">Users</div>
        <?= $msg ?>
        <table class="user-table">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Role</th>
                <th>Status</th>
                <th>Created</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($users as $user): ?>
            <tr>
                <td><?= $user['id'] ?></td>
                <td><?= htmlspecialchars($user['name']) ?></td>
                <td><?= htmlspecialchars($user['email']) ?></td>
                <td><?= htmlspecialchars($user['role']) ?></td>
                <td><span class="status-badge status-<?= htmlspecialchars(strtolower($user['status'])) ?>"><?= strtoupper($user['status']) ?></span></td>
                <td><?= $user['created_at'] ?></td>
                <td class="actions">
                    <button onclick="showUserViewModal(<?= htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8') ?>)" style="background:#4CAF50;color:#fff;border:none;padding:0.3rem 0.7rem;border-radius:4px;cursor:pointer;">View</button>
                    <button onclick="showUserEditModal(<?= htmlspecialchars(json_encode($user), ENT_QUOTES, 'UTF-8') ?>)" style="background:#FFA726;color:#fff;border:none;padding:0.3rem 0.7rem;border-radius:4px;cursor:pointer;">Edit</button>
                    <form method="post" action="users.php" style="display:inline;" onsubmit="return confirm('Are you sure to delete this user?');">
                        <input type="hidden" name="delete_user" value="1">
                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                        <button type="submit" style="background:#E53935;color:#fff;border:none;padding:0.3rem 0.7rem;border-radius:4px;cursor:pointer;">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <!-- User View Modal -->
        <div class="modal-bg" id="user-view-modal-bg" style="z-index:2000;">
            <div class="modal" style="max-width:400px;">
                <h3 id="user-view-name"></h3>
                <p><strong>Email:</strong> <span id="user-view-email"></span></p>
                <p><strong>Role:</strong> <span id="user-view-role"></span></p>
                <p><strong>Status:</strong> <span id="user-view-status"></span></p>
                <p><strong>Created:</strong> <span id="user-view-created"></span></p>
                <div class="modal-actions">
                    <button class="modal-btn cancel" onclick="closeUserViewModal()">Close</button>
                </div>
            </div>
        </div>
        <!-- User Edit Modal -->
        <div class="modal-bg" id="user-edit-modal-bg" style="z-index:2100;">
            <div class="modal" style="max-width:400px;">
                <h3>Edit User</h3>
                <form method="post" action="users.php">
                    <input type="hidden" name="edit_user" value="1">
                    <input type="hidden" name="user_id" id="edit-user-id">
                    <label>Name *</label>
                    <input type="text" name="name" id="edit-user-name" required>
                    <label>Email *</label>
                    <input type="email" name="email" id="edit-user-email" required>
                    <label>Role *</label>
                    <select name="role" id="edit-user-role" required>
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                    <label>Status *</label>
                    <select name="status" id="edit-user-status" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="blocked">Blocked</option>
                        <option value="pending">Pending</option>
                        <option value="suspended">Suspended</option>
                    </select>
                    <div class="modal-actions">
                        <button type="button" class="modal-btn cancel" onclick="closeUserEditModal()">Cancel</button>
                        <button type="submit" class="modal-btn">Update User</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<script>
function closeAllModals() {
    document.getElementById('user-view-modal-bg').classList.remove('active');
    document.getElementById('user-edit-modal-bg').classList.remove('active');
}
function showUserViewModal(user) {
    closeAllModals();
    let modal = document.getElementById('user-view-modal-bg');
    document.getElementById('user-view-name').innerText = user.name;
    document.getElementById('user-view-email').innerText = user.email;
    document.getElementById('user-view-role').innerText = user.role;
    document.getElementById('user-view-status').innerText = user.status;
    document.getElementById('user-view-created').innerText = user.created_at;
    modal.classList.add('active');
}
function closeUserViewModal() {
    document.getElementById('user-view-modal-bg').classList.remove('active');
}
function showUserEditModal(user) {
    closeAllModals();
    let modal = document.getElementById('user-edit-modal-bg');
    document.getElementById('edit-user-id').value = user.id;
    document.getElementById('edit-user-name').value = user.name;
    document.getElementById('edit-user-email').value = user.email;
    document.getElementById('edit-user-role').value = user.role;
    document.getElementById('edit-user-status').value = user.status;
    modal.classList.add('active');
}
function closeUserEditModal() {
    document.getElementById('user-edit-modal-bg').classList.remove('active');
}
// Close modal on background click
window.addEventListener('click', function(e) {
    if (e.target.classList && e.target.classList.contains('modal-bg')) {
        e.target.classList.remove('active');
    }
});
</script>
</body>
</html> 