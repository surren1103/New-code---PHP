<?php

session_start();

error_reporting(E_ALL ^ E_NOTICE ^ E_WARNING);

include('widget.php');

header('Content-Type: application/json');

// Check login
if (!isset($_SESSION['empuserid_login']) || $_SESSION['empuserid_login'] == '') {

    echo json_encode([
        'status' => false,
        'message' => 'Staff session not found'
    ]);

    exit;
}


// Get FCM token
$fcm_token = $_POST['fcm_token'] ?? '';

if ($fcm_token == '') {

    echo json_encode([
        'status' => false,
        'message' => 'FCM token is empty'
    ]);

    exit;
}


// Get logged-in staff ID
$emp_user_id = $_SESSION['empuserid_login'];


// Check whether token already exists
$check_sql = "
    SELECT id
    FROM staff_fcm_tokens
    WHERE fcm_token = ?
    LIMIT 1
";

$stmt = mysqli_prepare(
    $GLOBALS["__CIS_MYSQLI"],
    $check_sql
);

mysqli_stmt_bind_param(
    $stmt,
    "s",
    $fcm_token
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);


// If token already exists, update staff ID
if (mysqli_num_rows($result) > 0) {

    $update_sql = "
        UPDATE staff_fcm_tokens
        SET emp_user_id = ?
        WHERE fcm_token = ?
    ";

    $update_stmt = mysqli_prepare(
        $GLOBALS["__CIS_MYSQLI"],
        $update_sql
    );

    mysqli_stmt_bind_param(
        $update_stmt,
        "ss",
        $emp_user_id,
        $fcm_token
    );

    mysqli_stmt_execute($update_stmt);

}
// Otherwise insert new token
else {

    $insert_sql = "
        INSERT INTO staff_fcm_tokens
        (emp_user_id, fcm_token)
        VALUES (?, ?)
    ";

    $insert_stmt = mysqli_prepare(
        $GLOBALS["__CIS_MYSQLI"],
        $insert_sql
    );

    mysqli_stmt_bind_param(
        $insert_stmt,
        "ss",
        $emp_user_id,
        $fcm_token
    );

    mysqli_stmt_execute($insert_stmt);
}


echo json_encode([
    'status' => true,
    'message' => 'FCM token saved successfully'
]);

?>