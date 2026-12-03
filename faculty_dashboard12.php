<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] != 'faculty') {
    header("Location: login.php");
    exit();
}

$faculty_id = $_SESSION['user_id'];
$message = "";

// Booking submission logic
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $hall_id = $_POST['hall_id'];
    $from_date = $_POST['from_date'];
    $to_date = $_POST['to_date'];
    $from_time = $_POST['from_time'];
    $to_time = $_POST['to_time'];
    $purpose = $_POST['purpose'];
    $remarks = $_POST['remarks'];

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
    (faculty_id, hall_id, from_date, to_date, from_time, to_time, purpose, remarks, status)
    VALUES ($faculty_id, $hall_id, '$from_date', '$to_date', '$from_time', '$to_time', '$purpose', '$remarks', 'Approved')";

       
        if ($conn->query($insert_sql)) {
            $message = "✅ Booking request submitted successfully.";
        } else {
            $message = "❌ Failed to submit booking request.";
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
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Welcome, <?= $_SESSION['user_name'] ?></h3>
        <a href="logout.php" class="btn btn-outline-secondary">Logout</a>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header">Book a Lecture Hall</div>
        <div class="card-body">
            <?php if ($message): ?>
                <div class="alert alert-info"><?= $message ?></div>
            <?php endif; ?>

            <form method="POST" class="row g-3">
                <div class="col-md-4">
                    <label>Lecture Hall</label>
                    <select name="hall_id" class="form-select" required>
                        <option value="">Select</option>
                        <?php while ($row = $halls->fetch_assoc()): ?>
                            <option value="<?= $row['id'] ?>"><?= $row['hall_name'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label>From Date</label>
                    <input type="date" name="from_date" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label>To Date</label>
                    <input type="date" name="to_date" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label>From Time</label>
                    <input type="time" name="from_time" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label>To Time</label>
                    <input type="time" name="to_time" class="form-control" required>
                </div>
                <div class="col-md-8">
                    <label>Purpose</label>
                    <input type="text" name="purpose" class="form-control" required>
                </div>
                <div class="col-md-12">
                    <label>Remarks</label>
                    <textarea name="remarks" class="form-control"></textarea>
                </div>
                <div class="col-md-12">
                    <button type="submit" class="btn btn-primary">Submit Booking Request</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow mb-4">
        <div class="card-header">Your Booking History</div>
        <div class="card-body">
            <table class="table table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Hall</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Purpose</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $history->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['hall_name'] ?></td>
                            <td><?= $row['from_date'] ?> to <?= $row['to_date'] ?></td>
                            <td><?= $row['from_time'] ?> to <?= $row['to_time'] ?></td>
                            <td><?= $row['purpose'] ?></td>
                            <td><span class="badge bg-<?= $row['status'] == 'Approved' ? 'success' : ($row['status'] == 'Rejected' ? 'danger' : 'warning') ?>"><?= $row['status'] ?></span></td>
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
        <div class="card-header d-flex justify-content-between">
            <span>All Faculty Upcoming Bookings</span>
            <form method="GET" class="d-flex">
                <select name="filter" class="form-select" onchange="this.form.submit()">
                    <option value="next_week" <?= ($filter == 'next_week') ? 'selected' : '' ?>>Next Week</option>
                    <option value="next_month" <?= ($filter == 'next_month') ? 'selected' : '' ?>>Next Month</option>
                    <option value="all" <?= ($filter == 'all') ? 'selected' : '' ?>>All Upcoming</option>
                </select>
                <input type="hidden" name="history_page" value="<?= $history_page ?>">
            </form>
        </div>
        <div class="card-body">
            <table class="table table-bordered table-striped table-hover">
                <thead class="table-secondary">
                    <tr>
                        <th>Faculty</th>
                        <th>Hall</th>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Purpose</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $upcoming_bookings->fetch_assoc()): ?>
                        <tr>
                            <td><?= htmlspecialchars($row['faculty_name']) ?></td>
                            <td><?= htmlspecialchars($row['hall_name']) ?></td>
                            <td><?= $row['from_date'] ?> to <?= $row['to_date'] ?></td>
                            <td><?= $row['from_time'] ?> to <?= $row['to_time'] ?></td>
                            <td><?= htmlspecialchars($row['purpose']) ?></td>
                            <td><span class="badge bg-<?= $row['status'] == 'Approved' ? 'success' : ($row['status'] == 'Rejected' ? 'danger' : 'warning') ?>"><?= $row['status'] ?></span></td>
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
</body>
</html>
