<?php
require_once '../../common/db.php';
require_once '../../common/helpers.php';
session_start();
$active_menu = 'cart';

// 1. User authentication
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['user']['id'];
$msg = '';
$show_address_form = false;
$selected_ids = [];

// 2. Handle cart actions (quantity update, delete selected)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['decrement_qty'], $_POST['item_id'])) {
    $item_id = intval($_POST['item_id']);
    // Get current quantity
    $stmt = $pdo->prepare('SELECT quantity FROM cart_item WHERE id=?');
    $stmt->execute([$item_id]);
    $row = $stmt->fetch();
    if ($row) {
        $current_qty = (int)$row['quantity'];
        if ($current_qty > 1) {
            $ok = $pdo->prepare('UPDATE cart_item SET quantity=? WHERE id=?')->execute([$current_qty - 1, $item_id]);
            $msg = $ok ? 'Quantity updated.' : 'Failed to update quantity.';
        } else {
            $msg = 'Quantity cannot be less than 1.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_qty'], $_POST['item_id'])) {
    $item_id = intval($_POST['item_id']);
    $qty = intval($_POST['quantity']);
    if ($qty > 0) {
        // Validate against stock
        $stmt = $pdo->prepare('SELECT ci.product_id, p.stock FROM cart_item ci LEFT JOIN products p ON ci.product_id = p.id WHERE ci.id=?');
        $stmt->execute([$item_id]);
        $row = $stmt->fetch();
        if ($row && $qty > (int)$row['stock']) {
            $msg = 'Cannot set quantity more than available stock (' . (int)$row['stock'] . ').';
        } else {
            $ok = $pdo->prepare('UPDATE cart_item SET quantity=? WHERE id=?')->execute([$qty, $item_id]);
            $msg = $ok ? 'Quantity updated.' : 'Failed to update quantity.';
        }
    } else {
        $ok = $pdo->prepare('DELETE FROM cart_item WHERE id=?')->execute([$item_id]);
        $msg = $ok ? 'Item removed from cart.' : 'Failed to remove item.';
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['increment_qty'], $_POST['item_id'])) {
    $item_id = intval($_POST['item_id']);
    // Get current quantity and stock
    $stmt = $pdo->prepare('SELECT ci.quantity, ci.product_id, p.stock FROM cart_item ci LEFT JOIN products p ON ci.product_id = p.id WHERE ci.id=?');
    $stmt->execute([$item_id]);
    $row = $stmt->fetch();
    if ($row) {
        $current_qty = (int)$row['quantity'];
        $stock = (int)$row['stock'];
        if ($current_qty + 1 > $stock) {
            $msg = 'Cannot add more than available stock (' . $stock . ').';
        } else {
            $ok = $pdo->prepare('UPDATE cart_item SET quantity=? WHERE id=?')->execute([$current_qty + 1, $item_id]);
            $msg = $ok ? 'Quantity updated.' : 'Failed to update quantity.';
        }
    }
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_selected'], $_POST['selected_items'])) {
    $ids = array_map('intval', $_POST['selected_items']);
    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $ok = $pdo->prepare("DELETE FROM cart_item WHERE id IN ($in)")->execute($ids);
        $msg = $ok ? 'Selected items deleted.' : 'Failed to delete selected items.';
    }
}

// 3. Handle 'Proceed' to show address selection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proceed_selected'], $_POST['selected_items'])) {
    $selected_ids = array_map('intval', $_POST['selected_items']);
    if (count($selected_ids) > 0) {
        $show_address_form = true;
    } else {
        $msg = 'Please select at least one product to proceed.';
    }
}

