<?php
require_once '../includes/admin_auth.php';
requireAdminLogin();

require_once '../includes/db_connect.php';
require_once '../includes/events.php';

if (empty($_SESSION['events_csrf'])) {
    $_SESSION['events_csrf'] = bin2hex(random_bytes(32));
}

$errors = [];
$message = isset($_GET['saved']) ? 'Event saved.' : (isset($_GET['activated']) ? 'Current event updated.' : '');
$formEvent = [
    'id' => '',
    'name' => '',
    'event_year' => date('Y'),
    'theme' => '',
    'description' => '',
    'venue' => '',
    'start_date' => '',
    'end_date' => '',
    'registration_open' => '',
    'registration_close' => '',
    'status' => 'draft'
];

function eventPostValue($key)
{
    $value = $_POST[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

$editId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
if ($editId > 0) {
    $stmt = $pdo->prepare('SELECT * FROM events WHERE id = ?');
    $stmt->execute([$editId]);
    $existingEvent = $stmt->fetch();
    if ($existingEvent) {
        $formEvent = $existingEvent;
    } else {
        $errors[] = 'The requested event does not exist.';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) && is_string($_POST['csrf_token']) ? $_POST['csrf_token'] : '';
    if (!hash_equals($_SESSION['events_csrf'], $token)) {
        $errors[] = 'Your session token was invalid. Reload the page and try again.';
    }

    $action = isset($_POST['action']) && is_string($_POST['action']) ? $_POST['action'] : '';
    $eventId = isset($_POST['event_id']) && is_scalar($_POST['event_id']) ? (int) $_POST['event_id'] : 0;

    if (!$errors && $action === 'activate') {
        $stmt = $pdo->prepare("SELECT id FROM events WHERE id = ? AND status <> 'archived'");
        $stmt->execute([$eventId]);
        if (!$stmt->fetch()) {
            $errors[] = 'Only an existing, non-archived event can be selected as current.';
        } else {
            $pdo->beginTransaction();
            $pdo->exec('UPDATE events SET is_current = 0');
            $stmt = $pdo->prepare("UPDATE events SET status = 'open', is_current = 1 WHERE id = ?");
            $stmt->execute([$eventId]);
            $pdo->commit();
            header('Location: events.php?activated=1');
            exit();
        }
    } elseif (!$errors && $action === 'archive') {
        $stmt = $pdo->prepare("UPDATE events SET status = 'archived', is_current = 0 WHERE id = ?");
        $stmt->execute([$eventId]);
        header('Location: events.php?saved=1');
        exit();
    } elseif (!$errors && $action === 'delete') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM registrants WHERE event_id = ?');
        $stmt->execute([$eventId]);
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'This event has registrations and cannot be deleted. Archive it instead.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM events WHERE id = ?');
            $stmt->execute([$eventId]);
            header('Location: events.php?saved=1');
            exit();
        }
    } elseif (!$errors && in_array($action, ['create', 'save'], true)) {
        $formEvent = [
            'id' => $eventId ?: '',
            'name' => eventPostValue('name'),
            'event_year' => eventPostValue('event_year'),
            'theme' => eventPostValue('theme'),
            'description' => eventPostValue('description'),
            'venue' => eventPostValue('venue'),
            'start_date' => eventPostValue('start_date'),
            'end_date' => eventPostValue('end_date'),
            'registration_open' => eventPostValue('registration_open'),
            'registration_close' => eventPostValue('registration_close'),
            'status' => eventPostValue('status') ?: 'draft'
        ];

        if ($formEvent['name'] === '' || strlen($formEvent['name']) > 255) {
            $errors[] = 'Event name is required and must be 255 characters or fewer.';
        }
        if (strlen($formEvent['theme']) > 255 || strlen($formEvent['venue']) > 255) {
            $errors[] = 'Theme and venue must be 255 characters or fewer.';
        }
        if (!preg_match('/^\d{4}$/', $formEvent['event_year'])) {
            $errors[] = 'Enter a valid four-digit event year.';
        }
        if (!in_array($formEvent['status'], ['draft', 'open', 'closed', 'archived'], true)) {
            $errors[] = 'Choose a valid event status.';
        }
        $start = DateTime::createFromFormat('!Y-m-d', $formEvent['start_date']);
        $end = DateTime::createFromFormat('!Y-m-d', $formEvent['end_date']);
        if (!$start || $start->format('Y-m-d') !== $formEvent['start_date'] || !$end || $end->format('Y-m-d') !== $formEvent['end_date']) {
            $errors[] = 'Valid event start and end dates are required.';
        } elseif ($end < $start) {
            $errors[] = 'Event end date must be on or after the start date.';
        }
        foreach (['registration_open', 'registration_close'] as $dateField) {
            if ($formEvent[$dateField] !== '') {
                $date = DateTime::createFromFormat('!Y-m-d', $formEvent[$dateField]);
                if (!$date || $date->format('Y-m-d') !== $formEvent[$dateField]) {
                    $errors[] = 'Registration dates must be valid calendar dates.';
                    break;
                }
            }
        }
        if (
            $formEvent['registration_open'] !== ''
            && $formEvent['registration_close'] !== ''
            && $formEvent['registration_close'] < $formEvent['registration_open']
        ) {
            $errors[] = 'Registration closing date must be on or after its opening date.';
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                if ($action === 'save') {
                    $stmt = $pdo->prepare('SELECT is_current, start_date, end_date FROM events WHERE id = ?');
                    $stmt->execute([$eventId]);
                    $previousEvent = $stmt->fetch();
                    if (!$previousEvent) {
                        throw new RuntimeException('The event being edited no longer exists.');
                    }
                    $wasCurrent = (int) $previousEvent['is_current'];
                    $stmt = $pdo->prepare('SELECT COUNT(*) FROM event_attendance ea JOIN event_days d ON d.id = ea.event_day_id WHERE d.event_id = ?');
                    $stmt->execute([$eventId]);
                    $hasExistingAttendance = (int) $stmt->fetchColumn() > 0;
                    if (
                        $hasExistingAttendance
                        && ($previousEvent['start_date'] !== $formEvent['start_date'] || $previousEvent['end_date'] !== $formEvent['end_date'])
                    ) {
                        throw new RuntimeException('The event dates cannot change after attendance has been recorded.');
                    }

                    $stmt = $pdo->prepare(
                        'UPDATE events SET name = ?, event_year = ?, theme = ?, description = ?, venue = ?, start_date = ?, end_date = ?, registration_open = ?, registration_close = ?, status = ?, is_current = ? WHERE id = ?'
                    );
                    $stmt->execute([
                        $formEvent['name'],
                        $formEvent['event_year'],
                        $formEvent['theme'],
                        $formEvent['description'],
                        $formEvent['venue'],
                        $formEvent['start_date'],
                        $formEvent['end_date'],
                        $formEvent['registration_open'] ?: null,
                        $formEvent['registration_close'] ?: null,
                        $formEvent['status'],
                        ($wasCurrent && $formEvent['status'] === 'open') ? 1 : 0,
                        $eventId
                    ]);
                    $targetEventId = $eventId;
                } else {
                    $isCurrent = $formEvent['status'] === 'open' ? 1 : 0;
                    if ($isCurrent) {
                        $pdo->exec('UPDATE events SET is_current = 0');
                    }
                    $stmt = $pdo->prepare(
                        'INSERT INTO events (name, event_year, theme, description, venue, start_date, end_date, registration_open, registration_close, status, is_current) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $formEvent['name'],
                        $formEvent['event_year'],
                        $formEvent['theme'],
                        $formEvent['description'],
                        $formEvent['venue'],
                        $formEvent['start_date'],
                        $formEvent['end_date'],
                        $formEvent['registration_open'] ?: null,
                        $formEvent['registration_close'] ?: null,
                        $formEvent['status'],
                        $isCurrent
                    ]);
                    $targetEventId = (int) $pdo->lastInsertId();
                }

                $stmt = $pdo->prepare('SELECT COUNT(*) FROM event_attendance ea JOIN event_days d ON d.id = ea.event_day_id WHERE d.event_id = ?');
                $stmt->execute([$targetEventId]);
                $hasAttendance = (int) $stmt->fetchColumn() > 0;
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM event_days WHERE event_id = ?');
                $stmt->execute([$targetEventId]);
                $hasDays = (int) $stmt->fetchColumn() > 0;

                if (!$hasAttendance) {
                    $stmt = $pdo->prepare('DELETE FROM event_days WHERE event_id = ?');
                    $stmt->execute([$targetEventId]);
                    if ($end > $start) {
                        createEventDays($pdo, $targetEventId, $formEvent['start_date'], $formEvent['end_date']);
                    }
                } elseif (!$hasDays) {
                    throw new RuntimeException('Attendance exists but the event schedule is missing. Contact support before changing this event.');
                }

                $pdo->commit();
                header('Location: events.php?saved=1');
                exit();
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                throw $e;
            } catch (RuntimeException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $errors[] = $e->getMessage();
            }
        }
    }
}

