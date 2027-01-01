<?php
require_once '../includes/admin_auth.php';
require_once '../includes/db_connect.php';

startAdminSession();

if (adminSessionIsAuthenticated()) {
    header('Location: view_registrations.php');
    exit();
}

$tableCheck = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_users'");
$tableExists = (int) $tableCheck->fetchColumn() === 1;
$adminExists = $tableExists && (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() > 0;
if ($tableExists && !$adminExists) {
    header('Location: setup.php');
    exit();
}

if (empty($_SESSION['admin_login_csrf'])) {
    $_SESSION['admin_login_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$username = '';
if (!$tableExists) {
    $message = 'Admin account storage is not installed yet. Apply event_registration.sql, then reload this page.';
} elseif (isset($_GET['expired'])) {
    $message = 'Your admin session expired. Please sign in again.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tableExists && $adminExists) {
    $sessionToken = $_SESSION['admin_login_csrf'] ?? '';
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    $submittedUsername = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $username = $submittedUsername;

    if (!is_string($sessionToken) || !hash_equals($sessionToken, $token)) {
        $message = 'Your sign-in form expired. Reload the page and try again.';
    } elseif ($submittedUsername === '' || $password === '') {
        $message = 'Enter your username and password.';
    } else {
        $stmt = $pdo->prepare('SELECT id, username, password_hash FROM admin_users WHERE username = ? LIMIT 1');
        $stmt->execute([$submittedUsername]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $update = $pdo->prepare('UPDATE admin_users SET password_hash = ? WHERE id = ?');
                $update->execute([$hash, $admin['id']]);
            }

            $update = $pdo->prepare('UPDATE admin_users SET last_login_at = CURRENT_TIMESTAMP WHERE id = ?');
            $update->execute([$admin['id']]);
            establishAdminSession($admin);
            header('Location: view_registrations.php');
            exit();
        }

        $message = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="../assets/css/portal.css?v=5" rel="stylesheet">
</head>

<body class="admin-body">
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card">
                    <div class="card-header text-center py-3">
                        <h1 class="h3 mb-0">Admin sign in</h1>
                    </div>
                    <div class="card-body p-4">
                        <?php if ($message): ?>
                            <div class="alert <?= $tableExists ? 'alert-danger' : 'alert-warning' ?>" role="alert"<?= $tableExists ? ' data-toast="true"' : '' ?>>
                                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($tableExists && $adminExists): ?>
                            <form action="index.php" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_login_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="mb-3">
                                    <label for="username" class="form-label">Username</label>
                                    <input type="text" class="form-control" id="username" name="username" autocomplete="username" required value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" autocomplete="current-password" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100" data-loading-label="Signing in…">Sign in</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tYlHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
    <script src="../assets/js/ui-feedback.js"></script>
</body>

</html>
