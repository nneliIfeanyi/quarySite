<?php
require_once '../includes/admin_auth.php';
requireAdminLogin();

require_once '../includes/db_connect.php';
require_once '../includes/events.php';

if (empty($_SESSION['attendance_csrf'])) {
    $_SESSION['attendance_csrf'] = bin2hex(random_bytes(32));
}

$events = $pdo->query('SELECT * FROM events ORDER BY is_current DESC, start_date DESC, id DESC')->fetchAll();
$currentEvent = getCurrentEvent($pdo);
$selectedEventId = isset($_GET['event_id']) ? (int) $_GET['event_id'] : (int) ($currentEvent['id'] ?? 0);
$selectedEvent = null;
foreach ($events as $event) {
    if ((int) $event['id'] === $selectedEventId) {
        $selectedEvent = $event;
        break;
    }
}

$errors = [];
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    $selectedEventId = isset($_POST['event_id']) ? (int) $_POST['event_id'] : 0;
    $dayId = isset($_POST['day_id']) ? (int) $_POST['day_id'] : 0;
    $registrantId = isset($_POST['registrant_id']) ? (int) $_POST['registrant_id'] : 0;
    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';

    if (!hash_equals($_SESSION['attendance_csrf'], $csrfToken)) {
        $errors[] = 'Your session token was invalid. Reload the page and try again.';
    }
    if (!in_array($action, ['check_in', 'undo'], true)) {
        $errors[] = 'Choose a valid attendance action.';
    }

    $eventStmt = $pdo->prepare('SELECT * FROM events WHERE id = ?');
    $eventStmt->execute([$selectedEventId]);
    $selectedEvent = $eventStmt->fetch();
    if (!$selectedEvent || !isMultiDayEvent($selectedEvent)) {
        $errors[] = 'Attendance can only be recorded for a multi-day event.';
    }

    if (!$errors) {
        $dayStmt = $pdo->prepare('SELECT id FROM event_days WHERE id = ? AND event_id = ?');
        $dayStmt->execute([$dayId, $selectedEventId]);
        if (!$dayStmt->fetch()) {
            $errors[] = 'The selected attendance day does not belong to this event.';
        }
    }
    if (!$errors) {
        $registrantStmt = $pdo->prepare('SELECT id FROM registrants WHERE id = ? AND event_id = ?');
        $registrantStmt->execute([$registrantId, $selectedEventId]);
        if (!$registrantStmt->fetch()) {
            $errors[] = 'The registrant is not registered for this event.';
        }
    }

    if (!$errors) {
        if ($action === 'check_in') {
            $stmt = $pdo->prepare('INSERT IGNORE INTO event_attendance (registrant_id, event_day_id) VALUES (?, ?)');
            $stmt->execute([$registrantId, $dayId]);
            $message = 'Attendance recorded.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM event_attendance WHERE registrant_id = ? AND event_day_id = ?');
            $stmt->execute([$registrantId, $dayId]);
            $message = 'Attendance record removed.';
        }
    }
}

$days = [];
$registrants = [];
$selectedDayId = isset($_POST['day_id']) ? (int) $_POST['day_id'] : (int) ($_GET['day_id'] ?? 0);

if ($selectedEvent && isMultiDayEvent($selectedEvent)) {
    $dayStmt = $pdo->prepare('SELECT * FROM event_days WHERE event_id = ? ORDER BY day_number');
    $dayStmt->execute([$selectedEventId]);
    $days = $dayStmt->fetchAll();

    $hasSelectedDay = false;
    foreach ($days as $day) {
        if ((int) $day['id'] === $selectedDayId) {
            $hasSelectedDay = true;
            break;
        }
    }
    if (!$hasSelectedDay && $days) {
        $selectedDayId = (int) $days[0]['id'];
    }

    if ($selectedDayId > 0) {
        $registrantStmt = $pdo->prepare(
            'SELECT r.id, r.title, r.surname, r.othernames, r.phone, r.registration_tag, ea.id AS attendance_id, ea.checked_in_at
             FROM registrants r
             LEFT JOIN event_attendance ea ON ea.registrant_id = r.id AND ea.event_day_id = ?
             WHERE r.event_id = ?
             ORDER BY r.surname, r.othernames'
        );
        $registrantStmt->execute([$selectedDayId, $selectedEventId]);
        $registrants = $registrantStmt->fetchAll();
    }
}