$events = $pdo->query(
    'SELECT e.*, (SELECT COUNT(*) FROM registrants r WHERE r.event_id = e.id) AS registrant_count, (SELECT COUNT(*) FROM event_days d WHERE d.event_id = e.id) AS day_count FROM events e ORDER BY e.is_current DESC, e.start_date DESC, e.id DESC'
)->fetchAll();
$totalRegistrants = array_sum(array_map(function ($event) {
    return (int) $event['registrant_count'];
}, $events));
$currentEventName = 'No current event';
foreach ($events as $event) {
    if ($event['is_current']) {
        $currentEventName = $event['name'];
        break;
    }
}

function escapeEventValue($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/css/portal.css?v=4" rel="stylesheet">
    <style>
        body { background: #f5f7fb; }
        .event-shell { max-width: 1440px; }
        .event-card { border: 0; border-radius: 1rem; box-shadow: 0 0.5rem 1.5rem rgba(23, 43, 77, .08); }
        .event-card .card-header { background: #fff; border-bottom-color: #edf0f5; }
    </style>
</head>

<body class="admin-body">
    <?php require_once __DIR__ . '/inc/nav.php'; ?>
    <div class="container-fluid event-shell">
        <div class="row">
            <?php require_once __DIR__ . '/inc/sidebar.php'; ?>
            <main class="col-lg-10 ms-sm-auto px-4 py-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                    <div>
                        <p class="text-uppercase text-primary fw-semibold small mb-1">Administration</p>
                        <h1 class="h3 mb-1">Event management</h1>
                        <p class="text-muted mb-0">Manage events and choose which one is currently accepting registrations. Opening an event makes it the public event.</p>
                    </div>
                    <a class="btn btn-outline-primary" href="attendance.php">Manage attendance</a>
                </div>

                <?php if ($message): ?><div class="alert alert-success" data-toast="true"><?= escapeEventValue($message) ?></div><?php endif; ?>
                <?php foreach ($errors as $error): ?><div class="alert alert-danger" data-toast="true"><?= escapeEventValue($error) ?></div><?php endforeach; ?>

                <div class="row g-3 mb-4">
                    <div class="col-md-4"><div class="admin-stat"><div class="admin-stat-label">Current event</div><div class="admin-stat-value fs-5"><?= escapeEventValue($currentEventName) ?></div></div></div>
                    <div class="col-md-4"><div class="admin-stat"><div class="admin-stat-label">Events managed</div><div class="admin-stat-value"><?= count($events) ?></div></div></div>
                    <div class="col-md-4"><div class="admin-stat"><div class="admin-stat-label">Total registrations</div><div class="admin-stat-value"><?= $totalRegistrants ?></div></div></div>
                </div>

                <div class="card event-card mb-4">
                    <div class="card-header py-3">
                        <h2 class="h5 mb-0"><?= $formEvent['id'] ? 'Edit event' : 'Create event' ?></h2>
                        <p class="small text-muted mb-0 mt-1"><?= $formEvent['id'] ? 'Event ID #' . (int) $formEvent['id'] : 'An event ID is assigned automatically when you save.' ?></p>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="events.php<?= $formEvent['id'] ? '?edit=' . (int) $formEvent['id'] : '' ?>">
                            <input type="hidden" name="csrf_token" value="<?= escapeEventValue($_SESSION['events_csrf']) ?>">
                            <input type="hidden" name="event_id" value="<?= (int) $formEvent['id'] ?>">
                            <input type="hidden" name="action" value="<?= $formEvent['id'] ? 'save' : 'create' ?>">
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="name">Event name</label><input class="form-control" id="name" name="name" maxlength="255" required value="<?= escapeEventValue($formEvent['name']) ?>"></div>
                                <div class="col-md-3"><label class="form-label" for="event_year">Year</label><input class="form-control" id="event_year" name="event_year" inputmode="numeric" pattern="\d{4}" maxlength="4" required value="<?= escapeEventValue($formEvent['event_year']) ?>"></div>
                                <div class="col-md-6"><label class="form-label" for="theme">Theme</label><input class="form-control" id="theme" name="theme" maxlength="255" value="<?= escapeEventValue($formEvent['theme']) ?>"></div>
                                <div class="col-md-6"><label class="form-label" for="venue">Venue</label><input class="form-control" id="venue" name="venue" maxlength="255" value="<?= escapeEventValue($formEvent['venue']) ?>"></div>
                                <div class="col-md-6"><label class="form-label" for="description">Description</label><textarea class="form-control" id="description" name="description" rows="2"><?= escapeEventValue($formEvent['description']) ?></textarea></div>
                                <div class="col-md-3"><label class="form-label" for="start_date">Start date</label><input class="form-control" type="date" id="start_date" name="start_date" required value="<?= escapeEventValue($formEvent['start_date']) ?>"></div>
                                <div class="col-md-3"><label class="form-label" for="end_date">End date</label><input class="form-control" type="date" id="end_date" name="end_date" required value="<?= escapeEventValue($formEvent['end_date']) ?>"></div>
                                <div class="col-md-3"><label class="form-label" for="registration_open">Registration opens</label><input class="form-control" type="date" id="registration_open" name="registration_open" value="<?= escapeEventValue($formEvent['registration_open']) ?>"></div>
                                <div class="col-md-3"><label class="form-label" for="registration_close">Registration closes</label><input class="form-control" type="date" id="registration_close" name="registration_close" value="<?= escapeEventValue($formEvent['registration_close']) ?>"></div>
                                <div class="col-md-3"><label class="form-label" for="status">Status</label><select class="form-select" id="status" name="status"><?php foreach (['draft', 'open', 'closed', 'archived'] as $status): ?><option value="<?= $status ?>"<?= $formEvent['status'] === $status ? ' selected' : '' ?>><?= ucfirst($status) ?></option><?php endforeach; ?></select></div>
                            </div>
                            <div class="d-flex gap-2 mt-4">
                                <button class="btn btn-primary px-4" type="submit" data-loading-label="<?= $formEvent['id'] ? 'Saving…' : 'Creating…' ?>"><?= $formEvent['id'] ? 'Save changes' : 'Create event' ?></button>
                                <?php if ($formEvent['id']): ?><a href="events.php" class="btn btn-light">Cancel</a><?php endif; ?>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="card event-card">
                    <div class="card-header py-3"><h2 class="h5 mb-0">Events</h2></div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead><tr><th>Event</th><th>Dates</th><th>Status</th><th>Registrants</th><th>Attendance</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($events as $event): ?>
                                    <tr>
                                        <td><strong><?= escapeEventValue($event['name']) ?></strong><div class="small text-muted">Event ID #<?= (int) $event['id'] ?> · <?= escapeEventValue($event['event_year']) ?><?= $event['is_current'] ? ' · Current' : '' ?></div></td>
                                        <td><?= escapeEventValue($event['start_date'] ?: 'Dates not set') ?><?= $event['end_date'] && $event['end_date'] !== $event['start_date'] ? ' – ' . escapeEventValue($event['end_date']) : '' ?></td>
                                        <td><span class="badge text-bg-<?= $event['status'] === 'open' ? 'success' : ($event['status'] === 'archived' ? 'secondary' : 'warning') ?>"><?= escapeEventValue(ucfirst($event['status'])) ?></span></td>
                                        <td><?= (int) $event['registrant_count'] ?></td>
                                        <td><?= (int) $event['day_count'] ?> days</td>
                                        <td class="text-end">
                                            <div class="d-flex flex-wrap justify-content-end gap-2">
                                                <a class="btn btn-sm btn-outline-primary" href="events.php?edit=<?= (int) $event['id'] ?>">Edit</a>
                                                <?php if (!$event['is_current'] && $event['status'] !== 'archived'): ?>
                                                    <form method="POST"><input type="hidden" name="csrf_token" value="<?= escapeEventValue($_SESSION['events_csrf']) ?>"><input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>"><input type="hidden" name="action" value="activate"><button class="btn btn-sm btn-success" type="submit" data-loading-label="Updating…">Set current</button></form>
                                                <?php endif; ?>
                                                <?php if ($event['status'] !== 'archived'): ?>
                                                    <form method="POST"><input type="hidden" name="csrf_token" value="<?= escapeEventValue($_SESSION['events_csrf']) ?>"><input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>"><input type="hidden" name="action" value="archive"><button class="btn btn-sm btn-outline-secondary" type="submit" data-loading-label="Archiving…">Archive</button></form>
                                                <?php endif; ?>
                                                <?php if ((int) $event['registrant_count'] === 0): ?>
                                                    <form method="POST" onsubmit="return confirm('Permanently delete this event?')"><input type="hidden" name="csrf_token" value="<?= escapeEventValue($_SESSION['events_csrf']) ?>"><input type="hidden" name="event_id" value="<?= (int) $event['id'] ?>"><input type="hidden" name="action" value="delete"><button class="btn btn-sm btn-outline-danger" type="submit" data-loading-label="Deleting…">Delete</button></form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (!$events): ?><tr><td colspan="6" class="text-center text-muted py-4">No events yet.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </main>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
