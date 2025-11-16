<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
include 'db.php';
$user_id = $_SESSION['user_id'];

// Total completed tasks
$completed = $pdo->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ? AND status = 'completed'");
$completed->execute([$user_id]);
$completed_count = $completed->fetchColumn();

// Total tasks
$total = $pdo->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ?");
$total->execute([$user_id]);
$total_count = $total->fetchColumn();

// Completion rate
$completion_rate = $total_count > 0 ? round(($completed_count / $total_count) * 100) : 0;

// Tasks by status
$statusStmt = $pdo->prepare("SELECT status, COUNT(*) as count FROM todos WHERE user_id = ? GROUP BY status");
$statusStmt->execute([$user_id]);
$statusData = $statusStmt->fetchAll(PDO::FETCH_ASSOC);

// Tasks by category
$categoryStmt = $pdo->prepare("SELECT c.name, COUNT(t.id) as count FROM todos t LEFT JOIN categories c ON t.category_id = c.id WHERE t.user_id = ? GROUP BY t.category_id, c.name");
$categoryStmt->execute([$user_id]);
$categoryData = $categoryStmt->fetchAll(PDO::FETCH_ASSOC);

// Priority distribution
$priorityStmt = $pdo->prepare("SELECT priority, COUNT(*) as count FROM todos WHERE user_id = ? GROUP BY priority");
$priorityStmt->execute([$user_id]);
$priorityData = $priorityStmt->fetchAll(PDO::FETCH_ASSOC);

// This week completed
$weekStmt = $pdo->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ? AND status = 'completed' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)");
$weekStmt->execute([$user_id]);
$week_completed = $weekStmt->fetchColumn();

// This month completed
$monthStmt = $pdo->prepare("SELECT COUNT(*) FROM todos WHERE user_id = ? AND status = 'completed' AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$monthStmt->execute([$user_id]);
$month_completed = $monthStmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?php echo $_COOKIE['theme'] ?? 'light'; ?>">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Analytics</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
	<link rel="stylesheet" href="assets/site.css">
	<link rel="stylesheet" href="assets/spinner.css">
	<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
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
				<h2 style="color: var(--c1);">Analytics & Stats</h2>

				<!-- Key Metrics -->
				<div class="row g-3 mb-5">
					<div class="col-md-3">
						<div class="card border" style="border-color: var(--c2) !important;">
							<div class="card-body text-center">
								<h6 class="card-title" style="color: var(--c1);">Total Completed</h6>
								<p class="display-6" style="color: var(--c2);"><?php echo $completed_count; ?></p>
							</div>
						</div>
					</div>
					<div class="col-md-3">
						<div class="card border" style="border-color: var(--c3) !important;">
							<div class="card-body text-center">
								<h6 class="card-title" style="color: var(--c1);">Total Tasks</h6>
								<p class="display-6" style="color: var(--c3);"><?php echo $total_count; ?></p>
							</div>
						</div>
					</div>
					<div class="col-md-3">
						<div class="card border" style="border-color: #28a745 !important;">
							<div class="card-body text-center">
								<h6 class="card-title" style="color: var(--c1);">Completion Rate</h6>
								<p class="display-6" style="color: #28a745;"><?php echo $completion_rate; ?>%</p>
							</div>
						</div>
					</div>
					<div class="col-md-3">
						<div class="card border" style="border-color: var(--c1) !important;">
							<div class="card-body text-center">
								<h6 class="card-title" style="color: var(--c1);">This Week</h6>
								<p class="display-6" style="color: var(--c1);"><?php echo $week_completed; ?></p>
								<small class="text-muted">completed</small>
							</div>
						</div>
					</div>
				</div>

				<!-- Charts Row -->
				<div class="row g-4">
					<!-- Status Distribution Chart -->
					<div class="col-md-6">
						<div class="card">
							<div class="card-header" style="background-color: var(--c2); color: white;">
								<h6 class="mb-0">Tasks by Status</h6>
							</div>
							<div class="card-body">
								<canvas id="statusChart"></canvas>
							</div>
						</div>
					</div>

					<!-- Priority Distribution Chart -->
					<div class="col-md-6">
						<div class="card">
							<div class="card-header" style="background-color: var(--c1); color: white;">
								<h6 class="mb-0">Tasks by Priority</h6>
							</div>
							<div class="card-body">
								<canvas id="priorityChart"></canvas>
							</div>
						</div>
					</div>

					<!-- Category Distribution Chart -->
					<div class="col-md-12">
						<div class="card">
							<div class="card-header" style="background-color: var(--c3); color: var(--c1);">
								<h6 class="mb-0">Tasks by Category</h6>
							</div>
							<div class="card-body">
								<canvas id="categoryChart"></canvas>
							</div>
						</div>
					</div>
				</div>

				<!-- Back Button -->
				<div class="mt-4">
					<a href="dashboard.php" class="btn btn-outline-dark border-2" style="color: var(--c1); border-color: var(--c1) !important;">Back to Dashboard</a>
				</div>
			</div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
	<script src="assets/sidebar.js"></script>
	<script src="assets/theme.js"></script>
	<script>
		// Status Chart
		const statusData = <?php echo json_encode($statusData); ?>;
		const statusLabels = statusData.map(d => d.status ? d.status.charAt(0).toUpperCase() + d.status.slice(1) : 'Uncategorized');
		const statusCounts = statusData.map(d => d.count);
		
		const statusCtx = document.getElementById('statusChart').getContext('2d');
		new Chart(statusCtx, {
			type: 'doughnut',
			data: {
				labels: statusLabels,
				datasets: [{
					data: statusCounts,
					backgroundColor: ['#EE6983', '#FFC4C4', '#28a745'],
					borderColor: '#fff',
					borderWidth: 2
				}]
			},
			options: { responsive: true, maintainAspectRatio: true }
		});

		// Priority Chart
		const priorityData = <?php echo json_encode($priorityData); ?>;
		const priorityLabels = priorityData.map(d => d.priority.charAt(0).toUpperCase() + d.priority.slice(1));
		const priorityCounts = priorityData.map(d => d.count);
		
		const priorityCtx = document.getElementById('priorityChart').getContext('2d');
		new Chart(priorityCtx, {
			type: 'bar',
			data: {
				labels: priorityLabels,
				datasets: [{
					label: 'Count',
					data: priorityCounts,
					backgroundColor: ['#850E35', '#EE6983', '#28a745'],
					borderColor: '#fff',
					borderWidth: 1
				}]
			},
			options: { 
				responsive: true, 
				maintainAspectRatio: true,
				scales: { y: { beginAtZero: true } }
			}
		});

		// Category Chart
		const categoryData = <?php echo json_encode($categoryData); ?>;
		const categoryLabels = categoryData.map(d => d.name || 'No Category');
		const categoryCounts = categoryData.map(d => d.count);
		
		const categoryCtx = document.getElementById('categoryChart').getContext('2d');
		new Chart(categoryCtx, {
			type: 'bar',
			data: {
				labels: categoryLabels,
				datasets: [{
					label: 'Task Count',
					data: categoryCounts,
					backgroundColor: '#EE6983',
					borderColor: '#850E35',
					borderWidth: 1
				}]
			},
			options: { 
				responsive: true, 
				maintainAspectRatio: true,
				indexAxis: 'y',
				scales: { x: { beginAtZero: true } }
			}
		});
	</script>
</body>
</html>
