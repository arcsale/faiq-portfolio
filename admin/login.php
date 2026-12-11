<?php
/**
 * Faiq Imran Portfolio — Admin login.
 *
 * Authenticates with admin_login() (lockout after 5 failed attempts
 * in 15 minutes is handled inside that function). On success, admins
 * flagged must_change_password are sent to change_password.php.
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/csrf.php';

$admin = current_admin();

if ($admin !== null) {
    redirect(!empty($admin['must_change_password']) ? '/admin/change_password.php' : '/admin/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter your username and password.';
    } else {
        $loggedIn = admin_login($username, $password);

        if ($loggedIn === false) {
            // Deliberately generic: no hint whether the username exists.
            $error = 'Wrong username or password, or the account is locked for a short time after too many failed attempts. Please try again in a few minutes.';
        } else {
            log_activity((int) $loggedIn['id'], 'admin.login', 'admin', (int) $loggedIn['id']);
            redirect(!empty($loggedIn['must_change_password']) ? '/admin/change_password.php' : '/admin/dashboard.php');
        }
    }
}

$siteTitle = settings_get('site_title', 'Faiq Imran');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin Login | <?= e($siteTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body class="admin-body">
<main class="container d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="card shadow w-100" style="max-width: 420px;">
        <div class="card-body p-4 text-center">
            <img src="/assets/img/logo.webp" alt="Faiq Imran logo" width="72" height="72" class="mb-3">
            <h1 class="h4 mb-1"><?= e($siteTitle) ?></h1>
            <p class="text-muted mb-4">Admin Panel</p>
            <?php if ($error !== ''): ?>
                <div class="alert alert-danger text-start" role="alert"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="post" action="/admin/login.php" novalidate class="text-start">
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="username" name="username" required autofocus
                           autocomplete="username" value="<?= e($_POST['username'] ?? '') ?>">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="password" name="password" required
                           autocomplete="current-password">
                </div>
                <button type="submit" class="btn btn-emerald w-100">Log In</button>
            </form>
            <p class="text-muted small mt-3 mb-0">
                For admins only. Too many wrong attempts lock the account for a short time.
            </p>
            <p class="mt-3 mb-0"><a href="/">Back to the website</a></p>
        </div>
    </div>
</main>
</body>
</html>
