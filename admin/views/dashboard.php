<?php
require_once '../../common/session.php';
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header('Location: ../../user/views/login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <style>
        :root {
            --green: #4CAF50;
            --brown: #795548;
            --cream: #FFF8E1;
        }
        body {
            margin: 0;
            font-family: 'Lato', 'Merriweather', Arial, sans-serif;
            background: var(--cream);
            color: #333;
        }
        .admin-layout {
            display: flex;
            min-height: 100vh;
        }
        .sidebar {
            width: 230px;
            background: var(--green);
            color: var(--cream);
            display: flex;
            flex-direction: column;
            padding: 2rem 1rem 1rem 1rem;
            min-height: 100vh;
        }
        .sidebar h2 {
            font-family: 'Merriweather', serif;
            font-size: 1.5rem;
            margin: 0 0 2rem 0;
            color: #FFF8E1;
            text-align: center;
        }
        .sidebar a {
            color: var(--cream);
            text-decoration: none;
            font-size: 1.08rem;
            margin: 0.7rem 0;
            padding: 0.6rem 1rem;
            border-radius: 6px;
            display: block;
            transition: background 0.2s;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #388E3C;
        }
        .main-content {
            flex: 1;
            padding: 2.5rem 2rem;
        }
        .welcome-box {
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 2px 12px #0001;
            padding: 2.5rem 2rem;
            text-align: center;
        }
        .welcome-box h1 {
            color: var(--green);
            font-family: 'Merriweather', serif;
            font-size: 2.2rem;
            margin-bottom: 1rem;
        }
        .welcome-box p {
            color: #795548;
            font-size: 1.2rem;
        }
        @media (max-width: 900px) {
            .admin-layout { flex-direction: column; }
            .sidebar { width: 100%; min-height: unset; flex-direction: row; overflow-x: auto; padding: 1rem 0.2rem; }
            .sidebar h2 { display: none; }
            .sidebar a { margin: 0 0.5rem; font-size: 1rem; padding: 0.6rem 0.7rem; }
        }
    </style>
</head>
<body>
<div class="admin-layout">
    <nav class="sidebar">
        <h2>Admin Panel</h2>
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="manage_products.php">Manage Products</a>
        <a href="orders.php">Orders</a>
        <a href="payments.php">Payments</a>
        <a href="users.php">Users</a>
        <a href="categories.php">Categories</a>
        <a href="places.php">Places</a>
        <a href="../../user/views/logout.php">Logout</a>
    </nav>
    <main class="main-content">
        <div class="welcome-box">
            <h1>Welcome, Admin!</h1>
            <p>This is your dashboard. Use the sidebar to manage products, orders, users, categories, and more.</p>
        </div>
    </main>
</div>
</body>
</html> 