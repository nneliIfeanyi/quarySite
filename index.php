<?php
session_start();
require_once 'includes/db_connect.php';
require_once 'includes/config.php';
require_once 'includes/events.php';
require_once 'includes/flash.php';
$currentEvent = getCurrentEvent($pdo);
$registrationAvailable = eventAcceptsRegistrations($currentEvent);
$visibleFlashTypes = ['success', 'error', 'danger', 'warning', 'info'];
$hasRegistrationFlashes = !empty(array_intersect($visibleFlashTypes, array_keys($_SESSION['flash'] ?? [])));
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Revival Labourers</title>
	<link rel="stylesheet" href="./assets/vendor/bootstrap/css/bootstrap.min.css">
	<link rel="stylesheet" href="./assets/css/main.css">
	<link rel="stylesheet" href="./assets/css/animation.css">
	<link rel="stylesheet" href="./assets/css/portal.css?v=6">
</head>

<body class="registration-page">
	<!-- Nav -->
	<nav class="navbar navbar-expand-lg navbar-light public-navbar">
		<div class="container">
			<a href="<?= htmlspecialchars(URLROOT, ENT_QUOTES, 'UTF-8') ?>" class="navbar-brand public-brand">
				<img src="./assets/img/logo.jpg" width="42" height="42" alt="">
				<span class="public-brand-copy">
					<strong>Revival Labourers</strong>
					<small>Event registration</small>
				</span>
			</a>
			<button type="button" class="navbar-toggler public-menu-toggle" data-bs-toggle="collapse" data-bs-target="#navbarNav"
				aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation menu">
				<span class="navbar-toggler-icon"></span>
			</button>
			<div class="collapse navbar-collapse" id="navbarNav">
				<ul class="navbar-nav ms-lg-auto align-items-lg-center">
					<li class="nav-item">
						<a href="<?= htmlspecialchars(URLROOT, ENT_QUOTES, 'UTF-8') ?>" class="nav-link">
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7M5 9v12h14V9M9 21v-7h6v7" /></svg>
							<span>Home</span>
						</a>
					</li>
					<li class="nav-item">
						<a href="<?= htmlspecialchars(URLROOT, ENT_QUOTES, 'UTF-8') ?>/contact" class="nav-link">
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z" /></svg>
							<span>Contact</span>
						</a>
					</li>
					<li class="nav-item">
						<a href="admin/" class="nav-link public-nav-admin">
							<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z" /><path d="m9 12 2 2 4-4" /></svg>
							<span>Admin</span>
						</a>
					</li>
				</ul>
			</div>
		</div>
	</nav>
	<!-- Main -->
	<main class="d-flex align-items-start justify-content-center py-2 py-lg-3">
		<div class="container">
			<!-- Flash Messages -->
			<?php if ($hasRegistrationFlashes): ?>
				<div class="row justify-content-center mb-3">
					<div class="col-12">
						<?php displayAllFlashes(); ?>
					</div>
				</div>
			<?php endif; ?>
			<div class="row gy-4 justify-content-center p-1">
				<!-- Registration Card Section -->
				<div class="col-12 reg-card shadow rounded-4">
					<!-- Card Header -->
					<div class="registration-hero mb-4">
						<div class="registration-hero-top">
							<a href="<?= htmlspecialchars(URLROOT, ENT_QUOTES, 'UTF-8') ?>" class="registration-logo" aria-label="Revival Labourers home">
								<img src="./assets/img/logo.jpg" width="88" height="88" alt="Revival Labourers logo">
							</a>
							<div class="registration-event">
								<span class="registration-kicker">Event registration</span>
								<h3><?= $currentEvent ? htmlspecialchars($currentEvent['name'], ENT_QUOTES, 'UTF-8') : 'Registration is currently unavailable' ?></h3>
								<?php if ($registrationAvailable && $currentEvent['theme'] !== ''): ?>
									<p class="registration-theme"><?= htmlspecialchars($currentEvent['theme'], ENT_QUOTES, 'UTF-8') ?></p>
								<?php endif; ?>
							</div>
						</div>
						<div class="registration-event-meta">
							<?php if ($registrationAvailable): ?>
								<span><?= htmlspecialchars($currentEvent['event_year'], ENT_QUOTES, 'UTF-8') ?></span>
								<?php if ($currentEvent['start_date']): ?>
									<span>
										<?= htmlspecialchars(date('M j, Y', strtotime($currentEvent['start_date'])), ENT_QUOTES, 'UTF-8') ?>
										<?php if ($currentEvent['end_date'] && $currentEvent['end_date'] !== $currentEvent['start_date']): ?>
											– <?= htmlspecialchars(date('M j, Y', strtotime($currentEvent['end_date'])), ENT_QUOTES, 'UTF-8') ?>
										<?php endif; ?>
									</span>
								<?php endif; ?>
								<?php if ($currentEvent['venue']): ?>
									<span><?= htmlspecialchars($currentEvent['venue'], ENT_QUOTES, 'UTF-8') ?></span>
								<?php endif; ?>
							<?php endif; ?>
						</div>
						<p class="registration-prompt">Complete the form to reserve your place. Your details are used for this event registration.</p>
					</div>
					<!-- Card Body -->
					<div class="reg-card-body">
						<?php if (!$registrationAvailable): ?>
							<div class="alert alert-info" role="status">There is no current event accepting registrations right now. Please check back later.</div>
						<?php else: ?>
						<!-- Form -->
						<div class="registration-progress" aria-live="polite">
							<div class="registration-progress-track" role="progressbar" aria-label="Registration progress" aria-valuemin="1" aria-valuemax="2" aria-valuenow="1">
								<span id="registrationProgressBar"></span>
							</div>
							<p id="registrationStepLabel" class="registration-step-label">Step 1 of 2 · Personal information</p>
						</div>
						<form action="process_registration.php" method="POST" id="register"
							class="registration-form needs-validation" data-parsley-validate>
							<!-- Form Step 1: Personal & Contact Information -->
							<div class="form-group form-step mb-2">
								<h5 class="form-step-heading">Personal information</h5>
								<p class="form-step-copy">Tell us a little about yourself and how we can reach you.</p>
								<div class="row g-3">
									<div class="col-6 mb-3">
										<label>Title <span class="opacity-75" style="font-size: x-small;">(Mr|Mrs|Bro|etc)</span></label>
										<input type="text" name="title" class="form-control form-control-lg">
									</div>
									<div class="col-6 mb-3">
										<label>Surname</label>
										<input type="text" name="surname" required class="form-control form-control-lg">
									</div>
									<div class="col-md-6 mb-3">
										<label>Other Names</label>
										<input type="text" name="othernames" required class="form-control form-control-lg">
									</div>
									<div class="col-md-6 mb-3">
										<label class="mb-3">Gender</label>
										<div class="d-flex align-items-center">
											<div class="me-5">
												<input type="radio" required name="gender" value="Male" class="form-check-input fs-5 mt-0 me-1"
													id="Male">
												<label for="Male" class="form-check-label">Male</label>
											</div>
											<div class="me-5">
												<input type="radio" required name="gender" value="Female"
													class="form-check-input fs-5 mt-0 me-1" id="Female">
												<label for="Female" class="form-check-label">Female</label>
											</div>
										</div>
									</div>
								</div>
								<hr class="my-4">
								<div class="row g-3">
									<div class="col-md-6 mb-3">
										<label>Email Address</label>
										<input type="email" name="email" data-parsley-type="email" data-parsley-trigger="keyup"
											class="form-control form-control-lg">
									</div>
									<div class="col-md-6 mb-3">
										<label>Phone Number</label>
										<input type="text" name="phone" data-parsley-type="digits" maxlength="11"
											data-parsley-length="[11, 11]" data-parsley-trigger="keyup" pattern="\d{11}"
											class="form-control form-control-lg">
									</div>
									<div class="col-md-6 mb-3">
										<label>Age Bracket</label>
										<select class="form-control form-control-lg" name="age" required>
											<option value="">Please Select</option>
											<option value="13-18">13 - 18 years</option>
											<option value="19-25">19 - 25 years</option>
											<option value="26-35">26 - 35 years</option>
											<option value="36-45">36 - 45 years</option>
											<option value="46-69">46 - 59 years</option>
											<option value="60upwards">60 and Above</option>
										</select>
									</div>
									<div class="col-md-6 mb-3">
										<label>Marital Status</label>
										<select class="form-control form-control-lg" name="m_status" required>
											<option value="">Please Select</option>
											<option value="Single">Single</option>
											<option value="Engaged">Engaged</option>
											<option value="Married">Married</option>
											<option value="Separated">Separated</option>
											<option value="Divorced">Divorced</option>
											<option value="Widow">Widow</option>
											<option value="Widower">Widower</option>
										</select>
									</div>
								</div>
							</div>
							<!-- Form Step 2: Address & Occupation Information -->
							<div class="form-group form-step mb-2 d-none">
								<h5 class="form-step-heading">Address & occupation</h5>
								<p class="form-step-copy">Add your location and church details to complete registration.</p>
								<div class="mb-3">
									<label>Residential Address</label>
									<input type="text" name="residence" required class="form-control form-control-lg">
								</div>
								<div class="row g-3">
									<div class="col-md-6 mb-3">
										<label>L.G.A of Residence</label>
										<input type="text" name="lga" required class="form-control form-control-lg">
									</div>
									<div class="col-md-6 mb-3">
										<label>State of Residence</label>
										<input type="text" name="r_state" required class="form-control form-control-lg">
									</div>
									<div class="col-md-6 mb-3">
										<label>Occupation</label>
										<input type="text" name="work" required class="form-control form-control-lg">
									</div>
									<div class="col-md-6 mb-3">
										<label>Trained As&nbsp;&nbsp;<span style="font-size: x-small;">(optional)</span></label>
										<input type="text" name="trainedAs" class="form-control form-control-lg">
									</div>
									<div class="col-12 mb-3">
										<label>Church Name And Address</label>
										<input type="text" name="l_assembly" required class="form-control form-control-lg">
									</div>
								</div>
							</div>
							<!-- Form Buttons -->
							<div class="buttons d-flex align-items-center justify-content-between flex-wrap pt-5 pb-3">
								<button type="button" id="prevBtn" class="prev-step btn btn-secondary btn-lg px-5">Previous</button>
								<button type="button" id="nextBtn" class="next-step btn btn-success btn-lg px-5" data-loading-label="Submitting…">Next</button>
							</div>
						</form>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</div>
	</main>

	<button type="button" class="rl-code-float" data-bs-toggle="modal" data-bs-target="#rlCodeModal">
		<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 7.5A2.5 2.5 0 0 1 5.5 5h13A2.5 2.5 0 0 1 21 7.5v9a2.5 2.5 0 0 1-2.5 2.5h-13A2.5 2.5 0 0 1 3 16.5z" /><path d="M7 9h10M7 13h4M7 16h2" /></svg>
		<span>Already registered?</span>
	</button>

	<div class="modal fade" id="rlCodeModal" tabindex="-1" aria-labelledby="rlCodeModalLabel" aria-hidden="true">
		<div class="modal-dialog modal-dialog-centered">
			<div class="modal-content rl-code-modal">
				<form action="process_registration.php" method="POST">
					<div class="modal-header">
						<div>
							<span class="registration-kicker text-primary">Participant access</span>
							<h2 class="modal-title fs-5" id="rlCodeModalLabel">Download your event tag</h2>
						</div>
						<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
					</div>
					<div class="modal-body">
						<p class="text-muted small">Enter the RL-Code you received when you registered.</p>
						<label for="regId" class="form-label">RL-Code</label>
						<input type="text" class="form-control" id="regId" name="reg_id_download" autocomplete="off" required>
						<div class="invalid-feedback">Please enter your RL-Code.</div>
					</div>
					<div class="modal-footer">
						<button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
						<button type="submit" class="btn btn-primary" data-loading-label="Preparing tag…">Download tag</button>
					</div>
				</form>
			</div>
		</div>
	</div>

	<script src="./assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
	<script src="./assets/js/ui-feedback.js"></script>
	<script>
		document.getElementById('rlCodeModal').addEventListener('shown.bs.modal', function() {
			document.getElementById('regId').focus();
		});
	</script>
	<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
	<script src="https://cdnjs.cloudflare.com/ajax/libs/parsley.js/2.9.2/parsley.min.js"></script>
	<script src="./assets/js/registerForm.js"></script>
	<script>
		// Bootstrap client-side validation
		(function() {
			'use strict'
			var forms = document.querySelectorAll('.needs-validation')
			Array.prototype.slice.call(forms)
				.forEach(function(form) {
					form.addEventListener('submit', function(event) {
						if (!form.checkValidity()) {
							event.preventDefault()
							event.stopPropagation()
						}
						form.classList.add('was-validated')
					}, false)
				})
		})()
	</script>
	<script>
		// Initialize Parsley on the registration form
		$(function() {
			$('#register').parsley();
		});
	</script>
	<script>
		document.addEventListener('DOMContentLoaded', function() {
			const urlParams = new URLSearchParams(window.location.search);
			const status = urlParams.get('status');
			const regTag = urlParams.get('reg_tag');

			if (status === 'success' && regTag) {
				const successModal = new bootstrap.Modal(document.getElementById('registrationSuccessModal'));
				document.getElementById('displayRegTag').innerText = `Your Tag: ${regTag}`;
				document.getElementById('downloadTagLink').href = `process_registration.php?reg_id_download=${encodeURIComponent(regTag)}`;
				document.getElementById('downloadTagLink').dataset.loadingLabel = 'Preparing tag…';
				successModal.show();

				// Clear URL parameters after showing modal to prevent it from reappearing on refresh
				window.history.replaceState({}, document.title, window.location.pathname);
			}
		});
	</script>

	<!-- Success Modal -->
	<div class="modal fade" id="registrationSuccessModal" tabindex="-1" aria-labelledby="registrationSuccessModalLabel"
		aria-hidden="true">
		<div class="modal-dialog">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="registrationSuccessModalLabel">Registration Successful!</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
				</div>
				<div class="modal-body text-center">
					<p>Your registration was successful. Please download your registration tag below.</p>
					<h4 id="displayRegTag"></h4>
					<a href="#" id="downloadTagLink" class="btn btn-primary mt-3">Download Registration Tag</a>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
				</div>
			</div>
		</div>
	</div>

	<?php require 'includes/footer.php' ?>

</body>

</html>