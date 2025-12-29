<?php
require_once '../../common/db.php';
require_once '../../common/helpers.php';
$places = $pdo->query('SELECT * FROM places')->fetchAll();
$active_menu = 'places';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Places | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        body { background: #FFF8E1; margin: 0; font-family: 'Lato', 'Merriweather', Arial, sans-serif; }
        .place-container { max-width: 900px; margin: 2.5rem auto; display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 2rem; }
        .place-card { background: #fff; border-radius: 10px; box-shadow: 0 2px 8px #0001; padding: 2rem 1rem; text-align: center; transition: box-shadow 0.2s; }
        .place-card:hover { box-shadow: 0 4px 16px #79554840; }
        .place-card h3 { color: #795548; font-family: 'Merriweather', serif; margin: 0; }
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/navbar.php'; ?>
<div class="place-container">
    <?php foreach ($places as $pl): ?>
        <div class="place-card">
            <h3><?=sanitize($pl['name'])?></h3>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html> 