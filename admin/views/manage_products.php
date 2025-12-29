<?php
require_once '../../common/session.php';
require_once '../../common/db.php';
require_once '../../common/helpers.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../../user/views/login.php');
    exit;
}

// Fetch categories and places for dropdowns
$categories = $pdo->query('SELECT * FROM categories')->fetchAll();
$places = $pdo->query('SELECT * FROM places')->fetchAll();

// Handle add product form submission
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);
    $place_id = intval($_POST['place_id'] ?? 0);
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $image_url = '';
    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = 'product_' . time() . '_' . rand(1000,9999) . '.' . $ext;
        $target = '../../uploads/' . $filename;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $image_url = $filename;
        }
    }
    if ($name && $category_id && $place_id && $price > 0 && $stock >= 0) {
        $stmt = $pdo->prepare('INSERT INTO products (name, description, price, stock, category_id, place_id, image) VALUES (?, ?, ?, ?, ?, ?, ?)');
        if ($stmt->execute([$name, $desc, $price, $stock, $category_id, $place_id, $image_url])) {
            $msg = '<div class="msg-success">Product added successfully!</div>';
        } else {
            $msg = '<div class="msg-error">Failed to add product.</div>';
        }
    } else {
        $msg = '<div class="msg-error">Please fill all required fields.</div>';
    }
}
// Handle delete product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_product'], $_POST['product_id'])) {
    $pid = intval($_POST['product_id']);
    $img = $pdo->query('SELECT image FROM products WHERE id=' . $pid)->fetchColumn();
    $pdo->prepare('DELETE FROM products WHERE id=?')->execute([$pid]);
    if ($img && file_exists('../../uploads/' . $img)) unlink('../../uploads/' . $img);
    $msg = '<div class="msg-success">Product deleted successfully!</div>';
}
// Handle edit product
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_product'], $_POST['product_id'])) {
    $pid = intval($_POST['product_id']);
    $name = trim($_POST['name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);
    $place_id = intval($_POST['place_id'] ?? 0);
    $price = floatval($_POST['price'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $image_url = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $filename = 'product_' . time() . '_' . rand(1000,9999) . '.' . $ext;
        $target = '../../uploads/' . $filename;
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target)) {
            $image_url = $filename;
            // Remove old image
            $old_img = $pdo->query('SELECT image FROM products WHERE id=' . $pid)->fetchColumn();
            if ($old_img && file_exists('../../uploads/' . $old_img)) unlink('../../uploads/' . $old_img);
        }
    }
    if ($name && $category_id && $place_id && $price > 0 && $stock >= 0) {
        if ($image_url) {
            $stmt = $pdo->prepare('UPDATE products SET name=?, description=?, price=?, stock=?, category_id=?, place_id=?, image=? WHERE id=?');
            $ok = $stmt->execute([$name, $desc, $price, $stock, $category_id, $place_id, $image_url, $pid]);
        } else {
            $stmt = $pdo->prepare('UPDATE products SET name=?, description=?, price=?, stock=?, category_id=?, place_id=? WHERE id=?');
            $ok = $stmt->execute([$name, $desc, $price, $stock, $category_id, $place_id, $pid]);
        }
        $msg = $ok ? '<div class="msg-success">Product updated successfully!</div>' : '<div class="msg-error">Failed to update product.</div>';
    } else {
        $msg = '<div class="msg-error">Please fill all required fields.</div>';
    }
}
// Fetch all products
$products = $pdo->query('SELECT p.*, c.name as category, pl.name as place FROM products p LEFT JOIN categories c ON p.category_id = c.id LEFT JOIN places pl ON p.place_id = pl.id ORDER BY p.id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products | Admin | Organic Food Shop Nepal</title>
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
        .add-btn { background: var(--green); color: var(--cream); border: none; padding: 0.7rem 1.5rem; border-radius: 6px; font-size: 1.1rem; font-weight: bold; cursor: pointer; margin-bottom: 1.5rem; transition: background 0.2s; }
        .add-btn:hover { background: #388E3C; }
        .msg-success { background: #e8f5e9; color: #388E3C; border: 1px solid #4CAF50; padding: 0.7rem 1rem; border-radius: 6px; margin-bottom: 1rem; text-align: center; }
        .msg-error { background: #ffebee; color: #E53935; border: 1px solid #E53935; padding: 0.7rem 1rem; border-radius: 6px; margin-bottom: 1rem; text-align: center; }
        .product-table { width: 100%; border-collapse: collapse; margin-top: 2rem; background: #fff; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px #0001; }
        .product-table th, .product-table td { padding: 0.8rem; text-align: left; }
        .product-table th { background: var(--green); color: var(--cream); }
        .product-table tr:nth-child(even) { background: #FFF8E1; }
        .product-table img { width: 60px; height: 45px; object-fit: cover; border-radius: 6px; }
        .table-wrapper { overflow-x: auto; margin-top: 2rem; }
        /* Modal styles */
        .modal-bg { display: none; position: fixed; top: 0; left: 0; width: 100vw; height: 100vh; background: #0008; z-index: 1000; align-items: center; justify-content: center; padding: 1rem; overflow-y: auto; }
        .modal-bg.active { display: flex; }
        .modal { background: #fff; border-radius: 12px; box-shadow: 0 2px 16px #0003; padding: 1.5rem; min-width: 320px; max-width: 95vw; max-height: 90vh; display: flex; flex-direction: column; margin: auto; }
        .modal h3 { color: var(--green); font-family: 'Merriweather', serif; margin-top: 0; margin-bottom: 1rem; }
        .modal form { display: flex; flex-direction: column; gap: 1rem; overflow-y: auto; flex: 1; padding-right: 0.5rem; }
        .modal form::-webkit-scrollbar { width: 6px; }
        .modal form::-webkit-scrollbar-track { background: #f1f1f1; border-radius: 10px; }
        .modal form::-webkit-scrollbar-thumb { background: #888; border-radius: 10px; }
        .modal form::-webkit-scrollbar-thumb:hover { background: #555; }
        .modal label { color: #795548; font-weight: 500; display: block; margin-bottom: 0.3rem; }
        .modal input, .modal select, .modal textarea { padding: 0.6rem; border-radius: 6px; border: 1px solid #ccc; font-size: 1rem; width: 100%; box-sizing: border-box; }
        .modal textarea { min-height: 80px; resize: vertical; }
        .modal .modal-actions { display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #e0e0e0; flex-shrink: 0; }
        .modal .modal-btn { background: var(--green); color: var(--cream); border: none; padding: 0.6rem 1.5rem; border-radius: 6px; font-size: 1rem; font-weight: bold; cursor: pointer; white-space: nowrap; }
        .modal .modal-btn.cancel { background: #E53935; }
        .modal .modal-btn:hover { opacity: 0.9; }
        .modal-img-preview { max-width: 100px; max-height: 60px; border-radius: 6px; margin-top: 0.5rem; object-fit: cover; }
        @media (max-width: 900px) { 
            .admin-layout { flex-direction: column; } 
            .sidebar { width: 100%; min-height: unset; flex-direction: row; overflow-x: auto; padding: 1rem 0.2rem; } 
            .sidebar h2 { display: none; } 
            .sidebar a { margin: 0 0.5rem; font-size: 1rem; padding: 0.6rem 0.7rem; } 
            .main-content { padding: 1rem; }
            .section-title { font-size: 1.5rem; }
            .product-table { font-size: 0.9rem; }
            .product-table th, .product-table td { padding: 0.5rem 0.3rem; }
            .product-table img { width: 40px; height: 30px; }
            .table-wrapper { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            .modal { max-width: 98vw; max-height: 95vh; padding: 1rem; }
            .modal form { gap: 0.8rem; }
            .modal .modal-actions { flex-direction: column; }
            .modal .modal-btn { width: 100%; }
        }
        @media (max-width: 600px) {
            .product-table { display: block; }
            .product-table thead { display: none; }
            .product-table tbody, .product-table tr, .product-table td { display: block; width: 100%; }
            .product-table tr { margin-bottom: 1rem; border: 1px solid #ddd; border-radius: 8px; padding: 0.5rem; background: #fff; }
            .product-table td { text-align: right; padding: 0.5rem; border-bottom: 1px solid #eee; }
            .product-table td:before { content: attr(data-label); float: left; font-weight: bold; color: var(--green); }
            .product-table td:last-child { border-bottom: none; }
            .product-table img { width: 60px; height: 45px; }
        }
    </style>
</head>
<body>
<div class="admin-layout">
    <nav class="sidebar">
        <h2>Admin Panel</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="manage_products.php" class="active">Manage Products</a>
        <a href="orders.php">Orders</a>
        <a href="payments.php">Payments</a>
        <a href="users.php">Users</a>
        <a href="categories.php">Categories</a>
        <a href="places.php">Places</a>
        <a href="../../user/views/logout.php">Logout</a>
    </nav>
    <main class="main-content">
        <div class="section-title">Manage Products</div>
        <?= $msg ?>
        <button class="add-btn" onclick="document.getElementById('modal-bg').classList.add('active'); toggleBodyScroll(true);">+ Add New Product</button>
        <!-- Modal for Add Product -->
        <div class="modal-bg" id="modal-bg">
            <div class="modal">
                <h3>Add New Product</h3>
                <form method="post" action="manage_products.php" enctype="multipart/form-data">
                    <input type="hidden" name="add_product" value="1">
                    <label>Name *</label>
                    <input type="text" name="name" required>
                    <label>Description</label>
                    <textarea name="description"></textarea>
                    <label>Category *</label>
                    <select name="category_id" required>
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label>Place *</label>
                    <select name="place_id" required>
                        <option value="">Select Place</option>
                        <?php foreach ($places as $pl): ?>
                        <option value="<?= $pl['id'] ?>"><?= htmlspecialchars($pl['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label>Price (NPR) *</label>
                    <input type="number" name="price" min="0" step="0.01" required>
                    <label>Stock *</label>
                    <input type="number" name="stock" min="0" required>
                    <label>Image</label>
                    <input type="file" name="image" accept="image/*">
                    <div class="modal-actions">
                        <button type="button" class="modal-btn cancel" onclick="document.getElementById('modal-bg').classList.remove('active'); toggleBodyScroll(false);">Cancel</button>
                        <button type="submit" class="modal-btn" onclick="toggleBodyScroll(false);">Add Product</button>
                    </div>
                </form>
            </div>
        </div>
        <!-- Products Table -->
        <div class="table-wrapper">
            <table class="product-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Name</th>
                        <th>Category</th>
                        <th>Place</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $prod): ?>
                    <tr>
                        <td data-label="ID"><?= $prod['id'] ?></td>
                        <td data-label="Image">
                            <img src="<?= $prod['image'] ? '../../uploads/' . htmlspecialchars($prod['image']) : '../../assets/images/placeholder.png' ?>" alt="img" style="cursor:pointer" onclick="showImageModal('<?= $prod['image'] ? '../../uploads/' . htmlspecialchars($prod['image']) : '../../assets/images/placeholder.png' ?>')">
                        </td>
                        <td data-label="Name"><?= htmlspecialchars($prod['name']) ?></td>
                        <td data-label="Category"><?= htmlspecialchars($prod['category']) ?></td>
                        <td data-label="Place"><?= htmlspecialchars($prod['place']) ?></td>
                        <td data-label="Price">रु <?= number_format($prod['price'],2) ?></td>
                        <td data-label="Stock"><?= $prod['stock'] ?></td>
                        <td data-label="Created"><?= $prod['created_at'] ?></td>
                        <td data-label="Actions">
                            <button onclick="showViewModal(<?= htmlspecialchars(json_encode($prod), ENT_QUOTES, 'UTF-8') ?>)" style="background:#4CAF50;color:#fff;border:none;padding:0.3rem 0.7rem;border-radius:4px;cursor:pointer;margin-right:3px;margin-bottom:3px;">View</button>
                            <button onclick="showEditModal(<?= htmlspecialchars(json_encode($prod), ENT_QUOTES, 'UTF-8') ?>)" style="background:#FFA726;color:#fff;border:none;padding:0.3rem 0.7rem;border-radius:4px;cursor:pointer;margin-right:3px;margin-bottom:3px;">Edit</button>
                            <form method="post" action="manage_products.php" style="display:inline;" onsubmit="return confirm('Are you sure to delete this product?');">
                                <input type="hidden" name="delete_product" value="1">
                                <input type="hidden" name="product_id" value="<?= $prod['id'] ?>">
                                <button type="submit" style="background:#E53935;color:#fff;border:none;padding:0.3rem 0.7rem;border-radius:4px;cursor:pointer;">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>
<script>
// Modal close on background click
document.querySelectorAll('.modal-bg').forEach(function(modalBg) {
    modalBg.addEventListener('click', function(e) {
        if (e.target === modalBg) {
            modalBg.classList.remove('active');
            toggleBodyScroll(false);
        }
    });
});

// Prevent body scroll when modal is open
function toggleBodyScroll(disable) {
    if (disable) {
        document.body.style.overflow = 'hidden';
    } else {
        document.body.style.overflow = '';
    }
}

// Image popup modal
function showImageModal(imgUrl) {
    let modal = document.getElementById('img-modal-bg');
    let img = document.getElementById('img-modal-img');
    img.src = imgUrl;
    modal.classList.add('active');
    toggleBodyScroll(true);
}
function closeImageModal() {
    document.getElementById('img-modal-bg').classList.remove('active');
    toggleBodyScroll(false);
}
// View product modal
function showViewModal(prod) {
    let modal = document.getElementById('view-modal-bg');
    document.getElementById('view-name').innerText = prod.name;
    document.getElementById('view-desc').innerText = prod.description;
    document.getElementById('view-category').innerText = prod.category;
    document.getElementById('view-place').innerText = prod.place;
    document.getElementById('view-price').innerText = 'रु ' + Number(prod.price).toFixed(2);
    document.getElementById('view-stock').innerText = prod.stock;
    document.getElementById('view-img').src = prod.image ? '../../uploads/' + prod.image : '../../assets/images/placeholder.png';
    modal.classList.add('active');
    toggleBodyScroll(true);
}
function closeViewModal() {
    document.getElementById('view-modal-bg').classList.remove('active');
    toggleBodyScroll(false);
}
// Edit product modal
function showEditModal(prod) {
    let modal = document.getElementById('edit-modal-bg');
    document.getElementById('edit-id').value = prod.id;
    document.getElementById('edit-name').value = prod.name;
    document.getElementById('edit-desc').value = prod.description;
    document.getElementById('edit-category').value = prod.category_id;
    document.getElementById('edit-place').value = prod.place_id;
    document.getElementById('edit-price').value = prod.price;
    document.getElementById('edit-stock').value = prod.stock;
    document.getElementById('edit-img-preview').src = prod.image ? '../../uploads/' + prod.image : '../../assets/images/placeholder.png';
    modal.classList.add('active');
    toggleBodyScroll(true);
}
function closeEditModal() {
    document.getElementById('edit-modal-bg').classList.remove('active');
    toggleBodyScroll(false);
}
</script>
<!-- Image Modal -->
<div class="modal-bg" id="img-modal-bg" style="z-index:2000;">
    <div class="modal" style="max-width:500px;text-align:center;">
        <img id="img-modal-img" src="" alt="Product Image" style="max-width:100%;max-height:60vh;border-radius:10px;">
        <div style="margin-top:1rem;">
            <button class="modal-btn cancel" onclick="closeImageModal()">Close</button>
        </div>
    </div>
</div>
<!-- View Product Modal -->
<div class="modal-bg" id="view-modal-bg" style="z-index:2100;">
    <div class="modal" style="max-width:500px;">
        <h3 id="view-name"></h3>
        <img id="view-img" src="" alt="Product Image" style="max-width:100%;max-height:40vh;border-radius:10px;">
        <p><strong>Description:</strong> <span id="view-desc"></span></p>
        <p><strong>Category:</strong> <span id="view-category"></span></p>
        <p><strong>Place:</strong> <span id="view-place"></span></p>
        <p><strong>Price:</strong> <span id="view-price"></span></p>
        <p><strong>Stock:</strong> <span id="view-stock"></span></p>
        <div class="modal-actions">
            <button class="modal-btn cancel" onclick="closeViewModal()">Close</button>
        </div>
    </div>
</div>
<!-- Edit Product Modal -->
<div class="modal-bg" id="edit-modal-bg" style="z-index:2200;">
    <div class="modal" style="max-width:500px;">
        <h3>Edit Product</h3>
        <form method="post" action="manage_products.php" enctype="multipart/form-data">
            <input type="hidden" name="edit_product" value="1">
            <input type="hidden" name="product_id" id="edit-id">
            <label>Name *</label>
            <input type="text" name="name" id="edit-name" required>
            <label>Description</label>
            <textarea name="description" id="edit-desc"></textarea>
            <label>Category *</label>
            <select name="category_id" id="edit-category" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label>Place *</label>
            <select name="place_id" id="edit-place" required>
                <option value="">Select Place</option>
                <?php foreach ($places as $pl): ?>
                <option value="<?= $pl['id'] ?>"><?= htmlspecialchars($pl['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <label>Price (NPR) *</label>
            <input type="number" name="price" id="edit-price" min="0" step="0.01" required>
            <label>Stock *</label>
            <input type="number" name="stock" id="edit-stock" min="0" required>
            <label>Image (leave blank to keep current)</label>
            <input type="file" name="image" accept="image/*">
            <img id="edit-img-preview" src="" alt="Product Image" class="modal-img-preview">
            <div class="modal-actions">
                <button type="button" class="modal-btn cancel" onclick="closeEditModal()">Cancel</button>
                <button type="submit" class="modal-btn" onclick="toggleBodyScroll(false);">Update Product</button>
            </div>
        </form>
    </div>
</div>
</body>
</html> 