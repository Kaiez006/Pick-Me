<?php
session_start();

$servername = 'MSI\SQLEXPRESS';
$connectionOptions = [
    "Database" => "DLSU",
    "UID" => "",
    "PWD" => ""
];

$connect = sqlsrv_connect($servername, $connectionOptions);
if ($connect == false) {
    die(print_r(sqlsrv_errors(), true));
}

if (!isset($_SESSION['Acc_No'])) {
    header("Location: login.html");
    exit();
}

$acc_no = $_SESSION['Acc_No'];
$court_id = $_POST['court_id'] ?? '';
$hourly_rate = (float)($_POST['hourly_rate'] ?? 0);
$booking_date = $_POST['booking_date'] ?? '';
$start_time = $_POST['start_time'] ?? '';
$end_time = $_POST['end_time'] ?? '';

$start_ts = strtotime($start_time);
$end_ts = strtotime($end_time);
$total_hours = ($end_ts - $start_ts) / 3600;

if ($total_hours <= 0) {
    die("Invalid time window. End time must be later than Start time. <a href='courts.php'>Go Back</a>");
}

// 1. Check Manager Blocked Hours for conflict
$sqlBlock = "SELECT block_id, reason FROM pickme_blocked_hours
             WHERE court_id = '$court_id'
               AND block_date = '$booking_date'
               AND start_time < '$end_time'
               AND end_time > '$start_time'";
$resBlock = sqlsrv_query($connect, $sqlBlock);
$blocked = sqlsrv_fetch_array($resBlock, SQLSRV_FETCH_ASSOC);

if ($blocked) {
    die("Selected time slot is unavailable due to: " . htmlspecialchars($blocked['reason']) . ". <a href='courts.php'>Choose Another Slot</a>");
}

// 2. Check Existing Confirmed Reservations for conflict
$sqlConflict = "SELECT booking_id FROM pickme_bookings
                WHERE court_id = '$court_id'
                  AND booking_date = '$booking_date'
                  AND status <> 'Cancelled'
                  AND start_time < '$end_time'
                  AND end_time > '$start_time'";
$resConflict = sqlsrv_query($connect, $sqlConflict);
$conflict = sqlsrv_fetch_array($resConflict, SQLSRV_FETCH_ASSOC);

if ($conflict) {
    die("That time slot is already reserved by another player. <a href='courts.php'>Choose Another Slot</a>");
}

// 3. Calculate Total & Generate Official Reference Code
$total_amount = $total_hours * $hourly_rate;
$ref_code = "CS-" . date("Ymd", strtotime($booking_date)) . "-" . rand(100, 999);

$sqlInsert = "INSERT INTO pickme_bookings
              (ref_code, Acc_No, court_id, booking_date, start_time, end_time, total_hours, total_amount, status)
              VALUES
              ('$ref_code', '$acc_no', '$court_id', '$booking_date', '$start_time', '$end_time', '$total_hours', '$total_amount', 'Confirmed')";

$resInsert = sqlsrv_query($connect, $sqlInsert);
if ($resInsert === false) {
    die(print_r(sqlsrv_errors(), true));
}

$sqlId = "SELECT MAX(booking_id) AS NewID FROM pickme_bookings WHERE Acc_No = '$acc_no'";
$resId = sqlsrv_query($connect, $sqlId);
$idRow = sqlsrv_fetch_array($resId, SQLSRV_FETCH_ASSOC);
$booking_id = $idRow['NewID'];

header("Location: receipt.php?booking_id=" . $booking_id);
exit();
?>