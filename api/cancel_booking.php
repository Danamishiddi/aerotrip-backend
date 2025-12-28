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

if(!isset($_POST['booking_id']) || !isset($_POST['user_email'])){
    send_response('error', 'All fields are required', $conn);
}

$booking_id = trim($_POST['booking_id']);
$user_email = trim($_POST['user_email']);

if(!is_numeric($booking_id)){
    send_response('error', 'Invalid booking ID', $conn);
}

validate_email($user_email, $conn);

$check_stmt = $conn->prepare("SELECT id, status FROM bookings WHERE id = ? AND user_email = ?");
$check_stmt->bind_param("is", $booking_id, $user_email);
$check_stmt->execute();
$result = $check_stmt->get_result();

if($result->num_rows == 0){
    $check_stmt->close();
    send_response('error', 'Booking not found', $conn);
}

$booking = $result->fetch_assoc();
$check_stmt->close();

if($booking['status'] == 'cancelled'){
    send_response('error', 'Booking already cancelled', $conn);
}

$update_stmt = $conn->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ?");
$update_stmt->bind_param("i", $booking_id);

if(!$update_stmt->execute()){
    $update_stmt->close();
    error_log("Cancel booking failed for booking_id: $booking_id, email: $user_email - " . $conn->error);
    send_response('error', 'Failed to cancel booking. Please try again.', $conn);
}

$update_stmt->close();

$response = ['status' => 'success', 'data' => 'Booking cancelled successfully'];
echo json_encode($response);
mysqli_close($conn);
?>