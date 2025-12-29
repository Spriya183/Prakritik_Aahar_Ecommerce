<?php
require_once '../../common/session.php';
require_once '../../common/db.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../../user/views/login.php');
    exit;
}
$msg = '';
// Handle delete place
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_place'], $_POST['place_id'])) {
    $pid = intval($_POST['place_id']);
    $pdo->prepare('UPDATE places SET status="deleted" WHERE id=?')->execute([$pid]);
    $msg = '<div class="msg-success">Place deleted successfully!</div>';
}
// Handle edit place
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_place'], $_POST['place_id'])) {
    $pid = intval($_POST['place_id']);
    $name = trim($_POST['name'] ?? '');
    if ($name) {
        $stmt = $pdo->prepare('UPDATE places SET name=? WHERE id=?');
        $ok = $stmt->execute([$name, $pid]);
        $msg = $ok ? '<div class="msg-success">Place updated successfully!</div>' : '<div class="msg-error">Failed to update place.</div>';
    } else {
        $msg = '<div class="msg-error">Please enter a place name.</div>';
    }
}
// Handle add place
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_place'])) {
    $name = trim($_POST['name'] ?? '');
    if ($name) {
        $stmt = $pdo->prepare('INSERT INTO places (name, status) VALUES (?, "active")');
        $ok = $stmt->execute([$name]);
        $msg = $ok ? '<div class="msg-success">Place added successfully!</div>' : '<div class="msg-error">Failed to add place.</div>';
    } else {
        $msg = '<div class="msg-error">Please enter a place name.</div>';
    }
}
$places = $pdo->query('SELECT * FROM places WHERE status="active" ORDER BY id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Places | Admin | Organic Food Shop Nepal</title>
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
        .place-table { width: 100%; border-collapse: collapse; margin-top: 2rem; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px #0001; }
        .place-table th, .place-table td { padding: 0.8rem; text-align: left; }
        .place-table th { background: var(--green); color: var(--cream); }
        .place-table tr:nth-child(even) { background: #FFF8E1; }
        .place-table tr:hover { background: #f1f8e9; }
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
        <a href="categories.php">Categories</a>
        <a href="places.php" class="active">Places</a>
        <a href="../../user/views/logout.php">Logout</a>
    </nav>
    <main class="main-content">
        <div class="section-title">Places</div>
        <button class="modal-btn add-btn" onclick="document.getElementById('place-add-modal-bg').classList.add('active')">+ Add New Place</button>
        <?= $msg ?>
        <table class="place-table">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($places as $place): ?>
            <tr>
                <td><?= $place['id'] ?></td>
                <td><?= htmlspecialchars($place['name']) ?></td>
                <td><span class="status-badge status-<?= htmlspecialchars(strtolower($place['status'] ?? 'active')) ?>"><?= strtoupper($place['status'] ?? 'active') ?></span></td>
                <td class="actions">
                    <button onclick="showPlaceViewModal(<?= htmlspecialchars(json_encode($place), ENT_QUOTES, 'UTF-8') ?>)" style="background:#4CAF50;color:#fff;border:none;padding:0.3rem 0.7rem;border-radius:4px;cursor:pointer;">View</button>
                    <button onclick="showPlaceEditModal(<?= htmlspecialchars(json_encode($place), ENT_QUOTES, 'UTF-8') ?>)" style="background:#FFA726;color:#fff;border:none;padding:0.3rem 0.7rem;border-radius:4px;cursor:pointer;">Edit</button>
                    <form method="post" action="places.php" style="display:inline;" onsubmit="return confirm('Are you sure to delete this place?');">
                        <input type="hidden" name="delete_place" value="1">
                        <input type="hidden" name="place_id" value="<?= $place['id'] ?>">
                        <button type="submit" style="background:#E53935;color:#fff;border:none;padding:0.3rem 0.7rem;border-radius:4px;cursor:pointer;">Delete</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
        <!-- View Modal -->
        <div class="modal-bg" id="place-view-modal-bg" style="z-index:2000;">
            <div class="modal" style="max-width:400px;">
                <h3 id="place-view-name"></h3>
                <p><strong>ID:</strong> <span id="place-view-id"></span></p>
                <div class="modal-actions">
                    <button class="modal-btn cancel" onclick="closePlaceViewModal()">Close</button>
                </div>
            </div>
        </div>
        <!-- Edit Modal -->
        <div class="modal-bg" id="place-edit-modal-bg" style="z-index:2100;">
            <div class="modal" style="max-width:400px;">
                <h3>Edit Place</h3>
                <form method="post" action="places.php">
                    <input type="hidden" name="edit_place" value="1">
                    <input type="hidden" name="place_id" id="edit-place-id">
                    <label>Name *</label>
                    <input type="text" name="name" id="edit-place-name" required>
                    <div class="modal-actions">
                        <button type="button" class="modal-btn cancel" onclick="closePlaceEditModal()">Cancel</button>
                        <button type="submit" class="modal-btn">Update Place</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Add Modal -->
        <div class="modal-bg" id="place-add-modal-bg" style="z-index:2100;">
            <div class="modal" style="max-width:400px;">
                <h3>Add New Place</h3>
                <form method="post" action="places.php">
                    <input type="hidden" name="add_place" value="1">
                    <label>Name *</label>
                    <input type="text" name="name" required>
                    <div class="modal-actions">
                        <button type="button" class="modal-btn cancel" onclick="document.getElementById('place-add-modal-bg').classList.remove('active')">Cancel</button>
                        <button type="submit" class="modal-btn">Add Place</button>
                    </div>
                </form>
            </div>
        </div>
    </main>
</div>
<script>
function closeAllModals() {
    document.getElementById('place-view-modal-bg').classList.remove('active');
    document.getElementById('place-edit-modal-bg').classList.remove('active');
    document.getElementById('place-add-modal-bg').classList.remove('active');
}
function showPlaceViewModal(place) {
    closeAllModals();
    let modal = document.getElementById('place-view-modal-bg');
    document.getElementById('place-view-name').innerText = place.name;
    document.getElementById('place-view-id').innerText = place.id;
    modal.classList.add('active');
}
function closePlaceViewModal() {
    document.getElementById('place-view-modal-bg').classList.remove('active');
}
function showPlaceEditModal(place) {
    closeAllModals();
    let modal = document.getElementById('place-edit-modal-bg');
    document.getElementById('edit-place-id').value = place.id;
    document.getElementById('edit-place-name').value = place.name;
    modal.classList.add('active');
}
function closePlaceEditModal() {
    document.getElementById('place-edit-modal-bg').classList.remove('active');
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