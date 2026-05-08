<?php
session_start();

// Admin auth check
if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

require_once '../includes/db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($conn, $_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT * FROM admin_users WHERE email=? AND is_active=1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if ($admin && password_verify($password, $admin['password'])) {
        $_SESSION['admin_id']   = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_role'] = $admin['role'];
        $conn->query("UPDATE admin_users SET last_login=NOW() WHERE id={$admin['id']}");
        header("Location: index.php");
        exit();
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - METI Portal</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #001f5b 0%, #8b0000 100%); min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
    </style>
</head>
<body>
<div class="login-box" style="max-width:420px; width:100%;">
    <div class="login-logo">
        <div class="logo-circle" style="background:linear-gradient(135deg,#8b0000,#c8102e);">
            <i class="fas fa-shield-alt"></i>
        </div>
        <h2>Admin Portal</h2>
        <p>METI — Cochin Shipyard Limited</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger"><i class="fas fa-exclamation-circle"></i> <?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-group">
            <label class="form-label"><i class="fas fa-envelope"></i> Admin Email</label>
            <input type="email" name="email" class="form-control" placeholder="admin@meti.csl.in" required autofocus
                   value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
        </div>
        <div class="form-group">
            <label class="form-label"><i class="fas fa-lock"></i> Password</label>
            <input type="password" name="password" class="form-control" placeholder="Enter admin password" required>
        </div>
        <button type="submit" class="btn btn-block btn-lg" style="background:linear-gradient(135deg,#8b0000,#c8102e); color:white; border:none; cursor:pointer;">
            <i class="fas fa-sign-in-alt"></i> Login as Admin
        </button>
    </form>

    <div class="divider"></div>
    <p class="text-center" style="font-size:13px;">
        <a href="../login.php" style="color:var(--gray);"><i class="fas fa-arrow-left"></i> Student Login</a>
    </p>
    <div style="background:#f8f9fa; border-radius:8px; padding:12px; margin-top:15px; font-size:12px; color:var(--gray);">
        <i class="fas fa-info-circle"></i> <strong>Demo credentials:</strong><br>
        Email: admin@meti.csl.in | Password: password
    </div>
</div>
</body>
</html>
