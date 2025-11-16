<?php
include 'db.php';
include 'utils.php';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
 $email = trim($_POST['email']);
 $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
 $stmt->execute([$email]);
 $user = $stmt->fetch();
 if ($user) {
 $token = bin2hex(random_bytes(32));
 $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
 $update = $pdo->prepare("UPDATE users SET reset_token = ?, reset_expiry = ? WHERE id = ?");
 $update->execute([$token, $expiry, $user['id']]);
 $link = "http://localhost/todo-app/reset_password.php?token=$token";
 simulate_email($email, "Password Reset", "Click: $link");
 $message = '<div class="alert alert-success">Check <code>email_log.txt</code> for reset 
link!</div>';
 } else {
 $message = '<div class="alert alert-danger">Email not found!</div>';
 }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
 <meta charset="UTF-8">
 <meta name="viewport" content="width=device-width, initial-scale=1.0">
 <title>Forgot Password - Task Me Daddy</title>
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
 <style>
 :root {
  --c1: #850E35;
  --c2: #EE6983;
  --c3: #FFC4C4;
  --c4: #FCF5EE;
 }
 body {
  background: linear-gradient(135deg, var(--c1) 0%, var(--c2) 100%);
  min-height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
  overflow: hidden;
  position: relative;
 }
 .floating-bg {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  z-index: -1;
  overflow: hidden;
 }
 .float-shape {
  position: absolute;
  opacity: 0.15;
  pointer-events: none;
 }
 .float-box {
  width: 60px;
  height: 60px;
  background: var(--c4);
  border-radius: 8px;
 }
 .float-circle {
  background: var(--c3);
  border-radius: 50%;
 }
 @keyframes float {
  0% { transform: translateY(0px) translateX(0px) rotate(0deg); }
  25% { transform: translateY(-30px) translateX(20px) rotate(90deg); }
  50% { transform: translateY(-60px) translateX(-20px) rotate(180deg); }
  75% { transform: translateY(-30px) translateX(-40px) rotate(270deg); }
  100% { transform: translateY(0px) translateX(0px) rotate(360deg); }
 }
 @keyframes float2 {
  0% { transform: translateY(0px) translateX(0px) rotate(360deg); }
  25% { transform: translateY(40px) translateX(-30px) rotate(270deg); }
  50% { transform: translateY(70px) translateX(20px) rotate(180deg); }
  75% { transform: translateY(40px) translateX(50px) rotate(90deg); }
  100% { transform: translateY(0px) translateX(0px) rotate(0deg); }
 }
 .float-shape:nth-child(1) { animation: float 15s infinite ease-in-out; top: 10%; left: 5%; }
 .float-shape:nth-child(2) { animation: float2 18s infinite ease-in-out; top: 60%; right: 8%; }
 .float-shape:nth-child(3) { animation: float 20s infinite ease-in-out; top: 40%; right: 15%; }
 .float-shape:nth-child(4) { animation: float2 17s infinite ease-in-out; bottom: 20%; left: 10%; }
 .float-shape:nth-child(5) { animation: float 19s infinite ease-in-out; top: 20%; left: 40%; }
 .float-shape:nth-child(6) { animation: float2 16s infinite ease-in-out; bottom: 10%; right: 25%; }
 .auth-container {
  width: 100%;
  max-width: 400px;
  position: relative;
  z-index: 1;
 }
 .auth-card {
  border: none;
  border-radius: 12px;
  box-shadow: 0 10px 40px rgba(0,0,0,0.2);
  background: var(--c4);
 }
 .auth-card .card-body {
  padding: 40px 30px;
 }
 .auth-card h2 {
  color: var(--c1);
  font-weight: 700;
  margin-bottom: 10px;
  text-align: center;
 }
 .auth-card .subtitle {
  color: var(--c2);
  text-align: center;
  font-size: 0.9rem;
  margin-bottom: 30px;
 }
 .form-control {
  border: 2px solid var(--c3);
  border-radius: 8px;
  padding: 10px 12px;
  font-size: 0.95rem;
  transition: 0.3s;
 }
 .form-control:focus {
  border-color: var(--c2);
  box-shadow: 0 0 0 0.2rem rgba(238, 105, 131, 0.25);
 }
 .form-label {
  color: var(--c1);
  font-weight: 600;
  margin-bottom: 6px;
  font-size: 0.9rem;
 }
 .btn-submit {
  background-color: var(--c1);
  color: white;
  border: none;
  border-radius: 8px;
  padding: 10px 20px;
  font-weight: 600;
  width: 100%;
  transition: 0.3s;
  margin-top: 10px;
 }
 .btn-submit:hover {
  background-color: var(--c2);
  color: white;
  transform: translateY(-2px);
  box-shadow: 0 5px 20px rgba(238, 105, 131, 0.4);
 }
 .auth-links {
  text-align: center;
  margin-top: 25px;
  font-size: 0.9rem;
 }
 .auth-links a {
  color: var(--c2);
  text-decoration: none;
  font-weight: 600;
  transition: 0.3s;
 }
 .auth-links a:hover {
  color: var(--c1);
  text-decoration: underline;
 }
 .alert {
  border-radius: 8px;
  border: none;
  margin-bottom: 20px;
 }
 .alert-danger {
  background-color: rgba(238, 105, 131, 0.15);
  color: var(--c1);
 }
 .alert-success {
  background-color: rgba(127, 195, 69, 0.15);
  color: #2d5016;
 }
 code {
  background-color: rgba(133, 14, 53, 0.1);
  color: var(--c1);
  padding: 2px 6px;
  border-radius: 4px;
  font-weight: 600;
 }
 </style>
</head>
<body>
<div class="floating-bg">
 <div class="float-shape float-box"></div>
 <div class="float-shape float-circle" style="width: 80px; height: 80px;"></div>
 <div class="float-shape float-box"></div>
 <div class="float-shape float-circle" style="width: 50px; height: 50px;"></div>
 <div class="float-shape float-box"></div>
 <div class="float-shape float-circle" style="width: 70px; height: 70px;"></div>
</div>
<div class="auth-container">
 <div class="auth-card card">
 <div class="card-body">
 <h2>Reset Password</h2>
 <p class="subtitle">Enter your email to receive a reset link</p>
 <?php echo $message; ?>
 <form method="POST">
 <div class="mb-3">
  <label class="form-label">Email Address</label>
  <input type="email" name="email" class="form-control" required>
 </div>
 <button type="submit" class="btn btn-submit">Send Reset Link</button>
 <div class="auth-links">
  <a href="index.php">Back to Login</a>
 </div>
 </form>
 </div>
 </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>