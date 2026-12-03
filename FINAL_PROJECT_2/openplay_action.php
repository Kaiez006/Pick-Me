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
$action = $_POST['action'] ?? '';
$session_id = $_POST['session_id'] ?? '';

if ($action === 'join') {
    $slots = (int)($_POST['slots'] ?? 1);
    if ($slots < 1) {
        $slots = 1;
    }

    // Check max players and currently booked slots
    $sqlMax = "SELECT max_players FROM pickme_openplay WHERE session_id = '$session_id'";
    $resMax = sqlsrv_query($connect, $sqlMax);
    $maxRow = sqlsrv_fetch_array($resMax, SQLSRV_FETCH_ASSOC);
    $max_players = (int)($maxRow['max_players'] ?? 0);

    $sqlCount = "SELECT SUM(slots_reserved) AS total_booked FROM pickme_openplay_roster WHERE session_id = '$session_id'";
    $resCount = sqlsrv_query($connect, $sqlCount);
    $countRow = sqlsrv_fetch_array($resCount, SQLSRV_FETCH_ASSOC);
    $booked = (int)($countRow['total_booked'] ?? 0);

    $remaining = $max_players - $booked;
    if ($slots > $remaining) {
        die("Only $remaining slot(s) remaining for this session. <a href='openplay.php'>Go Back</a>");
    }

    // Check if user already joined this session
    $sqlCheck = "SELECT roster_id, slots_reserved FROM pickme_openplay_roster
                 WHERE session_id = '$session_id' AND Acc_No = '$acc_no'";
    $resCheck = sqlsrv_query($connect, $sqlCheck);
    $existing = sqlsrv_fetch_array($resCheck, SQLSRV_FETCH_ASSOC);

    if ($existing) {
        $newTotal = (int)$existing['slots_reserved'] + $slots;
        $roster_id = $existing['roster_id'];
        $sqlUpdate = "UPDATE pickme_openplay_roster SET slots_reserved = '$newTotal' WHERE roster_id = '$roster_id'";
        sqlsrv_query($connect, $sqlUpdate);
    } else {
        $sqlInsert = "INSERT INTO pickme_openplay_roster (session_id, Acc_No, slots_reserved)
                      VALUES ('$session_id', '$acc_no', '$slots')";
        sqlsrv_query($connect, $sqlInsert);
    }

} elseif ($action === 'leave') {
    $sqlLeave = "DELETE FROM pickme_openplay_roster WHERE session_id = '$session_id' AND Acc_No = '$acc_no'";
    sqlsrv_query($connect, $sqlLeave);
}

header("Location: openplay.php");
exit();
?>