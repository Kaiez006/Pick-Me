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

// RBAC Check: Only Admin / Facility Managers allowed
if (!isset($_SESSION['Acc_No']) || ($_SESSION['role'] ?? '') !== 'Admin') {
    die("Access Denied. Facility Manager / Admin privileges required. <a href='login.html'>Log In</a>");
}

$admin_acc_no = $_SESSION['Acc_No'];
$action = $_POST['action'] ?? '';

// 1. Register New Pickleball Venue (with Cover Photo Upload)
if ($action === 'create_venue') {
    $venue_name = $_POST['venue_name'] ?? '';
    $city = $_POST['city'] ?? '';
    $address = $_POST['address'] ?? '';
    $court_environment = $_POST['court_environment'] ?? '';
    $open_time = $_POST['open_time'] ?? '06:00';
    $close_time = $_POST['close_time'] ?? '22:00';

    $destination = "UPLOADS/";
    if (!is_dir($destination)) {
        mkdir($destination, 0777, true);
    }

    $cover_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
        $filename = time() . '_' . basename($_FILES['image']['name']);
        $targetfilepath = $destination . $filename;
        $ALLOWFILE = array('jpg', 'jpeg', 'png', 'jfif');
        $filetype = strtolower(pathinfo($targetfilepath, PATHINFO_EXTENSION));

        if (in_array($filetype, $ALLOWFILE)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetfilepath)) {
                $cover_path = $targetfilepath;
            }
        }
    }

    $sql = "INSERT INTO pickme_venues
            (venue_name, city, address, court_environment, open_time, close_time, cover_image, admin_acc_no)
            VALUES
            ('$venue_name', '$city', '$address', '$court_environment', '$open_time', '$close_time', '$cover_path', '$admin_acc_no')";
    $res = sqlsrv_query($connect, $sql);
    if ($res === false) {
        die(print_r(sqlsrv_errors(), true));
    }

// 2. Create or Edit Court Rental (with Court Photo Upload)
} elseif ($action === 'save_court') {
    $court_id = $_POST['court_id'] ?? '';
    $venue_id = $_POST['venue_id'] ?? '';
    $court_name = $_POST['court_name'] ?? '';
    $surface_type = $_POST['surface_type'] ?? '';
    $hourly_rate = $_POST['hourly_rate'] ?? 0;
    $status = $_POST['status'] ?? 'Available';

    $destination = "UPLOADS/";
    if (!is_dir($destination)) {
        mkdir($destination, 0777, true);
    }

    $court_image_path = '';
    if (isset($_FILES['court_image']) && $_FILES['court_image']['error'] === 0) {
        $filename = time() . '_' . basename($_FILES['court_image']['name']);
        $targetfilepath = $destination . $filename;
        $ALLOWFILE = array('jpg', 'jpeg', 'png', 'jfif');
        $filetype = strtolower(pathinfo($targetfilepath, PATHINFO_EXTENSION));

        if (in_array($filetype, $ALLOWFILE)) {
            if (move_uploaded_file($_FILES['court_image']['tmp_name'], $targetfilepath)) {
                $court_image_path = $targetfilepath;
            }
        }
    }

    if ($court_id !== '') {
        if ($court_image_path !== '') {
            $sql = "UPDATE pickme_courts
                    SET venue_id = '$venue_id', court_name = '$court_name', surface_type = '$surface_type',
                        hourly_rate = '$hourly_rate', status = '$status', court_image = '$court_image_path'
                    WHERE court_id = '$court_id'";
        } else {
            $sql = "UPDATE pickme_courts
                    SET venue_id = '$venue_id', court_name = '$court_name', surface_type = '$surface_type',
                        hourly_rate = '$hourly_rate', status = '$status'
                    WHERE court_id = '$court_id'";
        }
    } else {
        $sql = "INSERT INTO pickme_courts (venue_id, court_name, surface_type, hourly_rate, status, court_image)
                VALUES ('$venue_id', '$court_name', '$surface_type', '$hourly_rate', '$status', '$court_image_path')";
    }
    $res = sqlsrv_query($connect, $sql);
    if ($res === false) {
        die(print_r(sqlsrv_errors(), true));
    }

// 3. Delete Court Rental
} elseif ($action === 'delete_court') {
    $court_id = $_POST['court_id'] ?? '';
    sqlsrv_query($connect, "DELETE FROM pickme_blocked_hours WHERE court_id = '$court_id'");
    sqlsrv_query($connect, "DELETE FROM pickme_courts WHERE court_id = '$court_id'");

// 4. Block Unavailable Hours (Maintenance / Holidays)
} elseif ($action === 'block_hours') {
    $court_id = $_POST['court_id'] ?? '';
    $block_date = $_POST['block_date'] ?? '';
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $reason = $_POST['reason'] ?? '';

    $sql = "INSERT INTO pickme_blocked_hours (court_id, block_date, start_time, end_time, reason)
            VALUES ('$court_id', '$block_date', '$start_time', '$end_time', '$reason')";
    $res = sqlsrv_query($connect, $sql);
    if ($res === false) {
        die(print_r(sqlsrv_errors(), true));
    }

// 5. Unblock Unavailable Hours
} elseif ($action === 'unblock_hours') {
    $block_id = $_POST['block_id'] ?? '';
    sqlsrv_query($connect, "DELETE FROM pickme_blocked_hours WHERE block_id = '$block_id'");

// 6. Create or Edit Open Play Session
} elseif ($action === 'save_openplay') {
    $session_id = $_POST['session_id'] ?? '';
    $court_id = $_POST['court_id'] ?? '';
    $title = $_POST['title'] ?? '';
    $skill_level = $_POST['skill_level'] ?? '';
    $session_date = $_POST['session_date'] ?? '';
    $max_players = $_POST['max_players'] ?? 16;
    $start_time = $_POST['start_time'] ?? '';
    $end_time = $_POST['end_time'] ?? '';
    $fee_per_player = $_POST['fee_per_player'] ?? 0;

    if ($session_id !== '') {
        $sql = "UPDATE pickme_openplay
                SET court_id = '$court_id', title = '$title', skill_level = '$skill_level',
                    session_date = '$session_date', max_players = '$max_players',
                    start_time = '$start_time', end_time = '$end_time', fee_per_player = '$fee_per_player'
                WHERE session_id = '$session_id'";
    } else {
        $sql = "INSERT INTO pickme_openplay
                (court_id, title, skill_level, session_date, max_players, start_time, end_time, fee_per_player)
                VALUES
                ('$court_id', '$title', '$skill_level', '$session_date', '$max_players', '$start_time', '$end_time', '$fee_per_player')";
    }
    $res = sqlsrv_query($connect, $sql);
    if ($res === false) {
        die(print_r(sqlsrv_errors(), true));
    }

// 7. Delete Open Play Session
} elseif ($action === 'delete_openplay') {
    $session_id = $_POST['session_id'] ?? '';
    sqlsrv_query($connect, "DELETE FROM pickme_openplay_roster WHERE session_id = '$session_id'");
    sqlsrv_query($connect, "DELETE FROM pickme_openplay WHERE session_id = '$session_id'");
}

header("Location: manager_dashboard.php");
exit();
?>