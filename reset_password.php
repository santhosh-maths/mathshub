<?php
require 'db.php';
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $currentPassword = trim($_POST['current_password']);
    $newPassword = trim($_POST['new_password']);
    $confirmPassword = trim($_POST['confirm_password']);

    // Check in faculty table
    $sql = "SELECT id, password FROM faculty WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $faculty = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($faculty && $faculty['password'] === $currentPassword) {
        $userId = $faculty['id'];
        $userType = 'faculty';
        $table = 'faculty';
    } else {
        // Check in admin table
        $sql = "SELECT id, password FROM admin WHERE username = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $admin = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($admin && $admin['password'] === $currentPassword) {
            $userId = $admin['id'];
            $userType = 'admin';
            $table = 'admin';
        } else {
            $message = "Invalid username/email or current password.";
        }
    }

    // If user found and validated, update password
    if (empty($message)) {
        if ($newPassword !== $confirmPassword) {
            $message = "New passwords do not match.";
        } else {
            $update = "UPDATE $table SET password = ? WHERE id = ?";
            $stmt = $conn->prepare($update);
            $stmt->bind_param("si", $newPassword, $userId);
            if ($stmt->execute()) {
    // Optional: You can briefly show success before redirecting
    header("Refresh: 2; URL=login.php");
    $message = "Password successfully updated. Redirecting to login...";
} else {
    $message = "Failed to update password.";
}

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Reset Password</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(to right, #f8f9fc, #e2e6ea);
        }
        .reset-container {
            max-width: 450px;
            margin: 80px auto;
            padding: 30px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .btn-update {
            background: #4e73df;
            color: white;
            font-weight: 600;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="reset-container">
        <h4 class="text-center mb-4">Reset Password</h4>
        <?php if ($message): ?>
            <div class="alert alert-info"><?= $message ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label>Email or Username</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Current Password</label>
                <input type="password" name="current_password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>New Password</label>
                <input type="password" name="new_password" class="form-control" required>
            </div>
            <div class="mb-3">
                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-update w-100">Update Password</button>
        </form>
    </div>
</div>
</body>
</html>