// Handle add new address
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_address'])) {
    $country = trim($_POST['country'] ?? '');
    $district = trim($_POST['district'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $zip = trim($_POST['zip'] ?? '');
    $address_line = trim($_POST['address_line'] ?? '');
    
    if ($country && $district && $city && $address_line) {
        $stmt = $pdo->prepare('INSERT INTO address (user_id, country, district, city, zip, address_line, status) VALUES (?, ?, ?, ?, ?, ?, "active")');
        if ($stmt->execute([$user_id, $country, $district, $city, $zip, $address_line])) {
            $msg = 'Address added successfully!';
            // If we were showing address form, keep it showing and preserve selected_ids
            if (isset($_POST['selected_items']) && !empty($_POST['selected_items'])) {
                $selected_ids = array_map('intval', $_POST['selected_items']);
                $show_address_form = true;
            }
        } else {
            $msg = 'Failed to add address. Please try again.';
            // Preserve state on error
            if (isset($_POST['selected_items']) && !empty($_POST['selected_items'])) {
                $selected_ids = array_map('intval', $_POST['selected_items']);
                $show_address_form = true;
            }
        }
    } else {
        $msg = 'Please fill all required fields (Country, District, City, Address Line).';
        // Preserve state on validation error
        if (isset($_POST['selected_items']) && !empty($_POST['selected_items'])) {
            $selected_ids = array_map('intval', $_POST['selected_items']);
            $show_address_form = true;
        }
    }
}

// 4. Handle order placement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_address'], $_POST['address_id'], $_POST['selected_items'])) {
    $address_id = intval($_POST['address_id']);
    $selected_ids = array_map('intval', $_POST['selected_items']);
    if (!$address_id) {
        $msg = 'Please select a delivery address.';
        $show_address_form = true;
    } elseif (empty($selected_ids)) {
        $msg = 'No cart items selected for order.';
        $show_address_form = true;
    } else {
        // Fetch selected cart items and their prices
        $in = implode(',', array_fill(0, count($selected_ids), '?'));
        $stmt = $pdo->prepare("SELECT ci.id as cart_item_id, ci.product_id, ci.quantity, p.price as product_price FROM cart_item ci LEFT JOIN products p ON ci.product_id = p.id WHERE ci.id IN ($in)");
        $stmt->execute($selected_ids);
        $items = $stmt->fetchAll();
        if (!$items || count($items) !== count($selected_ids)) {
            $msg = 'Some selected cart items were not found. Please try again.';
            $show_address_form = true;
        } else {
            $total = 0;
            foreach ($items as $item) {
                $total += $item['quantity'] * $item['product_price'];
            }
            try {
                $pdo->beginTransaction();
                // Generate a unique UUID for the order
                $order_uuid = bin2hex(random_bytes(16));
                // Insert order with UUID
                $ok = $pdo->prepare("INSERT INTO orders (order_id, user_id, address_id, total_amount, status, payment_status, payment_method, created_at) VALUES (?, ?, ?, ?, 'Pending', 'Pending', NULL, NOW())")
                    ->execute([$order_uuid, $user_id, $address_id, $total]);
                if (!$ok) throw new Exception('Order insert failed');
                $order_pk = $pdo->lastInsertId(); // Primary key (id)
                $ins = $pdo->prepare("INSERT INTO order_list (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                foreach ($items as $item) {
                    if (!$ins->execute([$order_uuid, $item['product_id'], $item['quantity'], $item['product_price']])) {
                        throw new Exception('Order item insert failed');
                    }
                }
                $del = $pdo->prepare("DELETE FROM cart_item WHERE id IN ($in)");
                if (!$del->execute($selected_ids)) throw new Exception('Cart item delete failed');
                $pdo->commit();
                $msg = 'Order placed successfully!';
                $show_address_form = false;
                $selected_ids = [];
                header('Location: payment.php?order_id=' . urlencode($order_uuid));
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $msg = 'Failed to place order: ' . htmlspecialchars($e->getMessage());
                $show_address_form = true;
            }
        }
    }
}

// 5. Fetch cart items
$stmt = $pdo->prepare('SELECT ci.*, p.name, p.image, p.price as product_price FROM cart_item ci LEFT JOIN products p ON ci.product_id = p.id WHERE ci.cart_id = (SELECT id FROM cart WHERE user_id=? AND status="active" LIMIT 1)');
$stmt->execute([$user_id]);
$cart_items = $stmt->fetchAll();

