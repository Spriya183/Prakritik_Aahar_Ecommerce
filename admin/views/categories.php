<?php
require_once '../../common/session.php';
require_once '../../common/db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../../user/views/login.php');
    exit;
}
$msg = '';
// Handle delete category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_category'], $_POST['category_id'])) {
    $cid = intval($_POST['category_id']);
    $pdo->prepare('UPDATE categories SET status="deleted" WHERE id=?')->execute([$cid]);
    $msg = '<div class="msg-success">Category deleted successfully!</div>';
}
// Handle edit category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_category'], $_POST['category_id'])) {
    $cid = intval($_POST['category_id']);
    $name = trim($_POST['name'] ?? '');
    if ($name) {
        $stmt = $pdo->prepare('UPDATE categories SET name=? WHERE id=?');
        $ok = $stmt->execute([$name, $cid]);
        $msg = $ok ? '<div class="msg-success">Category updated successfully!</div>' : '<div class="msg-error">Failed to update category.</div>';
    } else {
        $msg = '<div class="msg-error">Please enter a category name.</div>';
    }
}
// Handle add category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_category'])) {
    $name = trim($_POST['name'] ?? '');
    if ($name) {
        $stmt = $pdo->prepare('INSERT INTO categories (name, status) VALUES (?, "active")');
        $ok = $stmt->execute([$name]);
        $msg = $ok ? '<div class="msg-success">Category added successfully!</div>' : '<div class="msg-error">Failed to add category.</div>';
    } else {
        $msg = '<div class="msg-error">Please enter a category name.</div>';
    }
}
$categories = $pdo->query('SELECT * FROM categories WHERE status="active" ORDER BY id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories | Admin | Organic Food Shop Nepal</title>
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
        .cat-table { width: 100%; border-collapse: collapse; margin-top: 2rem; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px #0001; }
        .cat-table th, .cat-table td { padding: 0.8rem; text-align: left; }
        .cat-table th { background: var(--green); color: var(--cream); }
        .cat-table tr:nth-child(even) { background: #FFF8E1; }
        .cat-table tr:hover { background: #f1f8e9; }
        .actions button, .actions form { display:inline; }
        .actions button { margin-right: 3px; }
        .modal-bg { display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:#0008; z-index:1000; align-items:center; justify-content:center; }
        .modal-bg.active { display:flex; }
        .modal { background:#fff; border-radius:12px; box-shadow:0 2px 16px #0003; padding:2rem 2.5rem; min-width:320px; max-width:95vw; }
        .modal h3 { color:var(--green); font-family:'Merriweather',serif; margin-top:0; }
        .modal label { color:#795548; font-weight:500; }
        .modal input { padding:0.6rem; border-radius:6px; border:1px solid #ccc; font-size:1rem; margin-bottom:0.7rem; }
        .modal .modal-actions { display:flex; gap:1rem; justify-content:flex-end; margin-top:1rem; }
        .modal .modal-btn { background:var(--green); color:var(--cream); border:none; padding:0.6rem 1.5rem; border-radius:6px; font-size:1rem; font-weight:bold; cursor:pointer; }
        .modal .modal-btn.cancel { background:#E53935; }
        .modal .modal-btn:hover { opacity:0.9; }
        @media (max-width: 900px) { .admin-layout { flex-direction: column; } .sidebar { width: 100%; min-height: unset; flex-direction: row; overflow-x: auto; padding: 1rem 0.2rem; } .sidebar h2 { display: none; } .sidebar a { margin: 0 0.5rem; font-size: 1rem; padding: 0.6rem 0.7rem; } }
        .status-badge { display:inline-block; padding:0.3em 0.9em; border-radius:12px; font-size:0.98em; font-weight:600; letter-spacing:0.5px; }
        .status-active { background:#e8f5e9; color:#388E3C; border:1px solid #4CAF50; }
        .status-deleted { background:#ffebee; color:#E53935; border:1px solid #E53935; }
        .modal-btn.add-btn {
            background: var(--green);
            color: var(--cream);
            border: none;
            padding: 0.7rem 1.5rem;
            border-radius: 6px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            margin-bottom: 1.5rem;
            transition: background 0.2s;
        }
        .modal-btn.add-btn:hover {
            background: #388E3C;
        }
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
        <a href="users.php">Users</a>
        <a href="categories.php" class="active">Categories</a>
        <a href="places.php">Places</a>
        <a href="../../user/views/logout.php">Logout</a>
    </nav>
    <main class="main-content">
        <div class="section-title">Categories</div>
        <button class="modal-btn add-btn" onclick="document.getElementById('cat-add-modal-bg').classList.add('active')">+ Add New Category</button>
        <?= $msg ?>
        <table class="cat-table">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($categories as $cat): ?>
            <tr>
                <td><?= $cat['id'] ?></td>
                <td><?= htmlspecialchars($cat['name']) ?></td>
                <td><span class="status-badge status-<?= htmlspecialchars(strtolower($cat['status'] ?? 'active')) ?>"><?= strtoupper($cat['status'] ?? 'active') ?></span></td>
                <td class="actions">
                    <button onclick="showCatViewModal(<?= htmlspecialchars(json_encode($cat), ENT_QUOTES, 'UTF-8') ?>)" style="background:#4CAF50;color:#fff;border:none;padding:0.3rem 0.7rem;border-radius:4px;cursor:pointer;">View</button>
                    <button onclick="showCatEditModal(<?= htmlspecialchars(json_encode($cat), ENT_QUOTES, 'UTF-8') ?>)" style="background:#FFA726;color:#fff;border:none;padding:0.3rem 0.7rem;border-radius:4px;cursor:pointer;">Edit</button>
                    <form method="post" action="categories.php" style="display:inline;" onsubmit="return confirm('Are you sure to delete this category?');">
                        <input type="hidden" name="delete_category" value="1">
                        <input type="hidden" name="category_id" value="<?= $cat['id'] ?>">
                        <button type="submit" style="background:#E53935;color:#fff;border:none;padding:0.3rem 0.7rem;border-radius:4px;cursor:pointer;">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <!-- View Modal -->
        <div class="modal-bg" id="cat-view-modal-bg" style="z-index:2000;">
            <div class="modal" style="max-width:400px;">
                <h3 id="cat-view-name"></h3>
                <p><strong>ID:</strong> <span id="cat-view-id"></span></p>
                <div class="modal-actions">
                    <button class="modal-btn cancel" onclick="closeCatViewModal()">Close</button>
                </div>
            </div>
        </div>
        <!-- Edit Modal -->
        <div class="modal-bg" id="cat-edit-modal-bg" style="z-index:2100;">
            <div class="modal" style="max-width:400px;">
                <h3>Edit Category</h3>
                <form method="post" action="categories.php">
                    <input type="hidden" name="edit_category" value="1">
                    <input type="hidden" name="category_id" id="edit-cat-id">
                    <label>Name *</label>
                    <input type="text" name="name" id="edit-cat-name" required>
                    <div class="modal-actions">
                        <button type="button" class="modal-btn cancel" onclick="closeCatEditModal()">Cancel</button>
                        <button type="submit" class="modal-btn">Update Category</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Add Modal -->
        <div class="modal-bg" id="cat-add-modal-bg" style="z-index:2100;">
            <div class="modal" style="max-width:400px;">
                <h3>Add New Category</h3>
                <form method="post" action="categories.php">
                    <input type="hidden" name="add_category" value="1">
                    <label>Name *</label>
                    <input type="text" name="name" required>
                    <div class="modal-actions">
                        <button type="button" class="modal-btn cancel" onclick="document.getElementById('cat-add-modal-bg').classList.remove('active')">Cancel</button>
                        <button type="submit" class="modal-btn">Add Category</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<script>
function closeAllModals() {
    document.getElementById('cat-view-modal-bg').classList.remove('active');
    document.getElementById('cat-edit-modal-bg').classList.remove('active');
    document.getElementById('cat-add-modal-bg').classList.remove('active');
}
function showCatViewModal(cat) {
    closeAllModals();
    let modal = document.getElementById('cat-view-modal-bg');
    document.getElementById('cat-view-name').innerText = cat.name;
    document.getElementById('cat-view-id').innerText = cat.id;
    modal.classList.add('active');
}
function closeCatViewModal() {
    document.getElementById('cat-view-modal-bg').classList.remove('active');
}
function showCatEditModal(cat) {
    closeAllModals();
    let modal = document.getElementById('cat-edit-modal-bg');
    document.getElementById('edit-cat-id').value = cat.id;
    document.getElementById('edit-cat-name').value = cat.name;
    modal.classList.add('active');
}
function closeCatEditModal() {
    document.getElementById('cat-edit-modal-bg').classList.remove('active');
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