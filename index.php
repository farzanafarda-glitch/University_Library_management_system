<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';

if (isLoggedIn()) {
    redirect('modules/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } elseif (!Database::isReady()) {
        $error = 'The database is not installed yet. Please run setup.php first.';
    } elseif (attemptLogin($username, $password)) {
        setFlash('Welcome back, ' . currentUser()['name'] . '!', 'success');
        redirect('modules/dashboard.php');
    } else {
        $error = 'Invalid username or password, or the account is inactive.';
    }
}

$ready = Database::isReady();
$dbError = Database::$lastError;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/icons.css">
</head>
<body class="login-page">
<div class="login-wrap">
    <div class="login-hero">
        <div class="brand-mark" style="background:rgba(255,255,255,.2);width:46px;height:46px;">UL</div>
        <h1>University Library<br>Management System</h1>
        <p>A complete database-driven solution for books, members, borrowing, reservations and fines — built with PHP and MySQL for CSE 303.</p>
        <div class="hero-features">
            <div class="hero-feature"><span class="hero-check">✓</span><div><b>Task 1 · Database Design</b>ER model with entities, keys and relationships</div></div>
            <div class="hero-feature"><span class="hero-check">✓</span><div><b>Task 2 · MySQL Implementation</b>Tables, queries, triggers and access control</div></div>
            <div class="hero-feature"><span class="hero-check">✓</span><div><b>Tasks 3–5 · Advanced Topics</b>RAID recovery, normalization and indexing</div></div>
        </div>
    </div>

    <div class="login-panel">
        <h2>Sign in to your account</h2>
        <p class="sub">Use one of the demo accounts below.</p>

        <?php renderFlash(); ?>
        <?php if (!$ready): ?>
            <div class="alert alert-warning">
                Database not installed. <a href="<?= BASE_URL ?>/setup.php"><strong>Run the installer first →</strong></a>
                <?php if ($dbError): ?><br><small><?= e($dbError) ?></small><?php endif; ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <?php if (isset($_GET['loggedout'])): ?><div class="alert alert-info">You have been logged out successfully.</div><?php endif; ?>

        <form method="post" autocomplete="off">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="admin" required autofocus>
            </div>
            <div class="form-group" style="margin-top:14px;">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary" style="flex:1;">Sign In</button>
            </div>
        </form>

        <p style="font-size:12px;color:var(--muted);text-align:center;margin-top:16px;">
            New to the library? <a href="<?= BASE_URL ?>/register.php"><strong>Create an account →</strong></a>
        </p>

        <div class="demo-box">
            <h4>Demo accounts</h4>
            <div class="demo-row"><span><strong>admin</strong> · full access</span><code>Admin@123</code></div>
            <div class="demo-row"><span><strong>librarian</strong> · catalog + circulation</span><code>Librarian@123</code></div>
            <div class="demo-row"><span><strong>student</strong> · reservations only</span><code>Member@123</code></div>
        </div>
    </div>
</div>
</body>
</html>