// 6. Fetch user addresses (refresh after any address operations)
$addresses = $pdo->prepare('SELECT * FROM address WHERE user_id=? AND status="active" ORDER BY id DESC');
$addresses->execute([$user_id]);
$addresses = $addresses->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        body { background: #FFF8E1; margin: 0; font-family: 'Lato', 'Merriweather', Arial, sans-serif; color: #333; }
        .cart-container { max-width: 900px; margin: 2.5rem auto; background: #fff; border-radius: 12px; box-shadow: 0 2px 8px #0001; padding: 2rem 1.5rem; }
        .cart-title { color: #4CAF50; font-family: 'Merriweather', serif; font-size: 2rem; margin-bottom: 1.5rem; text-align:center; letter-spacing: 0.5px; }
        .cart-table { width: 100%; border-collapse: collapse; margin-bottom: 2rem; background: #fff; }
        .cart-table th, .cart-table td { padding: 0.9rem 0.7rem; text-align: left; border-bottom: 1px solid #e0e0e0; }
        .cart-table th { background: #F5F5F5; color: #4CAF50; font-size: 1.05em; border-top: 2px solid #4CAF50; border-bottom: 2px solid #4CAF50; }
        .cart-table tr:last-child td { border-bottom: none; }
        .cart-table tr:nth-child(even) { background: #FAFAFA; }
        .cart-table img { width: 54px; height: 40px; object-fit: cover; border-radius: 6px; border: 1px solid #e0e0e0; }
        .cart-total { text-align: right; font-size: 1.1rem; color: #388E3C; font-weight: bold; margin-top: 1.2rem; letter-spacing: 0.2px; }
        .empty-cart { text-align: center; color: #795548; font-size: 1.1rem; margin: 2rem 0; }
        .qty-form { display: flex; align-items: center; gap: 0.4rem; background: none; border-radius: 6px; padding: 0; box-shadow: none; }
        .qty-btn { background: #4CAF50; color: #FFF8E1; border: none; border-radius: 5px; width: 28px; height: 28px; font-size: 1.1rem; font-weight: bold; cursor: pointer; transition: background 0.2s; }
        .qty-btn:disabled { background: #bdbdbd; color: #fff; cursor: not-allowed; }
        .qty-btn:hover:not(:disabled) { background: #388E3C; }
        .qty-input { width: 38px; text-align: center; border: 1px solid #e0e0e0; border-radius: 5px; padding: 0.2rem; font-size: 1rem; background: #fff; color: #333; }
        .cart-actions { display: flex; gap: 1rem; margin-bottom: 1.2rem; justify-content: flex-end; }
        .cart-actions button { background: #4CAF50; color: #FFF8E1; border: none; border-radius: 6px; padding: 0.6rem 1.5rem; font-size: 1rem; font-weight: bold; cursor: pointer; transition: background 0.2s; }
        .cart-actions button:hover { background: #388E3C; }
        .address-section { max-width:600px; margin:2rem auto 0 auto; background:#fff; border-radius:14px; box-shadow:0 4px 24px #0002; padding:2.5rem 2rem; }
        .address-section h3 { color:#4CAF50; font-family:'Merriweather',serif; margin-top:0; }
        .address-card { border:1.5px solid #e0e0e0; border-radius:10px; padding:1.1rem 1.3rem; margin-bottom:1rem; display:flex; align-items:center; justify-content:space-between; gap:1rem; background:#FAFAFA; box-shadow:0 2px 8px #0001; transition:box-shadow 0.2s; }
        .address-card:hover { box-shadow:0 6px 24px #4CAF5040; }
        .address-card label { font-size:1.08em; color:#333; }
        .edit-address-btn, .address-card form button { background:none; border:none; cursor:pointer; padding:0; margin:0; }
        .edit-address-btn svg, .address-card form button svg { vertical-align:middle; }
        .modal-bg { display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:#0008; z-index:1000; align-items:center; justify-content:center; padding:1rem; overflow-y:auto; }
        .modal-bg.active { display:flex; }
        .modal { background:#fff; border-radius:12px; box-shadow:0 2px 16px #0003; padding:2rem 2.5rem; min-width:320px; max-width:95vw; max-height:90vh; overflow-y:auto; }
        .modal h3 { color:#4CAF50; font-family:'Merriweather',serif; margin-top:0; margin-bottom:1.5rem; }
        .modal label { color:#795548; font-weight:500; display:block; margin-bottom:0.5rem; }
        .modal input { padding:0.6rem; border-radius:6px; border:1px solid #ccc; font-size:1rem; margin-bottom:1rem; width:100%; box-sizing:border-box; }
        .modal .modal-actions { display:flex; gap:1rem; justify-content:flex-end; margin-top:1.5rem; }
        .modal .modal-btn { background:#4CAF50; color:#FFF8E1; border:none; padding:0.6rem 1.5rem; border-radius:6px; font-size:1rem; font-weight:bold; cursor:pointer; }
        .modal .modal-btn.cancel { background:#E53935; }
        .modal .modal-btn:hover { opacity:0.9; }
        .modal .modal-btn:disabled { background:#ccc; cursor:not-allowed; opacity:0.6; }
        .modal-btn.add-btn { background: var(--green); color: var(--cream); border: none; padding: 0.7rem 1.5rem; border-radius: 6px; font-size: 1.1rem; font-weight: bold; cursor: pointer; margin-bottom: 1.5rem; transition: background 0.2s; }
        .modal-btn.add-btn:hover { background: #388E3C; }
        .msg-success { background: #e8f5e9; color: #388E3C; border: 1px solid #4CAF50; padding: 0.7rem 1rem; border-radius: 6px; margin-bottom: 1rem; text-align: center; }
        .msg-error { background: #ffebee; color: #E53935; border: 1px solid #E53935; padding: 0.7rem 1rem; border-radius: 6px; margin-bottom: 1rem; text-align: center; }
        @media (max-width: 700px) {
            .cart-container { padding: 1rem 0.2rem; }
            .cart-table th, .cart-table td { padding: 0.5rem 0.2rem; font-size: 0.97em; }
            .address-section { padding:1.2rem 0.3rem; }
            .modal { padding:1.5rem 1rem; max-width:98vw; }
            .modal .modal-actions { flex-direction:column; }
            .modal .modal-btn { width:100%; }
            .qty-form { gap: 0.2rem; }
            .address-card { flex-direction:column; align-items:flex-start; }
            .address-card label { width:100%; }
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/navbar.php'; ?>
<div class="cart-container">
    <div class="cart-title">My Cart</div>
    <?php if ($msg) {
        echo '<div class="msg-success" style="margin-bottom:1em;">' . htmlspecialchars($msg) . '</div>';
        if ($msg === 'Order placed successfully!') {
            echo '<script>alert("Order placed successfully!");</script>';
        }
    } ?>
    <?php if ($cart_items && count($cart_items)): ?>
    <form method="post" action="cart.php" id="cart-form">
    <div class="cart-actions">
        <button type="submit" name="delete_selected" onclick="return confirm('Delete selected items?')">Delete Selected</button>
    </div>
    <table class="cart-table">
        <tr>
            <th><input type="checkbox" id="select-all" onclick="toggleAll(this)"></th>
            <th>Image</th>
            <th>Product</th>
            <th>Price</th>
            <th>Quantity</th>
            <th>Subtotal</th>
        </tr>
        <?php foreach ($cart_items as $item): ?>
        <tr data-item-id="<?= $item['id'] ?>" data-subtotal="<?= $item['quantity'] * $item['product_price'] ?>">
            <td><input type="checkbox" name="selected_items[]" value="<?= $item['id'] ?>" class="select-item" onchange="updateSelectedTotal()" <?php if (in_array($item['id'], $selected_ids)) echo 'checked'; ?>></td>
            <td><img src="<?= $item['image'] ? '../../uploads/' . htmlspecialchars($item['image']) : '../../assets/images/placeholder.png' ?>" alt="img"></td>
            <td><?= htmlspecialchars($item['name']) ?></td>
            <td>रु <?= number_format($item['product_price'],2) ?></td>
            <td>
                <form method="post" action="cart.php" class="qty-form" style="display:inline;">
                    <input type="hidden" name="item_id" value="<?= $item['id'] ?>">
                    <button type="submit" name="decrement_qty" value="1" class="qty-btn" <?= $item['quantity']<=1?'disabled':'' ?>>-</button>
                    <input type="text" name="quantity" value="<?= $item['quantity'] ?>" class="qty-input" size="2" pattern="[0-9]+" oninput="this.form.submit()">
                    <button type="submit" name="increment_qty" value="1" class="qty-btn">+</button>
                </form>
            </td>
            <td>रु <?= number_format($item['quantity'] * $item['product_price'],2) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <div class="cart-total" id="selected-total">Total (Selected): रु 0.00</div>
    <div style="text-align:right; margin-top:1.2rem;">
        <button type="submit" name="proceed_selected" id="proceed-btn" style="background:#4CAF50;color:#FFF8E1;border:none;border-radius:6px;padding:0.7rem 2rem;font-size:1.1rem;font-weight:bold;cursor:pointer;transition:background 0.2s;">Proceed</button>
    </div>
    </form>
    <?php if ($show_address_form): ?>
<div class="address-section">
    <h3>Delivery Address</h3>
    <?php if ($msg): ?>
        <div class="<?= strpos($msg, 'successfully') !== false ? 'msg-success' : 'msg-error' ?>" style="margin-bottom:1rem;"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>
    <button type="button" class="modal-btn add-btn" onclick="document.getElementById('add-address-modal').classList.add('active')" style="width:100%;margin-bottom:1.5rem;">+ Add New Address</button>
    <form method="post" action="cart.php" id="address-form">
        <?php foreach ($selected_ids as $sid): ?>
            <input type="hidden" name="selected_items[]" value="<?= htmlspecialchars($sid) ?>">
        <?php endforeach; ?>
        <div style="margin-bottom:1.2rem;">
            <?php if (count($addresses) > 0): ?>
                <?php foreach ($addresses as $addr): ?>
                <div class="address-card">
                    <label style="flex:1;cursor:pointer;">
                        <input type="radio" name="address_id" value="<?= $addr['id'] ?>" style="margin-right:0.7em;" required>
                        <?= htmlspecialchars($addr['country'] . ', ' . $addr['district'] . ', ' . $addr['city'] . ', ' . $addr['address_line'] . ' ' . $addr['zip']) ?>
                    </label>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color:#795548;text-align:center;padding:1rem;">No addresses found. Please add a new address.</p>
            <?php endif; ?>
        </div>
        <div class="modal-actions" style="display:flex;gap:1rem;justify-content:flex-end;margin-top:1.5rem;">
            <button type="submit" name="confirm_address" class="modal-btn" <?= count($addresses) == 0 ? 'disabled' : '' ?>>Confirm & Continue</button>
        </div>
    </form>
</div>
<?php endif; ?>
    <?php else: ?>
    <div class="empty-cart">Your cart is empty.</div>
    <?php endif; ?>
</div>
<script>
function toggleAll(source) {
    document.querySelectorAll('input[name="selected_items[]"]').forEach(cb => cb.checked = source.checked);
    updateSelectedTotal();
}
function updateSelectedTotal() {
    let total = 0;
    document.querySelectorAll('.select-item:checked').forEach(cb => {
        let tr = cb.closest('tr');
        total += parseFloat(tr.getAttribute('data-subtotal'));
    });
    document.getElementById('selected-total').innerText = 'Total (Selected): रु ' + total.toFixed(2);
}
document.querySelectorAll('.select-item').forEach(cb => cb.addEventListener('change', updateSelectedTotal));
document.getElementById('select-all').addEventListener('change', updateSelectedTotal);
</script>

<!-- Add New Address Modal -->
<div class="modal-bg" id="add-address-modal">
    <div class="modal" style="max-width:500px;">
        <h3>Add New Address</h3>
        <form method="post" action="cart.php">
            <input type="hidden" name="add_address" value="1">
            <?php if ($show_address_form && !empty($selected_ids)): ?>
                <?php foreach ($selected_ids as $sid): ?>
                    <input type="hidden" name="selected_items[]" value="<?= htmlspecialchars($sid) ?>">
                <?php endforeach; ?>
            <?php endif; ?>
            <label>Country *</label>
            <input type="text" name="country" required value="Nepal">
            <label>District *</label>
            <input type="text" name="district" required placeholder="e.g., Kathmandu">
            <label>City *</label>
            <input type="text" name="city" required placeholder="e.g., Kathmandu">
            <label>ZIP Code</label>
            <input type="text" name="zip" placeholder="e.g., 44600">
            <label>Address Line *</label>
            <input type="text" name="address_line" required placeholder="Street address, house number">
            <div class="modal-actions">
                <button type="button" class="modal-btn cancel" onclick="document.getElementById('add-address-modal').classList.remove('active')">Cancel</button>
                <button type="submit" class="modal-btn">Add Address</button>
            </div>
        </form>
    </div>
</div>

<script>
// Close modal on background click
document.getElementById('add-address-modal').addEventListener('click', function(e) {
    if (e.target === this) {
        this.classList.remove('active');
    }
});
</script>
</body>
</html> 