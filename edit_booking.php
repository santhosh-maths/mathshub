<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$id = $_GET['id'] ?? 0;
$id = intval($id);

// Fetch current booking data
$stmt = $conn->prepare("SELECT * FROM booking_requests WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$booking = $result->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $from_date = $_POST['from_date'];
    $to_date = $_POST['to_date'];
    $from_time = $_POST['from_time'];
    $to_time = $_POST['to_time'];
    $purpose = $_POST['purpose'];
    $status = $_POST['status'];
    $remarks = $_POST['remarks'];

    $stmt = $conn->prepare("UPDATE booking_requests SET from_date=?, to_date=?, from_time=?, to_time=?, purpose=?, status=?, remarks=? WHERE id=?");
    $stmt->bind_param("sssssssi", $from_date, $to_date, $from_time, $to_time, $purpose, $status, $remarks, $id);
    $stmt->execute();
    header("Location: admin_dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Booking</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #1cc88a;
            --accent-color: #f6c23e;
            --danger-color: #e74a3b;
            --info-color: #36b9cc;
        }
        
        body {
            background-color: #f8f9fc;
        }
        
        .card {
            border-left: 4px solid var(--primary-color);
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-color), var(--info-color));
            color: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 25px;
        }
        
        .btn-gradient {
            background: linear-gradient(135deg, var(--primary-color), #2e59d9);
            border: none;
            color: white;
            transition: all 0.3s;
        }
        
        .btn-gradient:hover {
            background: linear-gradient(135deg, #2e59d9, var(--primary-color));
            transform: translateY(-2px);
        }
        
        .btn-secondary-gradient {
            background: linear-gradient(135deg, #858796, #6e707e);
            border: none;
            color: white;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25);
        }
        
        .input-group-text {
            background-color: var(--primary-color);
            color: white;
            border: none;
            width: 40px;
            justify-content: center;
        }
        
        .status-pending {
            background-color: #f6c23e;
            color: #fff;
        }
        
        .status-approved {
            background-color: #1cc88a;
            color: #fff;
        }
        
        .status-rejected {
            background-color: #e74a3b;
            color: #fff;
        }
    </style>
</head>
<body>
<div class="container mt-5">
    <div class="page-header text-center">
        <h2><i class="fas fa-edit me-2"></i>Edit Booking Request</h2>
        <p class="lead">Update booking details and status</p>
    </div>
    
    <div class="card p-4">
        <form method="POST">
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label fw-bold"><i class="fas fa-calendar-day me-2 text-primary"></i>From Date</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                            <input type="date" name="from_date" class="form-control" value="<?= $booking['from_date'] ?>" required>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label fw-bold"><i class="fas fa-calendar-check me-2 text-primary"></i>To Date</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-calendar-alt"></i></span>
                            <input type="date" name="to_date" class="form-control" value="<?= $booking['to_date'] ?>" required>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label fw-bold"><i class="fas fa-clock me-2 text-primary"></i>From Time</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-hourglass-start"></i></span>
                            <input type="time" name="from_time" class="form-control" value="<?= $booking['from_time'] ?>" required>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label fw-bold"><i class="fas fa-clock me-2 text-primary"></i>To Time</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-hourglass-end"></i></span>
                            <input type="time" name="to_time" class="form-control" value="<?= $booking['to_time'] ?>" required>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold"><i class="fas fa-file-alt me-2 text-primary"></i>Purpose</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-tasks"></i></span>
                    <input type="text" name="purpose" class="form-control" value="<?= htmlspecialchars($booking['purpose']) ?>" required>
                </div>
            </div>
            
            <div class="mb-3">
                <label class="form-label fw-bold"><i class="fas fa-tag me-2 text-primary"></i>Status</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-check-circle"></i></span>
                    <select name="status" class="form-select">
                        <option value="Pending" <?= $booking['status'] == 'Pending' ? 'selected' : '' ?> class="status-pending">Pending</option>
                        <option value="Approved" <?= $booking['status'] == 'Approved' ? 'selected' : '' ?> class="status-approved">Approved</option>
                        <option value="Rejected" <?= $booking['status'] == 'Rejected' ? 'selected' : '' ?> class="status-rejected">Rejected</option>
                    </select>
                </div>
            </div>
            
            <div class="mb-4">
                <label class="form-label fw-bold"><i class="fas fa-comment-alt me-2 text-primary"></i>Remarks</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-comments"></i></span>
                    <textarea name="remarks" class="form-control" rows="3"><?= htmlspecialchars($booking['remarks']) ?></textarea>
                </div>
            </div>
            
            <div class="d-flex justify-content-between mt-4">
                <button type="submit" class="btn btn-gradient px-4 py-2">
                    <i class="fas fa-save me-2"></i>Update Booking
                </button>
                <a href="admin_dashboard.php" class="btn btn-secondary-gradient px-4 py-2">
                    <i class="fas fa-times me-2"></i>Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>