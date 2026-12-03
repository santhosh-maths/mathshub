<?php
session_start();
require 'db.php';

// Ensure only admin can delete
if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $booking_id = intval($_GET['id']);

    // Optional: Check if the booking exists before deleting
    $check = $conn->prepare("SELECT * FROM booking_requests WHERE id = ?");
    $check->bind_param("i", $booking_id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        $stmt = $conn->prepare("DELETE FROM booking_requests WHERE id = ?");
        $stmt->bind_param("i", $booking_id);
        $stmt->execute();
        $stmt->close();

        $_SESSION['success_message'] = "Booking deleted successfully.";
    } else {
        $_SESSION['error_message'] = "Booking not found.";
    }
    $check->close();
} else {
    $_SESSION['error_message'] = "Invalid booking ID.";
}

// Redirect back to admin dashboard
header("Location: admin_dashboard.php");
exit();
