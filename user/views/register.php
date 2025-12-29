<?php
$active_menu = '';
require_once '../../common/db.php';
require_once '../../common/helpers.php';
require_once '../../common/session.php';

// Create default admin if not exists
$admin_email = 'admin@admin.com';
$admin_exists = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$admin_exists->execute([$admin_email]);
if (!$admin_exists->fetch()) {
    $admin_pass = password_hash('admin', PASSWORD_BCRYPT);
    $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)')
        ->execute(['admin', $admin_email, $admin_pass, 'admin']);
}

$success = $error = '';
$name_error = $email_error = $password_error = $confirm_error = '';
$name = $email = $password = $confirm = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    // Full Name Validation - Only alphabets and spaces allowed
    if (empty($name)) {
        $name_error = 'Full name is required.';
    } elseif (!preg_match("/^[a-zA-Z\s]+$/", $name)) {
        $name_error = 'Full name can only contain letters and spaces.';
    } elseif (strlen($name) < 2) {
        $name_error = 'Full name must be at least 2 characters.';
    } elseif (strlen($name) > 100) {
        $name_error = 'Full name must not exceed 100 characters.';
    } elseif (!preg_match("/^[a-zA-Z]+(\s[a-zA-Z]+)+$/", $name) && !preg_match("/^[a-zA-Z]+$/", $name)) {
        $name_error = 'Please enter a valid full name format (e.g., John Doe).';
    }

    // Email Validation
    if (empty($email)) {
        $email_error = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_error = 'Please enter a valid email address.';
    } elseif (!preg_match("/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/", $email)) {
        $email_error = 'Email format is invalid.';
    } else {
        // Check if email exists
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $email_error = 'This email is already registered.';
        }
    }

    // Password Validation - At least 6 characters, 1 uppercase, 1 number, 1 special character
    if (empty($password)) {
        $password_error = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $password_error = 'Password must be at least 6 characters long.';
    } elseif (!preg_match("/[A-Z]/", $password)) {
        $password_error = 'Password must contain at least one uppercase letter.';
    } elseif (!preg_match("/\d/", $password)) {
        $password_error = 'Password must contain at least one number.';
    } elseif (!preg_match("/[!@#$%^&*()_+\-=\[\]{};':\"\\|,.<>\/?]/", $password)) {
        $password_error = 'Password must contain at least one special character.';
    }

    // Confirm Password Validation
    if (empty($confirm)) {
        $confirm_error = 'Please confirm your password.';
    } elseif ($password !== $confirm) {
        $confirm_error = 'Passwords do not match.';
    }

    // If no errors, proceed with registration
    if (empty($name_error) && empty($email_error) && empty($password_error) && empty($confirm_error)) {
        // Insert user
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
        if ($stmt->execute([$name, $email, $hash, 'user'])) {
            $success = 'Registration successful! You can now <a href="login.php">login</a>.';
            // Clear all form data and errors on success
            $name = $email = $password = $confirm = '';
            $name_error = $email_error = $password_error = $confirm_error = '';
            $error = '';
        } else {
            $error = 'Registration failed. Please try again.';
        }
    } else {
        $error = 'Please fix the errors below.';
    }
}
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        body { background: #FFF8E1; margin: 0; font-family: 'Lato', 'Merriweather', Arial, sans-serif; }
        .auth-container { max-width: 400px; margin: 3rem auto; background: #fff; border-radius: 12px; box-shadow: 0 2px 12px #0001; padding: 2.5rem 2rem; }
        h2 { color: #4CAF50; font-family: 'Merriweather', serif; text-align: center; margin-bottom: 1.5rem; }
        form { display: flex; flex-direction: column; gap: 1.2rem; }
        .form-group { display: flex; flex-direction: column; gap: 0.3rem; }
        label { color: #795548; font-weight: 500; margin-bottom: 0.3rem; }
        input[type="text"], input[type="email"], input[type="password"] { 
            padding: 0.7rem; 
            border-radius: 6px; 
            border: 1px solid #ccc; 
            font-size: 1rem; 
            width: 100%;
            box-sizing: border-box;
        }
        input.error { border-color: #E53935; }
        .password-wrapper { position: relative; }
        .password-wrapper input { padding-right: 2.5rem; }
        .toggle-password { 
            position: absolute; 
            right: 0.7rem; 
            top: 50%; 
            transform: translateY(-50%); 
            background: none; 
            border: none; 
            cursor: pointer; 
            padding: 0.3rem; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            color: #795548;
        }
        .toggle-password:hover { color: #4CAF50; }
        .toggle-password svg { width: 20px; height: 20px; }
        .field-error { 
            color: #E53935; 
            font-size: 0.85rem; 
            margin-top: -0.5rem; 
            display: block; 
        }
        .register-btn { background: #4CAF50; color: #FFF8E1; border: none; padding: 0.8rem 0; border-radius: 6px; font-size: 1.1rem; font-weight: bold; cursor: pointer; transition: background 0.2s; }
        .register-btn:hover { background: #388E3C; }
        .register-btn:disabled { background: #ccc; cursor: not-allowed; }
        .auth-link { display: block; text-align: center; margin-top: 1.2rem; color: #795548; text-decoration: underline; font-size: 1rem; }
        .auth-link:hover { color: #4CAF50; }
        .msg-success { background: #e8f5e9; color: #388E3C; border: 1px solid #4CAF50; padding: 0.7rem 1rem; border-radius: 6px; margin-bottom: 1rem; text-align: center; }
        .msg-error { background: #ffebee; color: #E53935; border: 1px solid #E53935; padding: 0.7rem 1rem; border-radius: 6px; margin-bottom: 1rem; text-align: center; }
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/navbar.php'; ?>
<div class="auth-container">
    <h2>Create Your Account</h2>
    <?php if ($success): ?><div class="msg-success"><?= $success ?></div><?php endif; ?>
    <?php if ($error): ?><div class="msg-error"><?= $error ?></div><?php endif; ?>
    <form method="post" action="register.php" id="registerForm" novalidate>
        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" required autocomplete="name" 
                   value="<?= htmlspecialchars($name ?? '') ?>"
                   pattern="[a-zA-Z\s]+" 
                   title="Only letters and spaces are allowed">
            <?php if (!empty($name_error)): ?>
                <span class="field-error"><?= htmlspecialchars($name_error) ?></span>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required autocomplete="email" 
                   value="<?= htmlspecialchars($email ?? '') ?>">
            <?php if (!empty($email_error)): ?>
                <span class="field-error"><?= htmlspecialchars($email_error) ?></span>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <div class="password-wrapper">
                <input type="password" id="password" name="password" required autocomplete="new-password"
                       minlength="6">
                <button type="button" class="toggle-password" onclick="togglePassword('password')" aria-label="Toggle password visibility">
                    <svg id="eye-password" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg id="eye-off-password" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:none;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                </button>
            </div>
            <?php if (!empty($password_error)): ?>
                <span class="field-error"><?= htmlspecialchars($password_error) ?></span>
            <?php endif; ?>
            <small style="color: #795548; font-size: 0.85rem; margin-top: 0.3rem; display: block;">
                Must be at least 6 characters with 1 uppercase, 1 number, and 1 special character
            </small>
        </div>
        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <div class="password-wrapper">
                <input type="password" id="confirm_password" name="confirm_password" required autocomplete="new-password">
                <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')" aria-label="Toggle password visibility">
                    <svg id="eye-confirm_password" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg id="eye-off-confirm_password" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="display:none;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                </button>
            </div>
            <?php if (!empty($confirm_error)): ?>
                <span class="field-error"><?= htmlspecialchars($confirm_error) ?></span>
            <?php endif; ?>
        </div>
        <button type="submit" class="register-btn">Register</button>
    </form>
    <a href="login.php" class="auth-link">Already have an account? Login</a>
</div>

<script>
// Toggle password visibility
function togglePassword(fieldId) {
    const field = document.getElementById(fieldId);
    const eyeIcon = document.getElementById('eye-' + fieldId);
    const eyeOffIcon = document.getElementById('eye-off-' + fieldId);
    
    if (field.type === 'password') {
        field.type = 'text';
        eyeIcon.style.display = 'none';
        eyeOffIcon.style.display = 'block';
    } else {
        field.type = 'password';
        eyeIcon.style.display = 'block';
        eyeOffIcon.style.display = 'none';
    }
}

// Form submission validation only (no live validation)
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('registerForm');
    const nameInput = document.getElementById('name');
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const confirmInput = document.getElementById('confirm_password');

    function showError(input, message) {
        input.classList.add('error');
        
        // Remove existing error message
        let errorSpan = input.parentElement.querySelector('.field-error');
        if (!errorSpan) {
            errorSpan = document.createElement('span');
            errorSpan.className = 'field-error';
            // Insert before the password hint if it exists
            const hint = input.parentElement.querySelector('small');
            if (hint) {
                input.parentElement.insertBefore(errorSpan, hint);
            } else {
                input.parentElement.appendChild(errorSpan);
            }
        }
        errorSpan.textContent = message;
    }

    function clearAllErrors() {
        const inputs = [nameInput, emailInput, passwordInput, confirmInput];
        inputs.forEach(input => {
            input.classList.remove('error', 'valid');
            const errorSpan = input.parentElement.querySelector('.field-error');
            if (errorSpan) {
                errorSpan.remove();
            }
        });
    }

    // Clear any error states on page load
    clearAllErrors();

    // Form submission validation
    form.addEventListener('submit', function(e) {
        // Clear previous errors
        clearAllErrors();
        
        let isValid = true;

        // Validate Full Name
        const nameValue = nameInput.value.trim();
        const namePattern = /^[a-zA-Z\s]+$/;
        const fullNamePattern = /^[a-zA-Z]+(\s[a-zA-Z]+)+$/;
        const singleNamePattern = /^[a-zA-Z]+$/;
        
        if (!nameValue) {
            showError(nameInput, 'Full name is required.');
            isValid = false;
        } else if (!namePattern.test(nameValue)) {
            showError(nameInput, 'Full name can only contain letters and spaces.');
            isValid = false;
        } else if (nameValue.length < 2) {
            showError(nameInput, 'Full name must be at least 2 characters.');
            isValid = false;
        } else if (nameValue.length > 100) {
            showError(nameInput, 'Full name must not exceed 100 characters.');
            isValid = false;
        } else if (!fullNamePattern.test(nameValue) && !singleNamePattern.test(nameValue)) {
            showError(nameInput, 'Please enter a valid full name format (e.g., John Doe).');
            isValid = false;
        }

        // Validate Email
        const emailValue = emailInput.value.trim();
        const emailPattern = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
        if (!emailValue) {
            showError(emailInput, 'Email is required.');
            isValid = false;
        } else if (!emailPattern.test(emailValue)) {
            showError(emailInput, 'Please enter a valid email address.');
            isValid = false;
        }

        // Validate Password
        const passwordValue = passwordInput.value;
        if (!passwordValue) {
            showError(passwordInput, 'Password is required.');
            isValid = false;
        } else if (passwordValue.length < 6) {
            showError(passwordInput, 'Password must be at least 6 characters long.');
            isValid = false;
        } else if (!/[A-Z]/.test(passwordValue)) {
            showError(passwordInput, 'Password must contain at least one uppercase letter.');
            isValid = false;
        } else if (!/\d/.test(passwordValue)) {
            showError(passwordInput, 'Password must contain at least one number.');
            isValid = false;
        } else if (!/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>\/?]/.test(passwordValue)) {
            showError(passwordInput, 'Password must contain at least one special character.');
            isValid = false;
        }

        // Validate Confirm Password
        if (!confirmInput.value) {
            showError(confirmInput, 'Please confirm your password.');
            isValid = false;
        } else if (confirmInput.value !== passwordValue) {
            showError(confirmInput, 'Passwords do not match.');
            isValid = false;
        }

        if (!isValid) {
            e.preventDefault();
        }
    });
});
</script>
</body>
</html> 