<?php
include '../config/database.php';

// basic headers for API response
header('Content-Type: application/json');

function send_response($status, $data, $conn){
    echo json_encode(['status' => $status, 'data' => $data]);
    mysqli_close($conn);
    exit;
}

function validate_email($email, $conn){
    $length = strlen($email);
    if($length < 5 || $length > 100){
        send_response('error', 'Email must be between 5 and 100 characters', $conn);
    }
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        send_response('error', 'Invalid email format', $conn);
    }
}

function validate_phone($phone, $conn){
    $length = strlen($phone);
    if($length < 10 || $length > 15){
        send_response('error', 'Phone number must be between 10 and 15 characters', $conn);
    }
    if(!preg_match('/^[0-9+\-\s()]+$/', $phone)){
        send_response('error', 'Phone number contains invalid characters', $conn);
    }
}

function validate_password_strength($password, $conn){
    if(strlen($password) < 8){
        send_response('error', 'Password must be at least 8 characters', $conn);
    }
    if(!preg_match('/[0-9]/', $password)){
        send_response('error', 'Password must contain at least one number', $conn);
    }
    if(!preg_match('/[A-Z]/', $password)){
        send_response('error', 'Password must contain at least one uppercase letter', $conn);
    }
}

if(!isset($_POST['email']) || !isset($_POST['phone']) || !isset($_POST['new_password'])){
    send_response('error', 'All fields are required', $conn);
}

$email = trim($_POST['email']);
$phone = trim($_POST['phone']);
$new_password = $_POST['new_password'];

validate_email($email, $conn);
validate_phone($phone, $conn);
validate_password_strength($new_password, $conn);

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ? AND phone = ?");
$stmt->bind_param("ss", $email, $phone);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    $stmt->close();
    error_log("Password reset attempt failed for email: $email - user not found");
    send_response('error', 'Email or phone incorrect', $conn);
}

$stmt->close();

$hashed_password = password_hash($new_password, PASSWORD_BCRYPT, ['cost' => 12]);

$update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
$update_stmt->bind_param("ss", $hashed_password, $email);

if(!$update_stmt->execute()){
    $update_stmt->close();
    error_log("Password reset failed for email: $email - " . $conn->error);
    send_response('error', 'Failed to reset password. Please try again.', $conn);
}

$update_stmt->close();

$response = ['status' => 'success', 'data' => 'Password reset successfully'];
echo json_encode($response);
mysqli_close($conn);
?>