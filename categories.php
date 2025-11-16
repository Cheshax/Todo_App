<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
include 'db.php';
$user_id = $_SESSION['user_id'];

// Add category
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
	if ($_POST['action'] === 'add' && !empty(trim($_POST['name']))) {
		$name = trim($_POST['name']);
		$stmt = $pdo->prepare("INSERT INTO categories (name, user_id) VALUES (?, ?)");
		$stmt->execute([$name, $user_id]);
		header("Location: categories.php");
		exit;
	}
	if ($_POST['action'] === 'edit' && !empty(trim($_POST['name']))) {
		$id = (int)$_POST['id'];
		$name = trim($_POST['name']);
		$stmt = $pdo->prepare("UPDATE categories SET name = ? WHERE id = ? AND user_id = ?");
		$stmt->execute([$name, $id, $user_id]);
		header("Location: categories.php");
		exit;
	}
}

// Delete category
if (isset($_GET['delete'])) {
	$id = (int)$_GET['delete'];
	$stmt = $pdo->prepare("DELETE FROM categories WHERE id = ? AND user_id = ?");
	$stmt->execute([$id, $user_id]);
	header("Location: categories.php");
	exit;
}

$stmt = $pdo->prepare("SELECT * FROM categories WHERE user_id = ? ORDER BY name");
$stmt->execute([$user_id]);
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?php echo $_COOKIE['theme'] ?? 'light'; ?>">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Categories</title>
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
				<h3>Manage Categories</h3>
				<form method="POST" class="row g-3 mb-4">
					<input type="hidden" name="action" value="add">
					<div class="col-auto"><input type="text" name="name" class="form-control" placeholder="New category" required></div>
					<div class="col-auto"><button type="submit" class="btn" style="background-color: var(--c1); color: white;">Add</button></div>
				</form>
				<table class="table table-bordered">
					<thead style="background-color: var(--c2);"><tr><th>#</th><th>Name</th><th>Actions</th></tr></thead>
					<tbody>
						<?php foreach ($categories as $i => $cat): ?>
						<tr>
							<td><?php echo $i+1; ?></td>
							<td><?php echo htmlspecialchars($cat['name']); ?></td>
						<td>
							<button type="button" class="btn btn-sm" style="color: var(--c1); border-color: var(--c1); border: 1px solid;" data-bs-toggle="modal" data-bs-target="#editModal" onclick="setEditForm(<?php echo $cat['id']; ?>, '<?php echo htmlspecialchars(addslashes($cat['name'])); ?>')">Edit</button>
							<a href="?delete=<?php echo $cat['id']; ?>" class="btn btn-sm" style="color: var(--c2); border-color: var(--c2); border: 1px solid;" onclick="return confirm('Delete this category?')">Delete</a>
						</td>
						</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
	</div>

	<!-- Edit Modal -->
	<div class="modal fade" id="editModal" tabindex="-1">
		<div class="modal-dialog">
			<form method="POST" class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title">Edit Category</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal"></button>
				</div>
				<div class="modal-body">
					<input type="hidden" name="action" value="edit">
					<input type="hidden" name="id" id="edit_id">
					<div class="mb-3">
						<label>Category Name</label>
						<input type="text" name="name" id="edit_name" class="form-control" required>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
					<button type="submit" class="btn" style="background-color: var(--c1); color: white;">Save</button>
				</div>
			</form>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
	<script src="assets/sidebar.js"></script>
	<script src="assets/theme.js"></script>
	<script>
		function setEditForm(id, name) {
			document.getElementById('edit_id').value = id;
			document.getElementById('edit_name').value = name;
		}
	</script>
</body>
</html>