<?php
$active_menu = 'login';
require_once '../../common/db.php';
require_once '../../common/helpers.php';
require_once '../../common/session.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if (!$email || !$password) {
        $error = 'Please enter both email and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            // Start session and set user
            $_SESSION['user'] = [
                'id' => $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role']
            ];
            // Redirect based on role
            if ($user['role'] === 'admin') {
                header('Location: ../../admin/views/dashboard.php');
                exit;
            } else {
                header('Location: home.php');
                exit;
            }
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        body { background: #FFF8E1; margin: 0; font-family: 'Lato', 'Merriweather', Arial, sans-serif; }
        .auth-container { max-width: 400px; margin: 3rem auto; background: #fff; border-radius: 12px; box-shadow: 0 2px 12px #0001; padding: 2.5rem 2rem; }
        h2 { color: #4CAF50; font-family: 'Merriweather', serif; text-align: center; margin-bottom: 1.5rem; }
        form { display: flex; flex-direction: column; gap: 1.2rem; }
        label { color: #795548; font-weight: 500; margin-bottom: 0.3rem; }
        input[type="email"], input[type="password"] { padding: 0.7rem; border-radius: 6px; border: 1px solid #ccc; font-size: 1rem; }
        .login-btn { background: #4CAF50; color: #FFF8E1; border: none; padding: 0.8rem 0; border-radius: 6px; font-size: 1.1rem; font-weight: bold; cursor: pointer; transition: background 0.2s; }
        .login-btn:hover { background: #388E3C; }
        .auth-link { display: block; text-align: center; margin-top: 1.2rem; color: #795548; text-decoration: underline; font-size: 1rem; }
        .auth-link:hover { color: #4CAF50; }
        .msg-error { background: #ffebee; color: #E53935; border: 1px solid #E53935; padding: 0.7rem 1rem; border-radius: 6px; margin-bottom: 1rem; text-align: center; }
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/navbar.php'; ?>
<div class="auth-container">
    <h2>Login to Your Account</h2>
    <?php if ($error): ?><div class="msg-error"><?= $error ?></div><?php endif; ?>
    <form method="post" action="login.php">
        <div>
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required autocomplete="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
        <div>
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button type="submit" class="login-btn">Login</button>
    </form>
    <a href="register.php" class="auth-link">Don't have an account? Register</a>
</div>
</body>
</html> 