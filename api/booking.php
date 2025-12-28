<?php
include '../config/database.php';

// basic headers for API response
header('Content-Type: application/json');

function send_response($status, $data, $conn){
    echo json_encode(['status' => $status, 'data' => $data]);
    mysqli_close($conn);
    exit;
}

function validate_length($value, $min, $max, $field_name, $conn){
    $length = strlen($value);
    if($length < $min || $length > $max){
        send_response('error', "$field_name must be between $min and $max characters", $conn);
    }
}

function validate_range($value, $min, $max, $field_name, $conn){
    if($value < $min || $value > $max){
        send_response('error', "$field_name must be between $min and $max", $conn);
    }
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

$required_fields = ['flight_id', 'user_name', 'user_email', 'user_phone', 'passengers'];
foreach($required_fields as $field){
    if(!isset($_POST[$field]) || trim($_POST[$field]) === ''){
        send_response('error', 'All fields are required', $conn);
    }
}

$flight_id = trim($_POST['flight_id']);
$user_name = trim($_POST['user_name']);
$user_email = trim($_POST['user_email']);
$user_phone = trim($_POST['user_phone']);
$passengers = trim($_POST['passengers']);

if(!is_numeric($flight_id) || !is_numeric($passengers)){
    send_response('error', 'Invalid data format', $conn);
}

validate_range($passengers, 1, 10, 'Passengers', $conn);
validate_length($user_name, 2, 100, 'Name', $conn);
validate_email($user_email, $conn);
validate_phone($user_phone, $conn);

$check_stmt = $conn->prepare("SELECT id, from_city, to_city, price FROM flights WHERE id = ?");
$check_stmt->bind_param("i", $flight_id);
$check_stmt->execute();
$flight_result = $check_stmt->get_result();

if($flight_result->num_rows == 0){
    $check_stmt->close();
    send_response('error', 'Flight not found', $conn);
}

$flight_data = $flight_result->fetch_assoc();
$check_stmt->close();

$insert_stmt = $conn->prepare("INSERT INTO bookings (flight_id, user_name, user_email, user_phone, passengers, status) VALUES (?, ?, ?, ?, ?, 'confirmed')");
$insert_stmt->bind_param("isssi", $flight_id, $user_name, $user_email, $user_phone, $passengers);

if(!$insert_stmt->execute()){
    $insert_stmt->close();
    error_log("Booking failed for flight $flight_id, user: $user_email - " . $conn->error);
    send_response('error', 'Booking failed. Please try again.', $conn);
}

$booking_id = $insert_stmt->insert_id;
$insert_stmt->close();

$response = [
    'status' => 'success', 
    'data' => 'Booking successful', 
    'booking_id' => $booking_id
];

echo json_encode($response);
mysqli_close($conn);
?>