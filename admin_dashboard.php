<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$filters = [];
$params = [];
$where = "WHERE 1";

// Handle filters
if (!empty($_GET['faculty'])) {
    $where .= " AND b.faculty_id = ?";
    $filters[] = $_GET['faculty'];
}
if (!empty($_GET['hall'])) {
    $where .= " AND b.hall_id = ?";
    $filters[] = $_GET['hall'];
}
if (!empty($_GET['status'])) {
    $where .= " AND b.status = ?";
    $filters[] = $_GET['status'];
}
if (!empty($_GET['purpose'])) {
    $where .= " AND b.purpose LIKE ?";
    $filters[] = '%' . $_GET['purpose'] . '%';
}
if (!empty($_GET['from_date']) && !empty($_GET['to_date'])) {
    $where .= " AND b.from_date BETWEEN ? AND ?";
    $filters[] = $_GET['from_date'];
    $filters[] = $_GET['to_date'];
}

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$offset = ($page - 1) * $limit;

// Count total records
$count_sql = "SELECT COUNT(*) FROM booking_requests b $where";
$stmt = $conn->prepare($count_sql);
if ($filters) {
    $types = str_repeat("s", count($filters));
    $stmt->bind_param($types, ...$filters);
}
$stmt->execute();
$stmt->bind_result($total_records);
$stmt->fetch();
$stmt->close();
$total_pages = ceil($total_records / $limit);

// Fetch booking records
$sql = "SELECT b.*, f.name AS faculty_name, l.hall_name 
        FROM booking_requests b
        JOIN faculty f ON b.faculty_id = f.id
        JOIN lecture_halls l ON b.hall_id = l.id
        $where
        ORDER BY b.from_date DESC, b.from_time DESC
        LIMIT ? OFFSET ?";
