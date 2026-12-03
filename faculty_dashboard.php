<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'faculty') {
    header("Location: login.php");
    exit();
}

$faculty_id = $_SESSION['user_id'];
$message = "";

// Setting date restrictions - current date to next 6 days
$current_date = date('Y-m-d');
$max_date = date('Y-m-d', strtotime('+14 days'));

// Booking submission logic
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $hall_id = $_POST['hall_id'];
    $from_date = $_POST['from_date'];
    $to_date = $_POST['to_date'];
    $from_time = $_POST['from_time'];
    $to_time = $_POST['to_time'];
    $purpose = $_POST['purpose'];
    $remarks = $_POST['remarks'];
    $contact_number = $_POST['contact_number'] ?? null;
    $email = $_POST['email'] ?? null;

    // Validate date is within allowed range
    if (strtotime($from_date) < strtotime($current_date) || strtotime($from_date) > strtotime($max_date) ||
        strtotime($to_date) < strtotime($current_date) || strtotime($to_date) > strtotime($max_date)) {
        $message = "⚠️ Booking dates must be within the next 7 days.";
    } else {
        $check_sql = "SELECT * FROM booking_requests 
            WHERE hall_id = $hall_id 
            AND status IN ('Approved', 'Pending')
            AND (
                (from_date <= '$to_date' AND to_date >= '$from_date')
            )
            AND (
                (from_time < '$to_time' AND to_time > '$from_time')
            )";

        $check_result = $conn->query($check_sql);

        if ($check_result && $check_result->num_rows > 0) {
            $message = "⚠️ This lecture hall is already booked for the selected date and time.";
        } else {
           $insert_sql = "INSERT INTO booking_requests 
        (faculty_id, hall_id, from_date, to_date, from_time, to_time, contact_number, email, purpose, remarks)
        VALUES ($faculty_id, $hall_id, '$from_date', '$to_date', '$from_time', '$to_time', " . 
        ($contact_number ? "'$contact_number'" : "NULL") . ", " .
        ($email ? "'$email'" : "NULL") . ", '$purpose', '$remarks')";

           
            if ($conn->query($insert_sql)) {
                $message = "✅ Booking request submitted successfully.";
            } else {
                $message = "❌ Failed to submit booking request.";
            }
        }
    }
}

// Pagination Settings
$limit = 5;
$history_page = isset($_GET['history_page']) ? (int)$_GET['history_page'] : 1;
$history_offset = ($history_page - 1) * $limit;

$all_page = isset($_GET['all_page']) ? (int)$_GET['all_page'] : 1;
$all_offset = ($all_page - 1) * $limit;

// Fetch lecture halls
$halls = $conn->query("SELECT * FROM lecture_halls");

