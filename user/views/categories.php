<?php
require_once '../../common/db.php';
require_once '../../common/helpers.php';
// Only fetch active categories
$categories = $pdo->query('SELECT * FROM categories WHERE status="active"')->fetchAll();
$active_menu = 'categories';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categories | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        body { background: #FFF8E1; margin: 0; font-family: 'Lato', 'Merriweather', Arial, sans-serif; }
        .cat-container { max-width: 900px; margin: 2.5rem auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 2rem; }
        .cat-card { background: #fff; border-radius: 10px; box-shadow: 0 2px 8px #0001; padding: 2rem 1rem; text-align: center; transition: box-shadow 0.2s; position:relative; }
        .cat-card:hover { box-shadow: 0 4px 16px #4CAF5040; }
        .cat-card h3 { color: #4CAF50; font-family: 'Merriweather', serif; margin: 0; }
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/navbar.php'; ?>
<div style="max-width:900px;margin:2rem auto;">
<div class="cat-container">
    <?php foreach ($categories as $cat): ?>
        <div class="cat-card">
            <h3><?=sanitize($cat['name'])?></h3>
        </div>
    <?php endforeach; ?>
</div>
</div>
</body>
</html> 