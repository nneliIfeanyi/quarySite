<?php
require_once '../includes/admin_auth.php';
requireAdminLogin();

$checks = [];
$pdo = null;

try {
    require_once '../includes/db_connect.php';
    $pdo->query('SELECT 1');
    $checks[] = ['label' => 'Database connection', 'ok' => true, 'detail' => 'PHP successfully connected to MySQL.'];

    $requiredTables = ['registrants', 'attendance', 'event_settings', 'events', 'event_days', 'event_attendance', 'admin_users'];
    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
    );

    foreach ($requiredTables as $table) {
        $stmt->execute([$table]);
        $exists = (int) $stmt->fetchColumn() === 1;
        $checks[] = [
            'label' => $table . ' table',
            'ok' => $exists,
            'detail' => $exists ? 'Available.' : 'Missing. Apply event_registration.sql to the configured database.'
        ];
    }

    $stmt = $pdo->query('SELECT COUNT(*) FROM event_settings WHERE id = 1');
    $settingsExist = (int) $stmt->fetchColumn() === 1;
    $checks[] = [
        'label' => 'Event settings',
        'ok' => $settingsExist,
        'detail' => $settingsExist ? 'Initial event settings are configured.' : 'No settings row found. Apply event_registration.sql.'
    ];

    $stmt = $pdo->query("SELECT COUNT(*) FROM events WHERE is_current = 1 AND status = 'open'");
    $currentEventExists = (int) $stmt->fetchColumn() === 1;
    $checks[] = [
        'label' => 'Current registration event',
        'ok' => $currentEventExists,
        'detail' => $currentEventExists ? 'One current event is open.' : 'Select one open event from Event Management.'
    ];
} catch (RuntimeException $e) {
    $checks[] = [
        'label' => 'Database connection',
        'ok' => false,
        'detail' => 'Could not connect. Check DB_HOST, DB_NAME, DB_USER, and DB_PASSWORD in the PHP/Apache environment.'
    ];
} catch (PDOException $e) {
    error_log('Health check query failed: ' . $e->getMessage());
    $checks[] = [
        'label' => 'Database/schema check',
        'ok' => false,
        'detail' => 'A database check failed. Verify the schema is up to date; details were written to the PHP error log.'
    ];
}

$allHealthy = !empty($checks);
foreach ($checks as $check) {
    if (!$check['ok']) {
        $allHealthy = false;
        break;
    }
}

function escapeHealthText($value)
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Health</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/portal.css?v=4" rel="stylesheet">
</head>

<body class="admin-body">
    <?php require_once __DIR__ . '/inc/nav.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <?php require_once __DIR__ . '/inc/sidebar.php'; ?>
            <main class="col-lg-10 ms-sm-auto px-4 py-4">
                <h1 class="h4 mb-3">System Health</h1>
                <div class="alert <?= $allHealthy ? 'alert-success' : 'alert-warning' ?>" role="status">
                    <?= $allHealthy ? 'All checks passed.' : 'One or more checks need attention.' ?>
                </div>
                <div class="list-group">
                    <?php foreach ($checks as $check): ?>
                        <div class="list-group-item d-flex flex-column flex-md-row justify-content-between gap-2">
                            <strong><?= escapeHealthText($check['label']) ?></strong>
                            <span class="<?= $check['ok'] ? 'text-success' : 'text-danger' ?>">
                                <?= escapeHealthText($check['detail']) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
