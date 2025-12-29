<?php
require_once '../../common/db.php';
require_once '../../common/helpers.php';
session_start();
$active_menu = 'shop';

// Get selected category from query string
$selected_category = isset($_GET['category']) ? intval($_GET['category']) : 0;

// Fetch categories and places for sidebar filters
$categories = $pdo->query('SELECT * FROM categories')->fetchAll();
$places = $pdo->query('SELECT * FROM places')->fetchAll();

// Build product query with optional category filter
$sql = 'SELECT p.*, c.name as category, pl.name as place FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN places pl ON p.place_id = pl.id';

// Add place filter to product query
$selected_place = isset($_GET['place']) ? intval($_GET['place']) : 0;
if ($selected_category && $selected_place) {
    $sql .= ' WHERE p.category_id = :catid AND p.place_id = :placeid';
    $stmt = $pdo->prepare($sql . ' ORDER BY p.id DESC');
    $stmt->execute(['catid' => $selected_category, 'placeid' => $selected_place]);
    $products = $stmt->fetchAll();
} elseif ($selected_category) {
    $sql .= ' WHERE p.category_id = :catid';
    $stmt = $pdo->prepare($sql . ' ORDER BY p.id DESC');
    $stmt->execute(['catid' => $selected_category]);
    $products = $stmt->fetchAll();
} elseif ($selected_place) {
    $sql .= ' WHERE p.place_id = :placeid';
    $stmt = $pdo->prepare($sql . ' ORDER BY p.id DESC');
    $stmt->execute(['placeid' => $selected_place]);
    $products = $stmt->fetchAll();
} else {
    $products = $pdo->query($sql . ' ORDER BY p.id DESC')->fetchAll();
}

