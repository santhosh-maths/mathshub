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
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #3157d5;
            --primary-dark: #233fa3;
            --ink: #17233c;
            --muted: #71809a;
            --line: #e8edf5;
            --surface: #ffffff;
            --page: #f4f7fc;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background: var(--page);
            color: var(--ink);
            font-family: Inter, "Segoe UI", Arial, sans-serif;
            min-height: 100vh;
        }

        .navbar-custom {
            background:
                radial-gradient(circle at 82% 10%, rgba(116, 164, 255, .36), transparent 28%),
                linear-gradient(120deg, #172b62, #3157d5 72%, #426ee8);
            color: white;
            padding: 24px 0 46px;
            box-shadow: 0 12px 30px rgba(31, 57, 123, .16);
        }

        .brand-mark {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 46px;
            height: 46px;
            margin-right: 13px;
            border: 1px solid rgba(255, 255, 255, .24);
            border-radius: 14px;
            background: rgba(255, 255, 255, .13);
            font-size: 1.15rem;
        }

        .navbar-custom h3 {
            font-size: 1.2rem;
            font-weight: 700;
            letter-spacing: -.02em;
        }

        .navbar-custom p,
        .navbar-custom small {
            color: rgba(255, 255, 255, .76);
        }

        .profile-mark {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: rgba(255, 255, 255, .18);
            font-size: 1.1rem;
        }

        .navbar-custom .btn {
            border-radius: 10px;
            padding: 9px 14px;
            font-weight: 600;
        }

        .dashboard-content {
            max-width: 1240px;
            margin-top: -22px;
            position: relative;
        }

        .card {
            overflow: hidden;
            border-radius: 16px;
            background: var(--surface);
            box-shadow: 0 8px 26px rgba(33, 54, 91, .06);
            margin-bottom: 22px;
            border: none;
        }

        .card-header {
            background: var(--surface);
            color: var(--ink);
            font-size: 1rem;
            font-weight: 700;
            border-bottom: 1px solid var(--line);
            padding: 19px 22px;
        }

        .card-header > i,
        .card-header div > i {
            color: var(--primary-color);
        }

        .card-body {
            padding: 22px;
        }

        .form-label,
        form label {
            color: #46536b;
            font-size: .88rem;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .btn-primary {
            background: linear-gradient(115deg, var(--primary-color), #4773e8);
            border: none;
            border-radius: 10px;
            padding: 11px 18px;
            font-weight: 600;
            box-shadow: 0 5px 12px rgba(49, 87, 213, .19);
            transition: transform .18s ease, box-shadow .18s ease;
        }

        .btn-primary:hover {
            background: linear-gradient(115deg, var(--primary-dark), var(--primary-color));
            box-shadow: 0 7px 16px rgba(49, 87, 213, .25);
            transform: translateY(-1px);
        }

        .form-control,
        .form-select {
            min-height: 44px;
            border-radius: 9px;
            border: 1px solid #dce3ee;
            padding: 10px 12px;
            color: var(--ink);
            background-color: #fff;
        }

        textarea.form-control {
            min-height: 96px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(49, 87, 213, .12);
        }

        .form-control::placeholder {
            color: #9aa5b7;
        }

        .table {
            margin-bottom: 0;
            vertical-align: middle;
        }

        .table thead th {
            padding: 12px 14px;
            border-bottom: 1px solid var(--line);
            background: #f6f8fc;
            color: #58667d;
            font-size: .78rem;
            font-weight: 700;
            letter-spacing: .035em;
            text-transform: uppercase;
            white-space: nowrap;
        }

        .table tbody td {
            padding: 14px;
            border-color: #edf1f6;
            color: #46536b;
            font-size: .9rem;
        }

        .table tbody tr:last-child td {
            border-bottom: 0;
        }

        .table-hover tbody tr:hover {
            background-color: #f8faff;
        }

        .badge {
            padding: 7px 10px;
            border-radius: 30px;
            font-size: .76rem;
            font-weight: 700;
        }

        .badge.bg-success {
            background-color: #e6f7ef !important;
            color: #16834f;
        }

        .badge.bg-danger {
            background-color: #fff0ef !important;
            color: #c6463d;
        }

        .badge.bg-warning {
            background-color: #fff5dc !important;
            color: #946200;
        }

        .table-dark th {
            background: #f6f8fc;
            color: #58667d;
        }

        .table-secondary th {
            background: #f6f8fc;
            color: #58667d;
        }

        .pagination .page-link {
            margin: 0 3px;
            border: 1px solid var(--line);
            border-radius: 8px;
            color: var(--primary-color);
            font-size: .88rem;
        }

        .pagination {
            justify-content: flex-end;
            margin-top: 16px;
        }

        .pagination .active .page-link {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            color: #fff;
        }

        .pagination .page-link:hover {
            background: #edf2ff;
            color: var(--primary-dark);
        }

        .alert {
            border: 0;
            border-radius: 10px;
            padding: 13px 15px;
        }

        .highlight-row {
            background-color: #fff;
        }

        .input-group-text {
            border-color: #dce3ee;
            background: #f6f8fc;
            color: var(--muted);
        }

        footer {
            margin-top: 28px !important;
            border-top: 1px solid var(--line);
            background: transparent !important;
        }

        footer p {
            color: var(--muted) !important;
            font-size: .85rem;
        }

        @media (max-width: 767.98px) {
            .navbar-custom {
                padding: 18px 0 40px;
            }

            .navbar-custom .container > .d-flex {
                align-items: flex-start !important;
                gap: 18px;
            }

            .navbar-custom .d-flex.align-items-center {
                flex-wrap: wrap;
                justify-content: flex-end;
                gap: 8px;
            }

            .navbar-custom .me-3 {
                margin-right: 0 !important;
            }

            .dashboard-content {
                padding-left: 14px;
                padding-right: 14px;
            }

            .card-header,
            .card-body {
                padding: 16px;
            }

            .card-header.justify-content-between {
                align-items: flex-start !important;
                flex-direction: column;
                gap: 14px;
            }

            .card-header form,
            .card-header .input-group {
                width: 100%;
            }

            .table-responsive {
                margin: 0 -4px;
            }
        }
    </style>
</head>
<body>
<div class="navbar-custom">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <div class="d-flex align-items-center">
                    <span class="brand-mark"><i class="fas fa-graduation-cap"></i></span>
                    <div>
                        <h3 class="mb-1">Faculty Portal</h3>
                        <p class="mb-0">Lecture Hall Booking System</p>
                    </div>
                </div>
            </div>
            <div class="d-flex align-items-center">
                <span class="profile-mark me-3"><i class="fas fa-user"></i></span>
                <div class="me-3 text-end">
                    <h5 class="mb-1">Welcome, <?= $_SESSION['user_name'] ?></h5>
                    <small>Faculty Member</small>
                </div>
                <a href="logout.php" class="btn btn-light btn-sm">
                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                </a>
            </div>
        </div>
    </div>
</div>

<main class="container dashboard-content py-3">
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
                    <label class="form-label"><i class="fas fa-building me-1"></i> Lecture Hall</label>
                    <select name="hall_id" class="form-select" required>
                        <option value="">Select Hall</option>
                        <?php while ($row = $halls->fetch_assoc()): ?>
                            <option value="<?= $row['id'] ?>"><?= $row['hall_name'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label"><i class="fas fa-calendar me-1"></i> From Date</label>
                    <input type="date" name="from_date" class="form-control" min="<?= $current_date ?>" max="<?= $max_date ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label"><i class="fas fa-calendar-check me-1"></i> To Date</label>
                    <input type="date" name="to_date" class="form-control" min="<?= $current_date ?>" max="<?= $max_date ?>" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label"><i class="fas fa-clock me-1"></i> From Time</label>
                    <input type="time" name="from_time" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label"><i class="fas fa-hourglass-end me-1"></i> To Time</label>
                    <input type="time" name="to_time" class="form-control" required>
                </div>
                 <div class="col-md-4">
                <label class="form-label"><i class="fas fa-phone me-1"></i> Contact Number</label>
                <input type="tel" name="contact_number" class="form-control" pattern="[0-9]{10}" placeholder="10-digit mobile number">
            </div>
            <div class="col-md-4">
                <label class="form-label"><i class="fas fa-envelope me-1"></i> Email</label>
                <input type="email" name="email" class="form-control" placeholder="Contact email for this booking">
            </div>
                <div class="col-md-8">
                    <label class="form-label"><i class="fas fa-tasks me-1"></i> Purpose</label>
                    <input type="text" name="purpose" class="form-control" required placeholder="Purpose for booking">
                </div>
                <div class="col-md-12">
                    <label class="form-label"><i class="fas fa-comment-alt me-1"></i> Remarks</label>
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
            <div class="table-responsive">
            <table class="table table-hover">
                <thead class="table-light">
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
            </div>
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
            <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover">
                <thead class="table-light">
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
            </div>
            <nav><ul class="pagination">
                <?php for ($i = 1; $i <= $total_all_pages; $i++): ?>
                    <li class="page-item <?= ($all_page == $i) ? 'active' : '' ?>">
                        <a class="page-link" href="?filter=<?= $filter ?>&all_page=<?= $i ?>&history_page=<?= $history_page ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
            </ul></nav>
        </div>
    </div>
</main>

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