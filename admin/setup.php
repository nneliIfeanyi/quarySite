<?php
require_once '../includes/admin_auth.php';
require_once '../includes/db_connect.php';

startAdminSession();

$setupKey = getenv('ADMIN_SETUP_KEY') ?: '';
$csrf = $_SESSION['admin_setup_csrf'] ?? '';
if ($csrf === '') {
    $csrf = bin2hex(random_bytes(32));
    $_SESSION['admin_setup_csrf'] = $csrf;
}

$tableCheck = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'admin_users'");
$tableExists = (int) $tableCheck->fetchColumn() === 1;
$errors = [];
$username = '';
$setupEnabled = strlen($setupKey) >= 32;

if (!$tableExists) {
    $errors[] = 'Admin account storage is missing. Apply event_registration.sql before setting up the first admin.';
} elseif ((int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() > 0) {
    header('Location: index.php');
    exit();
} elseif (!$setupEnabled) {
    $errors[] = 'Set ADMIN_SETUP_KEY in the project .env file to a random value of at least 32 characters before continuing.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tableExists && $setupEnabled) {
    $sessionToken = $_SESSION['admin_setup_csrf'] ?? '';
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    $postedSetupKey = isset($_POST['setup_key']) && is_string($_POST['setup_key']) ? $_POST['setup_key'] : '';
    $username = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $passwordConfirm = isset($_POST['password_confirm']) && is_string($_POST['password_confirm']) ? $_POST['password_confirm'] : '';

    if (!is_string($sessionToken) || !hash_equals($sessionToken, $token)) {
        $errors[] = 'Your setup form expired. Reload the page and try again.';
    }
    if (!hash_equals($setupKey, $postedSetupKey)) {
        $errors[] = 'The setup key is invalid.';
    }
    if (!preg_match('/^[A-Za-z0-9._@-]{3,64}$/', $username)) {
        $errors[] = 'Username must be 3–64 letters, numbers, dots, underscores, @ signs, or hyphens.';
    }
    if (strlen($password) < 12 || strlen($password) > 72) {
        $errors[] = 'Choose a password between 12 and 72 characters.';
    }
    if ($password !== $passwordConfirm) {
        $errors[] = 'The password confirmation does not match.';
    }

    if (!$errors) {
        $lock = $pdo->prepare("SELECT GET_LOCK('quarysite_admin_initial_setup', 5)");
        $lock->execute();

        if ((int) $lock->fetchColumn() !== 1) {
            $errors[] = 'First-admin setup is busy. Wait a moment and try again.';
        } else {
            $createdAdmin = null;
            try {
                if ((int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() > 0) {
                    $errors[] = 'An admin account has already been created. Use the sign-in page.';
                } else {
                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare('INSERT INTO admin_users (username, password_hash) VALUES (?, ?)');
                    $stmt->execute([$username, $passwordHash]);
                    $createdAdmin = ['id' => (int) $pdo->lastInsertId(), 'username' => $username];
                }
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    $errors[] = 'That username is already in use.';
                } else {
                    throw $e;
                }
            } finally {
                $pdo->query("SELECT RELEASE_LOCK('quarysite_admin_initial_setup')");
            }

            if ($createdAdmin) {
                establishAdminSession($createdAdmin);
                header('Location: view_registrations.php');
                exit();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set Up Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="../assets/css/portal.css?v=5" rel="stylesheet">
</head>

<body class="admin-body">
    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-7 col-lg-6">
                <div class="card">
                    <div class="card-header py-3">
                        <h1 class="h3 mb-1">Set up the first admin</h1>
                        <p class="text-muted small mb-0">Credentials are stored in the database with a password hash.</p>
                    </div>
                    <div class="card-body p-4">
                        <?php foreach ($errors as $error): ?>
                            <div class="alert alert-<?= $tableExists && $setupEnabled ? 'danger' : 'warning' ?>" role="alert">
                                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($tableExists && $setupEnabled && (int) $pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn() === 0): ?>
                            <form method="POST" action="setup.php">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['admin_setup_csrf'], ENT_QUOTES, 'UTF-8') ?>">
                                <div class="mb-3">
                                    <label for="setup_key" class="form-label">One-time setup key</label>
                                    <input type="password" class="form-control" id="setup_key" name="setup_key" autocomplete="off" required>
                                </div>
                                <div class="mb-3">
                                    <label for="username" class="form-label">Admin username</label>
                                    <input type="text" class="form-control" id="username" name="username" minlength="3" maxlength="64" autocomplete="username" required value="<?= htmlspecialchars($username, ENT_QUOTES, 'UTF-8') ?>">
                                </div>
                                <div class="mb-3">
                                    <label for="password" class="form-label">Password</label>
                                    <input type="password" class="form-control" id="password" name="password" minlength="12" maxlength="72" autocomplete="new-password" required>
                                    <div class="form-text">Use 12–72 characters.</div>
                                </div>
                                <div class="mb-4">
                                    <label for="password_confirm" class="form-label">Confirm password</label>
                                    <input type="password" class="form-control" id="password_confirm" name="password_confirm" minlength="12" maxlength="72" autocomplete="new-password" required>
                                </div>
                                <button type="submit" class="btn btn-primary w-100" data-loading-label="Creating admin…">Create admin account</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>

</html>
