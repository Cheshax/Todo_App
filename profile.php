<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: index.php"); exit; }
include 'db.php';
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 $bio = trim($_POST['bio']);
 $profile_pic = $user['profile_pic'];
 if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] == 0) {
 $file = $_FILES['profile_pic'];
 $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
 if (in_array($ext, ['jpg', 'jpeg', 'png']) && $file['size'] < 2000000) {
 $new_name = "uploads/" . time() . "_" . $file['name'];
 if (move_uploaded_file($file['tmp_name'], $new_name)) {
 $profile_pic = $new_name;
 }
 }
 }
 $update = $pdo->prepare("UPDATE users SET bio = ?, profile_pic = ? WHERE id = ?");
 $update->execute([$bio, $profile_pic, $user_id]);
 header("Location: profile.php");
 exit;
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="<?php echo $_COOKIE['theme'] ?? 'light'; ?>">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>Profile</title>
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
 <div class="row">
 <div class="col-md-4 text-center">
 <img src="<?php echo $user['profile_pic']; ?>" class="img-fluid rounded-circle" 
width="180" alt="Profile">
 <h4 class="mt-3" style="color: var(--c1);"><?php echo htmlspecialchars($user['username']); ?></h4>
 </div>
 <div class="col-md-8">
 <div class="card" style="border: 1px solid var(--c2);"><div class="card-header" style="background-color: var(--c3);"><h5>About Me</h5></div>
 <div class="card-body"><p><?php echo nl2br(htmlspecialchars($user['bio'] ?: 'No bio.'));
?></p></div></div>
 <div class="card mt-4" style="border: 1px solid var(--c2);"><div class="card-header" style="background-color: var(--c3);"><h5>Update Profile</h5></div>
 <div class="card-body">
 <form method="POST" enctype="multipart/form-data">
 <div class="mb-3"><label>Bio</label><textarea name="bio" class="form-control"
rows="4"><?php echo htmlspecialchars($user['bio']); ?></textarea></div>
 		<div class="mb-3"><label>Profile Picture (JPG/PNG, <2MB)</label><input
			type="file" name="profile_pic" class="form-control" accept="image/*"></div>
 		<button type="submit" class="btn" style="background-color: var(--c1); color: white;">Save Changes</button>
 </form>
 </div></div>
 </div>
 </div>
		</div>
	</div>

	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
	<script src="assets/sidebar.js"></script>
	<script src="assets/theme.js"></script>
</body>
</html>