$filters[] = $limit;
$filters[] = $offset;
$stmt = $conn->prepare($sql);
$types = str_repeat("s", count($filters) - 2) . "ii";
$stmt->bind_param($types, ...$filters);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - Lecture Booking</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #4e73df;
            --secondary: #858796;
            --success: #1cc88a;
            --info: #36b9cc;
            --warning: #f6c23e;
            --danger: #e74a3b;
            --light: #f8f9fc;
            --dark: #5a5c69;
            --purple: #6f42c1;
            --pink: #e83e8c;
            --orange: #fd7e14;
            --teal: #20c9a6;
        }
        
        body {
            background-color: #f0f5ff;
            font-family: 'Nunito', sans-serif;
        }
        
        .admin-header {
            background: linear-gradient(90deg, var(--primary), #224abe);
            padding: 1.5rem;
            border-radius: 0 0 15px 15px;
            color: white;
            margin-bottom: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        
        .card {
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            border: none;
            margin-bottom: 1.5rem;
        }
        
        .card-header {
            background: linear-gradient(90deg, var(--primary), #6889FF);
            color: white;
            font-weight: 700;
            border-radius: 12px 12px 0 0 !important;
            padding: 1rem 1.5rem;
        }
        
        .table {
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .table th {
            background-color: #f1f5fe;
            color: var(--dark);
            font-weight: 600;
            border-top: none;
            padding: 1rem 0.75rem;
        }
        
        .table td {
            vertical-align: middle;
            padding: 0.75rem;
        }
        
        .table-striped tbody tr:nth-of-type(odd) {
            background-color: rgba(78, 115, 223, 0.05);
        }
        
        .table-bordered {
            border: none;
        }
        
        .table-bordered th,
        .table-bordered td {
            border: 1px solid #e3e6f0;
        }
        
        .btn-primary {
            background: linear-gradient(90deg, var(--primary), #6889FF);
            border: none;
            border-radius: 30px;
            padding: 0.5rem 1.5rem;
            box-shadow: 0 3px 5px rgba(78, 115, 223, 0.2);
        }
        
        .btn-primary:hover {
            background: linear-gradient(90deg, #395eca, #5679f9);
            transform: translateY(-1px);
        }
        
        .btn-warning {
            background: linear-gradient(90deg, var(--warning), #f8d87e);
            border: none;
            color: #5a5c69;
            font-weight: 600;
        }
        
        .btn-danger {
            background: linear-gradient(90deg, var(--danger), #f17970);
            border: none;
        }
        
        .btn-outline-danger {
            border-color: var(--danger);
            color: var(--danger);
            border-radius: 30px;
            padding: 0.5rem 1.5rem;
        }
        
        .btn-outline-danger:hover {
            background-color: var(--danger);
            color: white;
        }
        
        .form-select, .form-control {
            border-radius: 10px;
            padding: 0.6rem 1rem;
            border: 1px solid #d1d3e2;
            font-size: 0.9rem;
        }
        
        .form-select:focus, .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.25rem rgba(78, 115, 223, 0.25);
        }
        
        .pagination {
            margin-top: 1.5rem;
        }
        
        .pagination .page-item.active .page-link {
            background-color: var(--primary);
            border-color: var(--primary);
        }
        
        .pagination .page-link {
            color: white;
            border-radius: 5px;
            margin: 0 3px;
        }
        
        .pagination .page-link:hover {
            background-color: #eaecf4;
        }
        
        .filter-card {
            border-left: 4px solid var(--primary);
        }
        
        .status-pending {
            background-color: rgba(246, 194, 62, 0.2);
            color: #9d7e2e;
            border-radius: 30px;
            padding: 0.3rem 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-approved {
            background-color: rgba(28, 200, 138, 0.2);
            color: #169872;
            border-radius: 30px;
            padding: 0.3rem 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-rejected {
            background-color: rgba(231, 74, 59, 0.2);
            color: #b83c30;
            border-radius: 30px;
            padding: 0.3rem 0.8rem;
            font-weight: 600;
            display: inline-block;
        }
        
        .actions-column {
            width: 150px;
        }
        
        .btn-action {
            border-radius: 50px;
            padding: 0.25rem 0.75rem;
            margin: 0 2px;
            font-size: 0.85rem;
        }
        
        .fa, .fas, .far {
            margin-right: 5px;
        }
        
        .dashboard-info {
            margin-bottom: 1.5rem;
        }
        
        .dashboard-info h4 {
            margin-bottom: 0;
            color: #4e73df;
            font-weight: 700;
        }
        
        .dashboard-info p {
            margin-bottom: 0;
            color: #858796;
        }
    </style>
</head>
<body>
<div class="admin-header">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h2 class="m-0"><i class="fas fa-chalkboard-teacher me-2"></i>Admin Dashboard</h2>
                <p class="m-0">Lecture Hall Booking Management System</p>
            </div>
            <div class="col-md-6 text-end">
                <div class="d-flex justify-content-end align-items-center">
                    <div class="me-3">
                        <h5 class="m-0">Admin Control Panel</h5>
                        <small>Manage all lecture hall bookings</small>
                    </div>
                    <a href="logout.php" class="btn btn-outline-light">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container">
    <div class="dashboard-info d-flex justify-content-between align-items-center">
        <div>
            <h4><i class="fas fa-calendar-check me-2"></i>Booking Management</h4>
            <p>Filter and manage all lecture hall reservation requests</p>
        </div>
        <div class="text-end">
            <span class="badge bg-primary p-2">Total Bookings: <?= $total_records ?></span>
        </div>
    </div>

    <div class="card filter-card mb-4">
        <div class="card-header">
            <i class="fas fa-filter me-2"></i>Filter Options
        </div>
        <div class="card-body">
            <form class="row g-3" method="GET">
                <div class="col-md-2">
                    <label><i class="fas fa-user-tie me-1"></i>Faculty</label>
                    <select name="faculty" class="form-select">
                        <option value=""><i class="fas fa-users"></i> All</option>
                        <?php
                        $faculty_res = $conn->query("SELECT id, name FROM faculty ORDER BY name");
                        while ($f = $faculty_res->fetch_assoc()) {
                            $selected = ($_GET['faculty'] ?? '') == $f['id'] ? 'selected' : '';
                            echo "<option value='{$f['id']}' $selected>{$f['name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label><i class="fas fa-door-open me-1"></i>Lecture Hall</label>
                    <select name="hall" class="form-select">
                        <option value="">All</option>
                        <?php
                        $hall_res = $conn->query("SELECT id, hall_name FROM lecture_halls ORDER BY hall_name");
                        while ($h = $hall_res->fetch_assoc()) {
                            $selected = ($_GET['hall'] ?? '') == $h['id'] ? 'selected' : '';
                            echo "<option value='{$h['id']}' $selected>{$h['hall_name']}</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label><i class="fas fa-clipboard-check me-1"></i>Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <?php
                        $statuses = ['Pending', 'Approved', 'Rejected'];
                        $statusIcons = ['clock', 'check-circle', 'times-circle'];
                        foreach ($statuses as $index => $s) {
                            $selected = ($_GET['status'] ?? '') == $s ? 'selected' : '';
                            echo "<option value='$s' $selected><i class='fas fa-{$statusIcons[$index]}'></i> $s</option>";
                        }
                        ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label><i class="fas fa-tasks me-1"></i>Purpose</label>
                    <input type="text" name="purpose" class="form-control" value="<?= $_GET['purpose'] ?? '' ?>" placeholder="Search purpose">
                </div>
                <div class="col-md-2">
                    <label><i class="fas fa-calendar-alt me-1"></i>From Date</label>
                    <input type="date" name="from_date" class="form-control" value="<?= $_GET['from_date'] ?? '' ?>">
                </div>
                <div class="col-md-2">
                    <label><i class="fas fa-calendar-check me-1"></i>To Date</label>
                    <input type="date" name="to_date" class="form-control" value="<?= $_GET['to_date'] ?? '' ?>">
                </div>
                <div class="col-md-12 d-grid">
                    <button class="btn btn-primary">
                        <i class="fas fa-search me-2"></i>Apply Filters
                    </button>
                </div>
            </form>
        </div>
    </div>
    <a href="export_csv.php" class="btn btn-success mb-3">
    <i class="fa fa-download"></i> Export CSV
</a>


    <div class="card">
        <div class="card-header">
            <i class="fas fa-list-alt me-2"></i>Booking Records
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                    <tr>
                        <th><i class="fas fa-hashtag me-1"></i>#</th>
                        <th><i class="fas fa-user-tie me-1"></i>Faculty</th>
                        <th><i class="fas fa-door-open me-1"></i>Hall</th>
                        <th><i class="fas fa-calendar-alt me-1"></i>Date</th>
                        <th><i class="fas fa-clock me-1"></i>Time</th>
                        <th><i class="fas fa-phone me-1"></i>Contact</th>
                        <th><i class="fas fa-envelope me-1"></i>Email</th>
                        <th><i class="fas fa-tasks me-1"></i>Purpose</th>
                        <th><i class="fas fa-info-circle me-1"></i>Status</th>
                        <th><i class="fas fa-comment-alt me-1"></i>Remarks</th>
                        <th class="actions-column"><i class="fas fa-cogs me-1"></i>Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    $count = $offset + 1;
                    while ($row = $result->fetch_assoc()) {
                        $statusClass = "";
                        $statusIcon = "";
                        
                        switch($row['status']) {
                            case 'Pending':
                                $statusClass = "status-pending";
                                $statusIcon = "clock";
                                break;
                            case 'Approved':
                                $statusClass = "status-approved";
                                $statusIcon = "check-circle";
                                break;
                            case 'Rejected':
                                $statusClass = "status-rejected";
                                $statusIcon = "times-circle";
                                break;
                        }
                        
                        echo "<tr>
                                <td>{$count}</td>
                                <td>{$row['faculty_name']}</td>
                                <td>{$row['hall_name']}</td>
                                <td>{$row['from_date']} to {$row['to_date']}</td>
                                <td>{$row['from_time']} to {$row['to_time']}</td>
                                <td>{$row['contact_number']}</td>
                                <td>{$row['email']}</td>
                                <td>{$row['purpose']}</td>
                                <td><span class='{$statusClass}'><i class='fas fa-{$statusIcon}'></i> {$row['status']}</span></td>
                                <td>{$row['remarks']}</td>
                                <td>
                                    <a href='edit_booking.php?id={$row['id']}' class='btn btn-warning btn-action'><i class='fas fa-edit'></i>Edit</a>
                                    <a href='delete_booking.php?id={$row['id']}' class='btn btn-danger btn-action' onclick=\"return confirm('Delete this booking?')\"><i class='fas fa-trash-alt'></i>Delete</a>
                                </td>
                              </tr>";
                        $count++;
                    }
                    ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <nav>
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                                <i class="fas fa-chevron-left"></i> Prev
                            </a>
                        </li>
                    <?php endif; ?>
                    
                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                        </li>
                    <?php endfor; ?>
                    
                    <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                                Next <i class="fas fa-chevron-right"></i>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </div>
</div>

<footer class="py-4 mt-5 bg-white">
    <div class="container text-center">
        <p class="text-muted mb-0">© 2025 Admin Dashboard - Lecture Hall Booking Management System</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>