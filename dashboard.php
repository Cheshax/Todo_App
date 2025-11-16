<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
include 'db.php';
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Pending count
$pending = $pdo->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ? AND status = 'pending'");
$pending->execute([$user_id]);
$pending_count = $pending->fetchColumn();

// Overdue count
$overdue = $pdo->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ? AND due_date < CURDATE() AND status != 'completed'");
$overdue->execute([$user_id]);
$overdue_count = $overdue->fetchColumn();

// Today's tasks
$today = $pdo->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ? AND due_date = CURDATE()");
$today->execute([$user_id]);
$today_count = $today->fetchColumn();

// Due tomorrow
$tomorrow = $pdo->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ? AND due_date = DATE_ADD(CURDATE(), INTERVAL 1 DAY)");
$tomorrow->execute([$user_id]);
$tomorrow_count = $tomorrow->fetchColumn();

// Completed this week
$week = $pdo->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ? AND status = 'completed' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$week->execute([$user_id]);
$week_count = $week->fetchColumn();

// Total completed
$completed = $pdo->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ? AND status = 'completed'");
$completed->execute([$user_id]);
$completed_count = $completed->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?php echo $_COOKIE['theme'] ?? 'light'; ?>">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Dashboard</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link rel="stylesheet" href="assets/site.css">
	<link rel="stylesheet" href="assets/spinner.css">
</head>
<body>
	<?php
	$__spinner_path = __DIR__ . '/assets/spinner.html';
	if (file_exists($__spinner_path)) include $__spinner_path;
	?>

	<div class="d-flex">
		<?php include 'navbar.php'; ?>

		<div class="content-area flex-grow-1 p-4">
			<div class="container mt-5">
				<h2>Welcome, <strong><?php echo htmlspecialchars($user['username']); ?></strong>!</h2>
				
				<!-- Main Stats -->
				<div class="row g-4 mb-5">
					<div class="col-md-6">
						<div class="card text-white" style="background-color: var(--c2);"><div class="card-body"><h5>Pending Tasks</h5><h2><?php echo $pending_count; ?></h2></div></div>
					</div>
					<div class="col-md-6">
						<div class="card text-white" style="background-color: var(--c1);"><div class="card-body"><h5>Overdue</h5><h2><?php echo $overdue_count; ?></h2></div></div>
					</div>
				</div>

				<!-- Daily/Weekly Overview -->
				<div class="mb-5">
					<h3 style="color: var(--c1);" class="mb-3">Quick Overview</h3>
					<div class="row g-3">
						<div class="col-md-4">
							<div class="card border" style="border-color: var(--c2) !important;">
								<div class="card-body">
									<h6 class="card-title" style="color: var(--c1);">Today's Tasks</h6>
									<p class="display-6" style="color: var(--c2);"><?php echo $today_count; ?></p>
									<small class="text-muted">Tasks due today</small>
								</div>
							</div>
						</div>
						<div class="col-md-4">
							<div class="card border" style="border-color: var(--c3) !important;">
								<div class="card-body">
									<h6 class="card-title" style="color: var(--c1);">Due Tomorrow</h6>
									<p class="display-6" style="color: var(--c3);"><?php echo $tomorrow_count; ?></p>
									<small class="text-muted">Tasks due tomorrow</small>
								</div>
							</div>
						</div>
						<div class="col-md-4">
							<div class="card border" style="border-color: #28a745 !important;">
								<div class="card-body">
									<h6 class="card-title" style="color: var(--c1);">Completed This Week</h6>
									<p class="display-6" style="color: #28a745;"><?php echo $week_count; ?></p>
									<small class="text-muted">Last 7 days</small>
								</div>
							</div>
						</div>
					</div>
				</div>

				<!-- Action Buttons -->
				<div class="mt-4">
					<a href="todos.php" class="btn btn-outline-dark border-2" style="color: var(--c1); border-color: var(--c1) !important; margin-right: 10px;">Go to TODOs</a>
					<a href="analytics.php" class="btn" style="background-color: var(--c2); color: white;">View Analytics</a>
				</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
	<script src="assets/sidebar.js"></script>
	<script src="assets/theme.js"></script>
</body>
</html>