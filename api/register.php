<?php
include '../config/database.php';

// basic headers for API response
header('Content-Type: application/json');

function send_response($status, $data, $conn) {
    echo json_encode(['status' => $status, 'data' => $data]);
    mysqli_close($conn);
    exit;
}

function validate_email($email, $conn) {
    $length = strlen($email);
    if($length < 5 || $length > 100){
        send_response('error', 'Email format is not valid. Please check and try again.', $conn);
    }
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        send_response('error', 'Invalid email format. Please enter a valid email address.', $conn);
    }
}

function validate_phone($phone, $conn) {
    $length = strlen($phone);
    if($length < 10 || $length > 15){
        send_response('error', 'Phone number should be 10-15 digits long.', $conn);
    }
    if(!preg_match('/^[0-9+\-\s()]+$/', $phone)){
        send_response('error', 'Phone number contains invalid characters.', $conn);
    }
}

function validate_password_strength($password, $conn) {
    if(strlen($password) < 8){
        send_response('error', 'Your password is too short. Please use at least 8 characters.', $conn);
    }
    if(!preg_match('/[0-9]/', $password)){
        send_response('error', 'Weak password: must include at least one number.', $conn);
    }
    if(!preg_match('/[A-Z]/', $password)){
        send_response('error', 'Weak password: must include at least one uppercase letter.', $conn);
    }
}

if(!isset($_POST['email']) || !isset($_POST['phone']) || !isset($_POST['password'])){
    send_response('error', 'All fields are required.', $conn);
}

$email = trim($_POST['email']);
$phone = trim($_POST['phone']);
$password = $_POST['password'];

validate_email($email, $conn);
validate_phone($phone, $conn);
validate_password_strength($password, $conn);

$stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows > 0){
    $stmt->close();
    send_response('error', 'This email is already registered. Try logging in instead.', $conn);
}
$stmt->close();

$hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

$insert_stmt = $conn->prepare("INSERT INTO users (email, phone, password) VALUES (?, ?, ?)");
$insert_stmt->bind_param("sss", $email, $phone, $hashed_password);

if($insert_stmt->execute()){
    $user_id = $insert_stmt->insert_id;
    $insert_stmt->close();
    
    $response = ['status' => 'success', 'data' => 'Registration successful', 'user_id' => $user_id];
    echo json_encode($response);
    mysqli_close($conn);
}else{
    $insert_stmt->close();
    error_log("Registration failed for email: $email - " . $conn->error);
    send_response('error', 'Something went wrong. Please try again.', $conn);
}
?>