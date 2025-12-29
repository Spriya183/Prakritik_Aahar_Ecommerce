<?php
require_once '../../common/db.php';
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
$user_id = $_SESSION['user']['id'];
$stmt = $pdo->prepare('SELECT * FROM users WHERE id=?');
$stmt->execute([$user_id]);
$user = $stmt->fetch();
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        body { background: #FFF8E1; margin: 0; font-family: 'Lato', 'Merriweather', Arial, sans-serif; color: #333; }
        .profile-container { max-width: 500px; margin: 3rem auto; background: #fff; border-radius: 14px; box-shadow: 0 4px 24px #0002; padding: 2.5rem 2rem; }
        .profile-title { color: #4CAF50; font-family: 'Merriweather', serif; font-size: 2rem; margin-bottom: 1.5rem; text-align:center; }
        .profile-list { list-style: none; padding: 0; margin: 0; }
        .profile-list li { margin-bottom: 1.1rem; font-size: 1.08em; }
        .profile-label { color: #795548; font-weight: 600; margin-right: 0.7em; }
        .profile-value { color: #333; }
        .profile-status { display:inline-block; padding:0.3em 0.9em; border-radius:12px; font-size:0.98em; font-weight:600; letter-spacing:0.5px; }
        .profile-status.active { background:#e8f5e9; color:#388E3C; border:1px solid #4CAF50; }
        .profile-status.inactive { background:#fffde7; color:#bfa600; border:1px solid #ffe082; }
        .profile-status.blocked { background:#ffebee; color:#E53935; border:1px solid #E53935; }
        .profile-status.pending { background:#e3f2fd; color:#1976d2; border:1px solid #90caf9; }
        .profile-status.suspended { background:#f3e5f5; color:#6a1b9a; border:1px solid #ce93d8; }
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/navbar.php'; ?>
<div class="profile-container">
    <div class="profile-title">My Profile</div>
    <ul class="profile-list">
        <li><span class="profile-label">Name:</span> <span class="profile-value"><?= htmlspecialchars($user['name']) ?></span></li>
        <li><span class="profile-label">Email:</span> <span class="profile-value"><?= htmlspecialchars($user['email']) ?></span></li>
        <li><span class="profile-label">Role:</span> <span class="profile-value"><?= htmlspecialchars(ucfirst($user['role'])) ?></span></li>
        <li><span class="profile-label">Status:</span> <span class="profile-status <?= htmlspecialchars(strtolower($user['status'])) ?>"><?= strtoupper($user['status']) ?></span></li>
        <li><span class="profile-label">Joined:</span> <span class="profile-value"><?= date('F j, Y', strtotime($user['created_at'])) ?></span></li>
    </ul>
</div>
</body>
</html> 