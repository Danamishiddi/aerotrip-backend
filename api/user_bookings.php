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

if(!isset($_GET['email']) || empty($_GET['email'])){
    send_response('error', 'Email parameter is required', $conn);
}

$user_email = trim($_GET['email']);

validate_email($user_email, $conn);

$stmt = $conn->prepare("SELECT b.*, f.from_city, f.to_city, f.departure_time, f.arrival_time, 
                        f.flight_date, f.price, f.class 
                        FROM bookings b 
                        INNER JOIN flights f ON b.flight_id = f.id 
                        WHERE b.user_email = ? 
                        ORDER BY b.booking_date DESC");
$stmt->bind_param("s", $user_email);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    $stmt->close();
    send_response('error', 'No bookings found', $conn);
}

$bookings = [];
while($row = $result->fetch_assoc()){
    $bookings[] = $row;
}

$stmt->close();

echo json_encode(['status' => 'success', 'bookings_data' => $bookings]);
mysqli_close($conn);
?>