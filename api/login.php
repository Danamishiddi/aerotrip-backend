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
        send_response('error', 'Please enter a valid email address.', $conn);
    }
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        send_response('error', 'Invalid email format.', $conn);
    }
}

if(!isset($_POST['email']) || !isset($_POST['password'])){
    send_response('error', 'Email and password are required.', $conn);
}

$email = trim($_POST['email']);
$password = $_POST['password'];

validate_email($email, $conn);

if(strlen($password) < 8){
    send_response('error', 'Password is too short.', $conn);
}

$stmt = $conn->prepare("SELECT id, email, phone, password FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    $stmt->close();
    error_log("Failed login attempt for email: $email - user not found");
    send_response('error', 'Email or password is incorrect.', $conn);
}

$user = $result->fetch_assoc();
$stmt->close();

if(!password_verify($password, $user['password'])){
    error_log("Failed login attempt for email: $email - wrong password");
    send_response('error', 'Email or password is incorrect.', $conn);
}

$response = [
    'status' => 'success',
    'data' => 'Login successful',
    'user' => [
        'id' => $user['id'],
        'email' => $user['email'],
        'phone' => $user['phone']
    ]
];

echo json_encode($response);
mysqli_close($conn);
?>