<?php
require_once '../../common/db.php';
require_once '../../common/helpers.php';
$active_menu = 'shop';

// Get product ID from query string
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('Product not found.');
}
$id = intval($_GET['id']);
$stmt = $pdo->prepare('SELECT p.*, c.name as category, pl.name as place FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN places pl ON p.place_id = pl.id
    WHERE p.id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) {
    die('Product not found.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?=sanitize($product['name'])?> | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        body { background: #FFF8E1; margin: 0; font-family: 'Lato', 'Merriweather', Arial, sans-serif; color: #333; }
        .detail-container { max-width: 900px; margin: 2.5rem auto; background: #fff; border-radius: 12px; box-shadow: 0 2px 12px #0001; padding: 2.5rem 2rem; display: flex; flex-wrap: wrap; gap: 2rem; }
        .detail-img { flex: 1 1 260px; min-width: 220px; display: flex; align-items: center; justify-content: center; }
        .detail-img img { max-width: 260px; width: 100%; border-radius: 12px; box-shadow: 0 2px 8px #4CAF5020; background: #eee; }
        .detail-info { flex: 2 1 340px; min-width: 240px; }
        .detail-info h1 { color: #4CAF50; font-family: 'Merriweather', serif; font-size: 2rem; margin-bottom: 0.5rem; }
        .detail-info .meta { color: #795548; font-size: 1.05rem; margin-bottom: 0.7rem; }
        .detail-info .desc { margin: 1rem 0; color: #333; font-size: 1.1rem; }
        .detail-info .price { color: #E53935; font-size: 1.3rem; font-weight: bold; margin-bottom: 1rem; }
        .detail-info .stock { color: #4CAF50; font-size: 1.05rem; margin-bottom: 1rem; }
        .detail-info .add-cart-btn { background: #4CAF50; color: #FFF8E1; border: none; padding: 0.7rem 2rem; border-radius: 6px; font-size: 1.1rem; font-weight: bold; cursor: pointer; transition: background 0.2s; }
        .detail-info .add-cart-btn:hover { background: #388E3C; }
        .back-link { display: inline-block; margin-bottom: 1.5rem; color: #4CAF50; text-decoration: none; font-size: 1.05rem; }
        .back-link:hover { text-decoration: underline; }
        @media (max-width: 900px) { .detail-container { flex-direction: column; padding: 1.2rem 0.5rem; } }
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/navbar.php'; ?>
<div class="detail-container">
    <div class="detail-img">
        <img src="<?= $product['image'] ? '../../uploads/'.sanitize($product['image']) : '../../assets/images/placeholder.png' ?>" alt="<?=sanitize($product['name'])?>">
    </div>
    <div class="detail-info">
        <a href="shop.php" class="back-link">&larr; Back to Shop</a>
        <h1><?=sanitize($product['name'])?></h1>
        <div class="meta">Category: <?=sanitize($product['category'])?> | Place: <?=sanitize($product['place'])?></div>
        <div class="desc"><?=nl2br(sanitize($product['description']))?></div>
        <div class="price">रु <?=number_format($product['price'],2)?></div>
        <div class="stock">Stock: <?=intval($product['stock'])?> available</div>
        <button class="add-cart-btn" onclick="alert('Added to cart!')">Add to Cart</button>
    </div>
</div>
</body>
</html> 