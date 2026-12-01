<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';
$form = ['full_name'=>'', 'username'=>'', 'email'=>''];

if (isLoggedIn()) {
    redirect('modules/dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['full_name'] = trim($_POST['full_name'] ?? '');
    $form['username']  = trim($_POST['username'] ?? '');
    $form['email']     = trim($_POST['email'] ?? '');
    $password          = $_POST['password'] ?? '';
    $confirm           = $_POST['confirm_password'] ?? '';

    if ($form['full_name'] === '' || $form['username'] === '' || $form['email'] === '' || $password === '') {
        $error = 'Please fill in every required field.';
    } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,50}$/', $form['username'])) {
        $error = 'Username must be 3–50 characters and may contain letters, numbers, dots, dashes and underscores only.';
    } elseif (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm) {
        $error = 'The two passwords do not match.';
    } elseif (!Database::isReady()) {
        $error = 'The database is not installed yet. Please ask the administrator to run setup.php first.';
    } else {
        $taken = Database::scalar(
            'SELECT COUNT(*) FROM app_users WHERE Username = ? OR Email = ?',
            [$form['username'], $form['email']]
        );
        if ((int)$taken > 0) {
            $error = 'That username or email address is already registered.';
        } else {
            $conn = Database::connect();
            $conn->begin_transaction();
            try {
                // A registered account is also a library member, so it can reserve books.
                $memberId = Database::scalar('SELECT Member_ID FROM Member WHERE Email = ?', [$form['email']]);
                if (!$memberId) {
                    Database::execute(
                        'INSERT INTO Member (Full_Name, Email, Phone_Number, Membership_Type, Registration_Date, Membership_Status) VALUES (?,?,NULL,\'Student\',CURDATE(),\'Active\')',
                        [$form['full_name'], $form['email']]
                    );
                    $memberId = Database::insertId();
                }

                $ok = Database::execute(
                    'INSERT INTO app_users (Username, Email, Password_Hash, Full_Name, Role, Member_ID, Status) VALUES (?,?,?,?,\'Member\',?,\'Active\')',
                    [$form['username'], $form['email'], password_hash($password, PASSWORD_DEFAULT), $form['full_name'], (int)$memberId]
                );
                if (!$ok) {
                    throw new RuntimeException(Database::$lastError ?: 'Could not create the account.');
                }

                $conn->commit();
                setFlash('Account created successfully. You can now sign in with ' . $form['username'] . '.', 'success');
                redirect('index.php');
            } catch (Throwable $e) {
                $conn->rollback();
                $error = 'Could not create the account: ' . $e->getMessage();
            }
        }
    }
}

$ready = Database::isReady();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account · <?= e(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/icons.css">
</head>
<body class="login-page">
<div class="login-wrap">
    <div class="login-hero">
        <div class="brand-mark" style="background:rgba(255,255,255,.2);width:46px;height:46px;">UL</div>
        <h1>Join the library<br>online</h1>
        <p>Create your account to sign in, browse the catalog and place reservations on your favourite books.</p>
        <div class="hero-features">
            <div class="hero-feature"><span class="hero-check">✓</span><div><b>One account</b>Username, email and a securely hashed password</div></div>
            <div class="hero-feature"><span class="hero-check">✓</span><div><b>Member access</b>View books and manage your own reservations</div></div>
            <div class="hero-feature"><span class="hero-check">✓</span><div><b>Instant setup</b>Your library membership is created automatically</div></div>
        </div>
    </div>

    <div class="login-panel">
        <h2>Create a new account</h2>
        <p class="sub">All fields are required.</p>

        <?php renderFlash(); ?>
        <?php if (!$ready): ?>
            <div class="alert alert-warning">Database not installed. <a href="<?= BASE_URL ?>/setup.php"><strong>Run the installer first →</strong></a></div>
        <?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>

        <form method="post" autocomplete="off">
            <div class="form-group">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" value="<?= e($form['full_name']) ?>" placeholder="Your full name" required autofocus>
            </div>
            <div class="form-group" style="margin-top:12px;">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" value="<?= e($form['username']) ?>" placeholder="Choose a username" required>
            </div>
            <div class="form-group" style="margin-top:12px;">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" value="<?= e($form['email']) ?>" placeholder="you@example.com" required>
            </div>
            <div class="form-group" style="margin-top:12px;">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="At least 8 characters" required>
            </div>
            <div class="form-group" style="margin-top:12px;">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" placeholder="Repeat your password" required>
            </div>
            <div class="form-actions" style="margin-top:18px;">
                <button type="submit" class="btn btn-primary" style="flex:1;">Create Account</button>
            </div>
        </form>

        <p style="font-size:12px;color:var(--muted);text-align:center;margin-top:18px;">
            Already have an account? <a href="<?= BASE_URL ?>/index.php"><strong>Sign in →</strong></a>
        </p>
    </div>
</div>
</body>
</html>
