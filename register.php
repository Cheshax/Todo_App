<?php
include 'db.php';
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];
    if ($password !== $confirm) {
        $message = '<div class="alert alert-danger">Passwords do not match!</div>';
    } elseif (!isset($_POST['terms'])) {
        $message = '<div class="alert alert-danger">You must agree to terms!</div>';
    } else {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        try {
            $stmt->execute([$username, $email, $hashed]);
            $message = '<div class="alert alert-success">Registered! <a href="index.php">Login 
now</a></div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Username or email already taken!</div>';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Task Me Daddy</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="assets/validation.js"></script>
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
        padding: 20px;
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
        max-width: 420px;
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
    .form-check-label {
        color: var(--c1);
        font-size: 0.9rem;
    }
    .form-check-input {
        border: 2px solid var(--c3);
        cursor: pointer;
    }
    .form-check-input:checked {
        background-color: var(--c2);
        border-color: var(--c2);
    }
    .btn-register {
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
    .btn-register:hover {
        background-color: var(--c2);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 5px 20px rgba(238, 105, 131, 0.4);
    }
    .auth-links {
        text-align: center;
        margin-top: 20px;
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
    .alert-success a {
        color: var(--c1);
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
                <h2>Create Account</h2>
                <p class="subtitle">Join Task Me Daddy today</p>
                <?php echo $message; ?>
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-control" required>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="terms" class="form-check-input" id="terms" required>
                        <label class="form-check-label" for="terms">I agree to the terms and conditions</label>
                    </div>
                    <button type="submit" class="btn btn-register">Create Account</button>
                    <div class="auth-links">
                        <a href="index.php">Already have an account? Login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>