// Handle add to cart
$cart_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'], $_POST['product_id'])) {
    if (!isset($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }
    $user_id = $_SESSION['user']['id'];
    $product_id = intval($_POST['product_id']);
    $qty = 1;
    // Find or create active cart
    $cart = $pdo->prepare('SELECT * FROM cart WHERE user_id=? AND status="active"');
    $cart->execute([$user_id]);
    $cart_row = $cart->fetch();
    if (!$cart_row) {
        $pdo->prepare('INSERT INTO cart (user_id) VALUES (?)')->execute([$user_id]);
        $cart_id = $pdo->lastInsertId();
    } else {
        $cart_id = $cart_row['id'];
    }
    // Check if item already in cart
    $item = $pdo->prepare('SELECT * FROM cart_item WHERE cart_id=? AND product_id=?');
    $item->execute([$cart_id, $product_id]);
    $item_row = $item->fetch();
    if ($item_row) {
        $pdo->prepare('UPDATE cart_item SET quantity=quantity+1 WHERE id=?')->execute([$item_row['id']]);
    } else {
        // Get product price
        $price = $pdo->prepare('SELECT price FROM products WHERE id=?');
        $price->execute([$product_id]);
        $p = $price->fetch();
        $pdo->prepare('INSERT INTO cart_item (cart_id, product_id, quantity, price) VALUES (?, ?, ?, ?)')->execute([$cart_id, $product_id, $qty, $p['price']]);
    }
    $cart_msg = '<div class="msg-success">Added to cart!</div>';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        body {
            font-family: 'Lato', 'Merriweather', Arial, sans-serif;
            background: linear-gradient(120deg, #FFF8E1 60%, #E8F5E9 100%);
            min-height: 100vh;
            background-attachment: fixed;
            margin: 0;
            color: #333;
        }
        header {
            background: linear-gradient(90deg, #4CAF50 80%, #388E3C 100%);
            color: #FFF8E1;
            padding: 2.2rem 0 1.5rem 0;
            text-align: center;
            letter-spacing: 2px;
            box-shadow: 0 2px 8px #0001;
        }
        .container {
            display: flex;
            flex-wrap: nowrap;
            width: 100vw;
            max-width: 100vw;
            margin: 0;
            gap: 2.5rem;
            min-height: 100vh;
            padding: 2.5rem 2.5vw 2.5rem 2.5vw;
        }
        .sidebar {
            flex: 0 0 260px;
            background: linear-gradient(120deg, #FFF8E1 80%, #F5E1C6 100%);
            border-radius: 16px;
            box-shadow: 0 4px 24px #79554822;
            padding: 2.2rem 1.5rem 2.5rem 1.5rem;
            min-width: 220px;
            max-width: 320px;
            margin: 2.5rem 0 2.5rem 2.5rem;
            height: fit-content;
            border: 1.5px solid #E0C9A6;
        }
        .sidebar h3 { margin-top: 0; margin-bottom: 1.3rem; font-size: 1.18em; letter-spacing: 0.5px; }
        .sidebar ul { list-style:none; padding-left:0; margin-bottom: 1.7rem; }
        .sidebar li { margin-bottom: 0.7rem; }
        .sidebar a.cat-link, .sidebar a.place-link {
            color: #388E3C;
            text-decoration: none;
            font-weight: 500;
            padding: 0.3rem 0.7rem;
            border-radius: 6px;
            display: inline-block;
            transition: background 0.2s, color 0.2s;
            font-size: 1.07em;
        }
        .sidebar a.cat-link.active, .sidebar a.cat-link:hover,
        .sidebar a.place-link.active, .sidebar a.place-link:hover {
            background: #4CAF50;
            color: #FFF8E1;
        }
        .main {
            flex: 1 1 0%;
            background: linear-gradient(120deg, #FFF8E1 90%, #E8F5E9 100%);
            border-radius: 18px;
            box-shadow: 0 4px 24px #4CAF5012;
            padding: 2.8rem 3.8rem 3.8rem 3.8rem;
            margin: 2.5rem 2.5rem 2.5rem 0;
            min-width: 0;
            width: 100%;
            border: 1.5px solid #E0C9A6;
        }
        .products {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 2.2rem;
            margin-top: 2.2rem;
        }
        .product-card {
            background: linear-gradient(120deg, #FFF8E1 80%, #E8F5E9 100%);
            border-radius: 14px;
            box-shadow: 0 2.5px 10px #79554818;
            padding: 1.7rem 1.2rem 2rem 1.2rem;
            text-align: center;
            transition: box-shadow 0.18s;
            cursor: pointer;
            border: 1.5px solid #E0C9A6;
        }
        .product-card:hover {
            box-shadow: 0 6px 18px #4CAF5020;
        }
        .product-card img {
            width: 100%;
            max-width: 220px;
            height: 160px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 0.7rem;
            background: #eee;
            box-shadow: 0 2px 8px #79554818;
        }
        .product-name {
            font-weight: bold;
            color: #388E3C;
            margin: 0.7rem 0 0.3rem 0;
            font-size: 1.18em;
        }
        .product-meta {
            font-size: 1.01em;
            color: #795548;
            margin-bottom: 0.3rem;
        }
        .product-price {
            color: #A94442;
            font-size: 1.18em;
            margin: 0.7rem 0 0.7rem 0;
            font-weight: bold;
        }
        .add-cart-btn {
            background: linear-gradient(90deg, #4CAF50 80%, #388E3C 100%);
            color: #FFF8E1;
            border: none;
            padding: 0.9rem 2.5rem;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1.13em;
            transition: background 0.2s, box-shadow 0.2s;
            margin-top: 0.7rem;
            box-shadow: 0 2px 8px #4CAF5012;
        }
        .add-cart-btn:hover {
            background: #388E3C;
            box-shadow: 0 4px 16px #4CAF5020;
        }
        .sidebar .reset-link {
            display: inline-block;
            margin-top: 1rem;
            color: #A94442;
            font-size: 1.01em;
            text-decoration: underline;
            cursor: pointer;
        }
        footer {
            background: linear-gradient(90deg, #795548 80%, #A1887F 100%);
            color: #FFF8E1;
            text-align: center;
            padding: 1.2rem 0;
            margin-top: 2rem;
            font-size: 1.08em;
            border-radius: 0 0 12px 12px;
        }
        @media (max-width: 1200px) {
            .container { flex-direction: column; gap: 1.5rem; padding: 1.2rem 1vw 1.2rem 1vw; }
            .sidebar, .main { max-width: 100%; margin: 1.5rem 0; }
            .main { padding: 1.5rem 1.2rem 2.2rem 1.2rem; }
        }
        @media (max-width: 700px) {
            .container { flex-direction: column; gap: 1rem; padding: 0.5rem 0.5vw 0.5rem 0.5vw; }
            .sidebar, .main { max-width: 100%; margin: 1rem 0; }
            .main { padding: 0.9rem 0.5rem 1.3rem 0.5rem; }
            .products { grid-template-columns: 1fr; gap: 1.2rem; }
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/navbar.php'; ?>
    <header>
        <h1>Organic Food Shop Nepal</h1>
        <p>Fresh, Local & Organic — Delivered to Your Doorstep</p>
    </header>
    <div class="container">
        <aside class="sidebar">
            <h3>Categories</h3>
            <ul>
                <li><a href="shop.php" class="cat-link<?= $selected_category==0?' active':'' ?>">All</a></li>
                <?php foreach ($categories as $cat): ?>
                    <li><a href="shop.php?category=<?= $cat['id'] ?>" class="cat-link<?= $selected_category==$cat['id']?' active':'' ?>"><?=sanitize($cat['name'])?></a></li>
                <?php endforeach; ?>
            </ul>
            <?php if ($selected_category): ?>
                <a href="shop.php" class="reset-link">Reset Filter</a>
            <?php endif; ?>
            <h3 style="margin-top:2.2rem;">Places</h3>
            <ul>
                <li><a href="shop.php" class="place-link<?= !isset($_GET['place'])?' active':'' ?>">All</a></li>
                <?php foreach ($places as $pl): ?>
                    <li><a href="shop.php?place=<?= $pl['id'] ?>" class="place-link<?= (isset($_GET['place']) && $_GET['place']==$pl['id'])?' active':'' ?>"><?=sanitize($pl['name'])?></a></li>
                <?php endforeach; ?>
            </ul>
            <?php if (isset($_GET['place'])): ?>
                <a href="shop.php" class="reset-link">Reset Place</a>
            <?php endif; ?>
        </aside>
        <main class="main">
            <h2 style="color:#4CAF50;">Products<?= $selected_category ? ' - '.sanitize($categories[array_search($selected_category, array_column($categories, 'id'))]['name']) : '' ?></h2>
            <div class="products">
                <?php if ($products): foreach ($products as $prod): ?>
                    <div class="product-card" onclick="window.location='product_detail.php?id=<?= $prod['id'] ?>'">
                        <img src="<?= $prod['image'] ? '../../uploads/'.sanitize($prod['image']) : '../../assets/images/placeholder.png' ?>" alt="<?=sanitize($prod['name'])?>">
                        <div class="product-name"><?=sanitize($prod['name'])?></div>
                        <div class="product-meta">
                            <?=sanitize($prod['category'])?> | <?=sanitize($prod['place'])?>
                        </div>
                        <div class="product-price">रु <?=number_format($prod['price'],2)?></div>
                        <form method="post" action="shop.php" style="display:inline;">
                            <input type="hidden" name="add_to_cart" value="1">
                            <input type="hidden" name="product_id" value="<?= $prod['id'] ?>">
                            <button type="submit" class="add-cart-btn" onclick="event.stopPropagation();">Add to Cart</button>
                        </form>
                    </div>
                <?php endforeach; else: ?>
                    <p>No products available yet.</p>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <footer>
        &copy; <?=date('Y')?> Organic Food Shop Nepal | Made with <span style="color:#E53935;">&#10084;</span> for Nepal
    </footer>
</body>
</html> 