<?php
session_start();
require 'db.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Check in faculty table
    $faculty_sql = "SELECT * FROM faculty WHERE email = '$username' AND password = '$password'";
    $faculty_result = $conn->query($faculty_sql);

    if ($faculty_result && $faculty_result->num_rows == 1) {
        $faculty = $faculty_result->fetch_assoc();
        $_SESSION['user_type'] = 'faculty';
        $_SESSION['user_id'] = $faculty['id'];
        $_SESSION['user_name'] = $faculty['name'];
        header("Location: faculty_dashboard.php");
        exit();
    }

    // Check in admin table
    $admin_sql = "SELECT * FROM admin WHERE username = '$username' AND password = '$password'";
    $admin_result = $conn->query($admin_sql);

    if ($admin_result && $admin_result->num_rows == 1) {
        $admin = $admin_result->fetch_assoc();
        $_SESSION['user_type'] = 'admin';
        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['user_name'] = $admin['username'];
        header("Location: admin_dashboard.php");
        exit();
    }

    $message = "Invalid email/username or password.";
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Login - Lecture Hall Booking</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #1cc88a;
            --accent-color: #f6c23e;
            --math-color: #6f42c1;
            --gradient-start: #4e73df;
            --gradient-end: #224abe;
        }
        
        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            height: 100vh;
        }
        
        .login-container {
            max-width: 450px;
            margin: 0 auto;
            padding: 30px;
            background-color: #fff;
            border-radius: 15px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            margin-top: 50px;
        }
        
        .header-section {
            text-align: center;
            margin-bottom: 30px;
        }
        
        .main-title {
            color: var(--primary-color);
            font-weight: 700;
            margin-bottom: 5px;
            font-size: 1.8rem;
        }
        
        .department-title {
            color: var(--math-color);
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 20px;
        }
        
        .input-group-text {
            background-color: var(--primary-color);
            color: white;
            border: none;
            width: 40px;
            justify-content: center;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25);
        }
        
        .btn-login {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            border: none;
            color: white;
            font-weight: 600;
            padding: 10px 20px;
            border-radius: 8px;
            width: 100%;
            margin-top: 10px;
            transition: all 0.3s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(78, 115, 223, 0.4);
        }
        
        .login-icon {
            font-size: 3rem;
            color: var(--primary-color);
            margin-bottom: 15px;
        }
        
        .login-divider {
            display: flex;
            align-items: center;
            margin: 20px 0;
        }
        
        .login-divider:before, .login-divider:after {
            content: "";
            flex: 1;
            border-bottom: 1px solid #e3e6f0;
        }
        
        .login-divider-text {
            padding: 0 15px;
            color: #858796;
            font-size: 0.8rem;
        }
        
        .alert {
            border-radius: 8px;
            margin-top: 15px;
        }
        
        .alert-danger {
            background-color: #fff;
            border-left: 4px solid #e74a3b;
            color: #e74a3b;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="login-container">
        <div class="header-section">
            <i class="fas fa-chalkboard login-icon"></i>
            <h1 class="main-title">Lecture Hall Booking</h1>
            <h2 class="department-title">Department of Mathematics</h2>
            <div class="login-divider">
                <div class="login-divider-text">Login Access</div>
            </div>
        </div>
        
        <form method="POST">
            <div class="mb-4">
                <label class="form-label"><i class="fas fa-user text-primary me-2"></i>Email or Username</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="text" name="username" class="form-control" placeholder="Enter your email or username" required>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label"><i class="fas fa-lock text-primary me-2"></i>Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-key"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Enter your password" required>
                </div>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i><?= $message ?>
                </div>
            <?php endif; ?>
            
            <button type="submit" class="btn btn-login mt-2">
                <i class="fas fa-sign-in-alt me-2"></i>Login
            </button>
            <!-- Reset Password Button -->
<a href="reset_password.php" class="btn btn-outline-secondary mt-3 w-100">
    <i class="fas fa-unlock-alt me-2"></i>Reset Password
</a>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>