// Booking history with pagination
$total_history = $conn->query("SELECT COUNT(*) AS total FROM booking_requests WHERE faculty_id = $faculty_id")->fetch_assoc()['total'];
$total_history_pages = ceil($total_history / $limit);
$history = $conn->query("SELECT b.*, l.hall_name 
                         FROM booking_requests b 
                         JOIN lecture_halls l ON b.hall_id = l.id 
                         WHERE b.faculty_id = $faculty_id 
                         ORDER BY b.created_at DESC LIMIT $limit OFFSET $history_offset");

// Filter logic
$today = date('Y-m-d');
$filter = $_GET['filter'] ?? 'next_week';

if ($filter == 'next_week') {
    $end_date = date('Y-m-d', strtotime('+7 days'));
    $where_clause = "b.from_date BETWEEN '$today' AND '$end_date'";
} elseif ($filter == 'next_month') {
    $end_date = date('Y-m-d', strtotime('+30 days'));
    $where_clause = "b.from_date BETWEEN '$today' AND '$end_date'";
} else {
    $where_clause = "b.from_date >= '$today'";
}

// Total records for pagination
$count_sql = "SELECT COUNT(*) AS total FROM booking_requests b WHERE $where_clause";
$total_all = $conn->query($count_sql)->fetch_assoc()['total'];
$total_all_pages = ceil($total_all / $limit);

$sql = "SELECT b.*, l.hall_name, f.name AS faculty_name
        FROM booking_requests b
        JOIN lecture_halls l ON b.hall_id = l.id
        JOIN faculty f ON b.faculty_id = f.id
        WHERE $where_clause
        ORDER BY b.from_date ASC, b.from_time ASC
        LIMIT $limit OFFSET $all_offset";
$upcoming_bookings = $conn->query($sql);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Faculty Dashboard - Lecture Hall Booking</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #858796;
            --success-color: #1cc88a;
            --info-color: #36b9cc;
            --warning-color: #f6c23e;
            --danger-color: #e74a3b;
            --light-color: #f8f9fc;
            --dark-color: #5a5c69;
        }
        
        body {
            background-color: #f0f5ff;
            font-family: 'Nunito', sans-serif;
        }
        
        .navbar-custom {
            background: linear-gradient(135deg, var(--primary-color), #224abe);
            padding: 15px 0;
            color: white;
            border-radius: 0 0 10px 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .card {
            border-radius: 10px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
            margin-bottom: 25px;
            border: none;
        }
        
        .card-header {
            background: linear-gradient(to right, var(--primary-color), #6889FF);
            color: white;
            font-weight: bold;
            border-radius: 10px 10px 0 0 !important;
            padding: 15px 20px;
        }
        
        .btn-primary {
            background: linear-gradient(to right, var(--primary-color), #6889FF);
            border: none;
            box-shadow: 0 2px 4px rgba(78, 115, 223, 0.3);
        }
        
        .btn-primary:hover {
            background: linear-gradient(to right, #4262c5, #5070e6);
            transform: translateY(-1px);
        }
        
        .form-control, .form-select {
            border-radius: 8px;
            border: 1px solid #d1d3e2;
            padding: 10px 15px;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25);
        }
        
        .table {
            border-radius: 8px;
            overflow: hidden;
        }
        
        .badge {
            padding: 6px 12px;
            border-radius: 30px;
            font-weight: 600;
        }
        
        .pagination .page-link {
            color: white;
            border-radius: 5px;
            margin: 0 2px;
        }
        
        .pagination .active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .icon-card {
            display: inline-block;
            width: 40px;
            height: 40px;
            background-color: rgba(78, 115, 223, 0.1);
            border-radius: 8px;
            text-align: center;
            line-height: 40px;
            margin-right: 10px;
            color: var(--primary-color);
        }
        
        .table thead th {
            background-color: #eaecf4;
            color: #5a5c69;
            font-weight: 700;
            border-top: none;
        }
        
        .highlight-row {
            background-color: #f8f9fc;
        }
        
        .highlight-row:hover {
            background-color: #eaecf4;
            transition: all 0.2s;
        }
        
        .alert {
            border-radius: 8px;
            border-left: 4px solid;
        }
        
        .alert-info {
            border-left-color: var(--info-color);
        }
        
        .alert-success {
            border-left-color: var(--success-color);
        }
        
        .alert-warning {
            border-left-color: var(--warning-color);
        }
        
        .alert-danger {
            border-left-color: var(--danger-color);
        }
    </style>
</head>
<body>
<div class="navbar-custom">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <h3 class="mb-0"><i class="fas fa-graduation-cap me-2"></i>Faculty Portal</h3>
                <p class="mb-0">Lecture Hall Booking System</p>
            </div>
            <div class="d-flex align-items-center">
                <div class="me-3 text-end">
                    <h5 class="mb-0">Welcome, <?= $_SESSION['user_name'] ?></h5>
                    <small>Faculty Member</small>
                </div>
                <a href="logout.php" class="btn btn-light btn-sm">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </div>
</div>

<div class="container py-3">
    <div class="card shadow">
        <div class="card-header d-flex align-items-center">
            <i class="fas fa-calendar-plus fa-lg me-2"></i> Book a Lecture Hall
        </div>
        <div class="card-body">
            <?php if ($message): ?>
                <?php
                    $alertClass = "info";
                    $iconClass = "info-circle";
                    
                    if (strpos($message, "✅") !== false) {
                        $alertClass = "success";
                        $iconClass = "check-circle";
                    } elseif (strpos($message, "⚠️") !== false) {
                        $alertClass = "warning";
                        $iconClass = "exclamation-triangle";
                    } elseif (strpos($message, "❌") !== false) {
                        $alertClass = "danger";
                        $iconClass = "times-circle";
                    }
                ?>
                <div class="alert alert-<?= $alertClass ?> d-flex align-items-center">
                    <i class="fas fa-<?= $iconClass ?> me-2"></i>
                    <?= $message ?>
                </div>
            <?php endif; ?>

            <form method="POST" class="row g-3">
                <div class="col-md-4">
                    <label><i class="fas fa-building me-1"></i> Lecture Hall</label>
                    <select name="hall_id" class="form-select" required>
                        <option value="">Select Hall</option>
                        <?php while ($row = $halls->fetch_assoc()): ?>
                            <option value="<?= $row['id'] ?>"><?= $row['hall_name'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label><i class="fas fa-calendar me-1"></i> From Date</label>
                    <input type="date" name="from_date" class="form-control" min="<?= $current_date ?>" max="<?= $max_date ?>" required>
                </div>
                <div class="col-md-4">
                    <label><i class="fas fa-calendar-check me-1"></i> To Date</label>
                    <input type="date" name="to_date" class="form-control" min="<?= $current_date ?>" max="<?= $max_date ?>" required>
                </div>
                <div class="col-md-4">
                    <label><i class="fas fa-clock me-1"></i> From Time</label>
                    <input type="time" name="from_time" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label><i class="fas fa-hourglass-end me-1"></i> To Time</label>
                    <input type="time" name="to_time" class="form-control" required>
                </div>
                 <div class="col-md-4">
                <label><i class="fas fa-phone me-1"></i> Contact Number</label>
                <input type="tel" name="contact_number" class="form-control" pattern="[0-9]{10}" placeholder="10-digit mobile number">
            </div>
            <div class="col-md-4">
                <label><i class="fas fa-envelope me-1"></i> Email</label>
                <input type="email" name="email" class="form-control" placeholder="Contact email for this booking">
            </div>
                <div class="col-md-8">
                    <label><i class="fas fa-tasks me-1"></i> Purpose</label>
                    <input type="text" name="purpose" class="form-control" required placeholder="Purpose for booking">
                </div>
                <div class="col-md-12">
                    <label><i class="fas fa-comment-alt me-1"></i> Remarks</label>
                    <textarea name="remarks" class="form-control" placeholder="Optional remarks"></textarea>
                </div>
                <div class="col-md-12">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane me-1"></i> Submit Booking Request
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow">
        <div class="card-header d-flex align-items-center">
            <i class="fas fa-history fa-lg me-2"></i> Your Booking History
        </div>
        <div class="card-body">
            <table class="table table-hover">
                <thead class="table-dark">
                    <tr>
                        <th><i class="fas fa-building me-1"></i> Hall</th>
                        <th><i class="fas fa-calendar-alt me-1"></i> Date</th>
                        <th><i class="fas fa-clock me-1"></i> Time</th>
                        <th><i class="fas fa-tasks me-1"></i> Purpose</th>
                        <th><i class="fas fa-info-circle me-1"></i> Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $history->fetch_assoc()): ?>
                        <tr class="highlight-row">
                            <td><?= $row['hall_name'] ?></td>
                            <td><?= $row['from_date'] ?> to <?= $row['to_date'] ?></td>
                            <td><?= $row['from_time'] ?> to <?= $row['to_time'] ?></td>
                            <td><?= $row['purpose'] ?></td>
                            <td>
                                <?php if($row['status'] == 'Approved'): ?>
                                    <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> <?= $row['status'] ?></span>
                                <?php elseif($row['status'] == 'Rejected'): ?>
                                    <span class="badge bg-danger"><i class="fas fa-times-circle me-1"></i> <?= $row['status'] ?></span>
                                <?php else: ?>
                                    <span class="badge bg-warning"><i class="fas fa-clock me-1"></i> <?= $row['status'] ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <nav><ul class="pagination">
                <?php for ($i = 1; $i <= $total_history_pages; $i++): ?>
                    <li class="page-item <?= ($history_page == $i) ? 'active' : '' ?>">
                        <a class="page-link" href="?history_page=<?= $i ?>&filter=<?= $filter ?>&all_page=<?= $all_page ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul></nav>
        </div>
    </div>

    <div class="card shadow">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <i class="fas fa-calendar-week fa-lg me-2"></i> All Faculty Upcoming Bookings
            </div>
            <form method="GET" class="d-flex">
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-filter"></i></span>
                    <select name="filter" class="form-select" onchange="this.form.submit()">
                        <option value="next_week" <?= ($filter == 'next_week') ? 'selected' : '' ?>>Next Week</option>
                        <option value="next_month" <?= ($filter == 'next_month') ? 'selected' : '' ?>>Next Month</option>
                        <option value="all" <?= ($filter == 'all') ? 'selected' : '' ?>>All Upcoming</option>
                    </select>
                </div>
                <input type="hidden" name="history_page" value="<?= $history_page ?>">
            </form>
        </div>
        <div class="card-body">
            <table class="table table-bordered table-striped table-hover">
                <thead class="table-secondary">
                    <tr>
                        <th><i class="fas fa-user me-1"></i> Faculty</th>
                        <th><i class="fas fa-building me-1"></i> Hall</th>
                        <th><i class="fas fa-calendar-alt me-1"></i> Date</th>
                        <th><i class="fas fa-clock me-1"></i> Time</th>
                        <th><i class="fas fa-tasks me-1"></i> Purpose</th>
                        <th><i class="fas fa-info-circle me-1"></i> Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $upcoming_bookings->fetch_assoc()): ?>
                        <tr class="highlight-row">
                            <td><?= htmlspecialchars($row['faculty_name']) ?></td>
                            <td><?= htmlspecialchars($row['hall_name']) ?></td>
                            <td><?= $row['from_date'] ?> to <?= $row['to_date'] ?></td>
                            <td><?= $row['from_time'] ?> to <?= $row['to_time'] ?></td>
                            <td><?= htmlspecialchars($row['purpose']) ?></td>
                            <td>
                                <?php if($row['status'] == 'Approved'): ?>
                                    <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> <?= $row['status'] ?></span>
                                <?php elseif($row['status'] == 'Rejected'): ?>
                                    <span class="badge bg-danger"><i class="fas fa-times-circle me-1"></i> <?= $row['status'] ?></span>
                                <?php else: ?>
                                    <span class="badge bg-warning"><i class="fas fa-clock me-1"></i> <?= $row['status'] ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
            <nav><ul class="pagination">
                <?php for ($i = 1; $i <= $total_all_pages; $i++): ?>
                    <li class="page-item <?= ($all_page == $i) ? 'active' : '' ?>">
                        <a class="page-link" href="?filter=<?= $filter ?>&all_page=<?= $i ?>&history_page=<?= $history_page ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul></nav>
        </div>
    </div>
</div>

<footer class="bg-white text-center py-3 mt-3">
    <div class="container">
        <p class="text-muted mb-0">© 2025 Lecture Hall Booking System | <i class="fas fa-graduation-cap"></i> Faculty Portal</p>
    </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
<script>
// Add client-side date validation to ensure dates are within the allowed range
document.addEventListener('DOMContentLoaded', function() {
    const fromDateInput = document.querySelector('input[name="from_date"]');
    const toDateInput = document.querySelector('input[name="to_date"]');
    
    // Set today as minimum date and today+6 days as maximum date
    const today = new Date();
    const maxDate = new Date();
    maxDate.setDate(today.getDate() + 14);
    
    // Format dates for input fields
    const formatDate = (date) => {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    };
    
    // Set min and max attributes
    fromDateInput.min = formatDate(today);
    fromDateInput.max = formatDate(maxDate);
    toDateInput.min = formatDate(today);
    toDateInput.max = formatDate(maxDate);
    
    // Add change event to from_date to update to_date min value
    fromDateInput.addEventListener('change', function() {
        if (this.value) {
            toDateInput.min = this.value;
        } else {
            toDateInput.min = formatDate(today);
        }
    });
    
    // Add form submission validation
    const bookingForm = document.querySelector('form');
    bookingForm.addEventListener('submit', function(e) {
        const fromDate = new Date(fromDateInput.value);
        const toDate = new Date(toDateInput.value);
        
        if (toDate < fromDate) {
            e.preventDefault();
            alert('To Date cannot be earlier than From Date');
        }
    });
});
</script>
</body>
</html>