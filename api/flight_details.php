<?php
include '../config/database.php';

// basic headers for API response
header('Content-Type: application/json');

function send_response($status, $data, $conn){
    echo json_encode(['status' => $status, 'data' => $data]);
    mysqli_close($conn);
    exit;
}

function validate_id($id, $conn){
    if(!is_numeric($id)){
        send_response('error', 'Invalid flight ID', $conn);
    }
    if($id < 1 || $id > 999999){
        send_response('error', 'Flight ID out of range', $conn);
    }
}

if(!isset($_GET['id']) || empty($_GET['id'])){
    send_response('error', 'Flight ID is required', $conn);
}

$id = trim($_GET['id']);
validate_id($id, $conn);

$stmt = $conn->prepare("SELECT * FROM flights WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    $stmt->close();
    send_response('error', 'Flight not found', $conn);
}

$flight = $result->fetch_assoc();
$stmt->close();

$response = ['status' => 'success', 'flight' => $flight];
echo json_encode($response);
mysqli_close($conn);
?>