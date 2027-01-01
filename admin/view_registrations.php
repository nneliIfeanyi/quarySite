<?php
require_once '../includes/admin_auth.php';
requireAdminLogin();
try {
    require_once '../includes/db_connect.php';
    $databaseReady = true;
} catch (RuntimeException $e) {
    $databaseReady = false;
}
require_once '../includes/config.php';
$schemaReady = false;
$events = [];
$registrants = [];
$selectedEventId = isset($_GET['event_id']) ? (int) $_GET['event_id'] : 0;
if ($databaseReady) {
    try {
        $schemaCheck = $pdo->query("SHOW TABLES LIKE 'events'");
        $schemaReady = (bool) $schemaCheck->fetchColumn();
        if ($schemaReady) {
            $events = $pdo->query('SELECT id, name, event_year FROM events ORDER BY is_current DESC, start_date DESC, id DESC')->fetchAll();
            if ($selectedEventId > 0) {
                $stmt = $pdo->prepare('SELECT * FROM registrants WHERE event_id = ? ORDER BY id DESC');
                $stmt->execute([$selectedEventId]);
            } else {
                $stmt = $pdo->query('SELECT * FROM registrants ORDER BY id DESC');
            }
            $registrants = $stmt->fetchAll();
        }
    } catch (PDOException $e) {
        error_log('Unable to load registrations dashboard: ' . $e->getMessage());
        $schemaReady = false;
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link href="../assets/css/portal.css?v=4" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.1.6/css/dataTables.bootstrap5.css" rel="stylesheet">
    <style>
        /* Sidebar styles */
        .sidebar {
            min-height: 100vh;
        }

        .sidebar .nav-link {
            color: #495057;
        }

        .sidebar .nav-link.active {
            background-color: #e9ecef;
            border-radius: 6px;
            font-weight: 600;
        }

        .content-area {
            padding-top: 1rem;
            padding-bottom: 3rem;
        }

        @media (max-width: 767.98px) {
            .sidebar {
                min-height: auto;
            }
        }
    </style>
</head>

<body class="admin-body">
    <?php require_once __DIR__ . '/inc/nav.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <?php require_once __DIR__ . '/inc/sidebar.php'; ?>

            <!-- Main content -->
            <main class="col-lg-10 ms-sm-auto px-4 content-area">
                <!-- breadcrumb and title -->
                <div class="d-flex justify-content-between align-items-center mt-3 mb-3">
                    <div>
                        <h2 class="h4 mb-0">Registrations</h2>
                        <nav aria-label="breadcrumb">
                            <ol class="breadcrumb mb-0">
                                <li class="breadcrumb-item"><a href="index.php">Dashboard</a></li>
                                <li class="breadcrumb-item active" aria-current="page">Registrations</li>
                            </ol>
                        </nav>
                    </div>
                </div>
                <!-- end breadcrumb and title -->
                <!-- success and error messages -->
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert" data-toast="true">
                        <?= htmlspecialchars($_SESSION['success_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['success_message']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert" data-toast="true">
                        <?= htmlspecialchars($_SESSION['error_message']) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['error_message']); ?>
                <?php endif; ?>
                <!-- end messages -->
                <?php if (!$databaseReady): ?>
                    <div class="alert alert-danger" role="alert">
                        The admin dashboard cannot load because the database connection is not configured.
                        Set <code>DB_USER</code> and <code>DB_PASSWORD</code> in the project <code>.env</code> file, then apply
                        <code>event_registration.sql</code> to the configured database.
                    </div>
                <?php elseif (!$schemaReady): ?>
                    <div class="alert alert-warning">Run the event-management migration in <code>event_registration.sql</code> before using event filters.</div>
                <?php else: ?>
                    <div class="card shadow-sm mb-3"><div class="card-body">
                        <form method="GET" class="row g-3 align-items-end">
                            <div class="col-md-6">
                                <label for="event_id" class="form-label">Filter registrations by event</label>
                                <select class="form-select" id="event_id" name="event_id">
                                    <option value="0">All registrations</option>
                                    <?php foreach ($events as $event): ?>
                                        <option value="<?= (int) $event['id'] ?>"<?= (int) $event['id'] === $selectedEventId ? ' selected' : '' ?>><?= htmlspecialchars($event['name'] . ' (' . $event['event_year'] . ')') ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2"><button class="btn btn-primary w-100" type="submit" data-loading-label="Filtering…">Apply filter</button></div>
                            <div class="col-md-4 text-md-end"><a class="btn btn-outline-primary" href="events.php">Manage events</a></div>
                        </form>
                    </div></div>
                    <div class="card shadow-sm"><div class="card-body"><div class="table-responsive">
                        <table id="registrantsTable" class="table table-hover align-middle">
                            <thead class="table-light"><tr><th>#</th><th>Full Name</th><th>Phone</th><th>RL-Code</th><th>Year</th><th class="text-end">Actions</th></tr></thead>
                            <tbody>
                                <?php $i = 1; foreach ($registrants as $registrant): ?>
                                    <tr>
                                        <td><?= $i++ ?></td>
                                        <td><?= htmlspecialchars(trim($registrant['title'] . ' ' . $registrant['surname'] . ' ' . $registrant['othernames'])) ?></td>
                                        <td><?= htmlspecialchars($registrant['phone'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($registrant['registration_tag'] ?? '') ?></td>
                                        <td><?= htmlspecialchars($registrant['year']) ?></td>
                                        <td class="text-end"><div class="btn-group" role="group" aria-label="Actions">
                                            <a href="profile.php?id=<?= (int) $registrant['id'] ?>" class="btn btn-sm btn-outline-primary">View</a>
                                            <button type="button" class="btn btn-sm btn-outline-danger btn-delete" data-id="<?= (int) $registrant['id'] ?>" data-name="<?= htmlspecialchars(trim($registrant['title'] . ' ' . $registrant['surname'] . ' ' . $registrant['othernames']), ENT_QUOTES, 'UTF-8') ?>">Delete</button>
                                        </div></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div></div></div>
                <?php endif; ?>
            </main>

            <?php require_once __DIR__ . '/inc/footer.php'; ?>

            <!-- Delete confirmation modal -->
            <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-labelledby="confirmDeleteLabel" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <form method="POST" action="delete_registration.php">
                            <div class="modal-header">
                                <h5 class="modal-title" id="confirmDeleteLabel">Confirm Deletion</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <p>Are you sure you want to delete <strong id="deleteRegistrantName"></strong>?</p>
                                <input type="hidden" name="id" id="deleteRegistrantId" value="">
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                <button type="submit" class="btn btn-danger" data-loading-label="Deleting…">Yes, Delete</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
            <script src="https://code.jquery.com/jquery-3.7.0.js"></script>
            <script src="https://cdn.datatables.net/2.1.6/js/dataTables.js"></script>
            <script src="https://cdn.datatables.net/2.1.6/js/dataTables.bootstrap5.js"></script>
            <script>
                $(document).ready(function() {
                    $('#registrantsTable').DataTable({
                        responsive: true,
                        pageLength: 10,
                        lengthMenu: [5, 10, 25, 50, 100]
                    });
                    // attendance table if present
                    if ($('#attendanceTable').length) {
                        $('#attendanceTable').DataTable({
                            responsive: true,
                            pageLength: 10,
                            lengthMenu: [5, 10, 25, 50, 100]
                        });
                    }

                    // Delete modal handling
                    var confirmDeleteModal = new bootstrap.Modal(document.getElementById('confirmDeleteModal'));

                    $(document).on('click', '.btn-delete', function() {
                        var id = $(this).data('id');
                        var name = $(this).data('name');
                        $('#deleteRegistrantId').val(id);
                        $('#deleteRegistrantName').text(name);
                        confirmDeleteModal.show();
                    });
                });
            </script>
</body>

</html>