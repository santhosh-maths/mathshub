<?php
require_once 'db.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: text/csv');
header('Content-Disposition: attachment;filename=booking_records.csv');

$output = fopen('php://output', 'w');

fputcsv($output, ['Booking ID', 'Faculty Name', 'Room', 'From Date', 'To Date', 'From Time', 'To Time', 'Contact Number', 'Email', 'Purpose', 'Status']);

$query = "
    SELECT 
        b.id, 
        f.name AS faculty_name, 
        r.hall_name AS room, 
        b.from_date, 
        b.to_date, 
        b.from_time, 
        b.to_time, 
        b.contact_number, 
        b.email, 
        b.purpose, 
        b.status
    FROM booking_requests b
    LEFT JOIN faculty f ON b.faculty_id = f.id
    LEFT JOIN lecture_halls r ON b.hall_id = r.id
";

$result = mysqli_query($conn, $query);

if (!$result) {
    fputcsv($output, ['Query Error: ' . mysqli_error($conn)]);
    fclose($output);
    exit;
}

if (mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        fputcsv($output, [
            $row['id'],
            $row['faculty_name'] ?? 'N/A',
            $row['room'] ?? 'N/A',
            $row['from_date'],
            $row['to_date'],
            $row['from_time'],
            $row['to_time'],
            $row['contact_number'],
            $row['email'],
            $row['purpose'],
            $row['status']
        ]);
    }
} else {
    fputcsv($output, ['No records found']);
}

fclose($output);
exit;
?>