function escapeAttendance($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/portal.css?v=4" rel="stylesheet">
    <style>
        body { background: #f5f7fb; }
        .attendance-card { border: 0; border-radius: 1rem; box-shadow: 0 .5rem 1.5rem rgba(23, 43, 77, .08); }
    </style>
</head>

<body class="admin-body">
    <?php require_once __DIR__ . '/inc/nav.php'; ?>
    <div class="container-fluid">
        <div class="row">
            <?php require_once __DIR__ . '/inc/sidebar.php'; ?>
            <main class="col-lg-10 ms-sm-auto px-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div><p class="text-uppercase text-primary fw-semibold small mb-1">Event operations</p><h1 class="h3 mb-0">Attendance</h1></div>
                    <a class="btn btn-outline-primary" href="events.php">Manage events</a>
                </div>
                <?php if ($message): ?><div class="alert alert-success" data-toast="true"><?= escapeAttendance($message) ?></div><?php endif; ?>
                <?php foreach ($errors as $error): ?><div class="alert alert-danger" data-toast="true"><?= escapeAttendance($error) ?></div><?php endforeach; ?>

                <div class="card attendance-card mb-4">
                    <div class="card-body">
                        <form class="row g-3 align-items-end" method="GET">
                            <div class="col-md-6">
                                <label class="form-label" for="event_id">Event</label>
                                <select class="form-select" name="event_id" id="event_id" required>
                                    <option value="">Select an event</option>
                                    <?php foreach ($events as $event): ?>
                                        <option value="<?= (int) $event['id'] ?>"<?= (int) $event['id'] === $selectedEventId ? ' selected' : '' ?>>
                                            <?= escapeAttendance($event['name'] . ' (' . $event['event_year'] . ')') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <?php if ($selectedEvent && isMultiDayEvent($selectedEvent) && $days): ?>
                                <div class="col-md-4">
                                    <label class="form-label" for="day_id">Attendance day</label>
                                    <select class="form-select" name="day_id" id="day_id">
                                        <?php foreach ($days as $day): ?>
                                            <option value="<?= (int) $day['id'] ?>"<?= (int) $day['id'] === $selectedDayId ? ' selected' : '' ?>>
                                                <?= escapeAttendance($day['label'] . ' · ' . $day['day_date']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            <?php endif; ?>
                            <div class="col-md-2"><button class="btn btn-primary w-100" type="submit" data-loading-label="Loading…">Load</button></div>
                        </form>
                    </div>
                </div>

                <?php if (!$selectedEvent): ?>
                    <div class="alert alert-info">Select an event to view attendance.</div>
                <?php elseif (!isMultiDayEvent($selectedEvent)): ?>
                    <div class="alert alert-info">Attendance tracking is enabled only for multi-day events.</div>
                <?php elseif (!$days): ?>
                    <div class="alert alert-warning">This multi-day event has no attendance days. Edit and save its dates from Event Management to create the daily schedule.</div>
                <?php else: ?>
                    <div class="card attendance-card">
                        <div class="card-header bg-white py-3"><strong><?= escapeAttendance($selectedEvent['name']) ?></strong> <span class="text-muted">· <?= count($registrants) ?> registrants on this day</span></div>
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead><tr><th>Registrant</th><th>Phone</th><th>RL-Code</th><th>Attendance</th><th class="text-end">Action</th></tr></thead>
                                <tbody>
                                    <?php foreach ($registrants as $registrant): ?>
                                        <tr>
                                            <td><?= escapeAttendance(trim($registrant['title'] . ' ' . $registrant['surname'] . ' ' . $registrant['othernames'])) ?></td>
                                            <td><?= escapeAttendance($registrant['phone']) ?></td>
                                            <td><?= escapeAttendance($registrant['registration_tag']) ?></td>
                                            <td><?php if ($registrant['attendance_id']): ?><span class="badge text-bg-success">Checked in</span><small class="d-block text-muted"><?= escapeAttendance($registrant['checked_in_at']) ?></small><?php else: ?><span class="badge text-bg-light">Not checked in</span><?php endif; ?></td>
                                            <td class="text-end">
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="csrf_token" value="<?= escapeAttendance($_SESSION['attendance_csrf']) ?>">
                                                    <input type="hidden" name="event_id" value="<?= $selectedEventId ?>">
                                                    <input type="hidden" name="day_id" value="<?= $selectedDayId ?>">
                                                    <input type="hidden" name="registrant_id" value="<?= (int) $registrant['id'] ?>">
                                                    <input type="hidden" name="action" value="<?= $registrant['attendance_id'] ? 'undo' : 'check_in' ?>">
                                                    <button class="btn btn-sm <?= $registrant['attendance_id'] ? 'btn-outline-secondary' : 'btn-success' ?>" type="submit" data-loading-label="<?= $registrant['attendance_id'] ? 'Updating…' : 'Checking in…' ?>"><?= $registrant['attendance_id'] ? 'Undo' : 'Check in' ?></button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (!$registrants): ?><tr><td colspan="5" class="text-center text-muted py-4">No registrations for this event yet.</td></tr><?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
