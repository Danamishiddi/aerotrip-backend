<?php
include '../config/database.php';

// basic headers for API response
header('Content-Type: application/json');

function send_response($status, $data, $conn){
    echo json_encode(['status' => $status, 'data' => $data]);
    mysqli_close($conn);
    exit;
}

function validate_length($value, $max, $field_name, $conn){
    if(strlen($value) > $max){
        send_response('error', "$field_name is too long", $conn);
    }
}

$conditions = [];
$params = [];
$types = "";

$base_query = "SELECT * FROM flights";

if(isset($_GET['from']) && !empty($_GET['from'])){
    $from = trim($_GET['from']);
    validate_length($from, 10, 'From airport code', $conn);
    $conditions[] = "from_code = ?";
    $params[] = $from;
    $types .= "s";
}

if(isset($_GET['to']) && !empty($_GET['to'])){
    $to = trim($_GET['to']);
    validate_length($to, 10, 'To airport code', $conn);
    $conditions[] = "to_code = ?";
    $params[] = $to;
    $types .= "s";
}

if(isset($_GET['class']) && !empty($_GET['class'])){
    $class = trim($_GET['class']);
    validate_length($class, 50, 'Class name', $conn);
    $conditions[] = "class = ?";
    $params[] = $class;
    $types .= "s";
}

if(count($conditions) > 0){
    $base_query .= " WHERE " . implode(" AND ", $conditions);
}

$stmt = $conn->prepare($base_query);

if(count($params) > 0){
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    $stmt->close();
    send_response('error', 'No flights found', $conn);
}

$flights = [];
while($row = $result->fetch_assoc()){
    $flights[] = $row;
}

$stmt->close();

$response = ['status' => 'success', 'flights' => $flights];
echo json_encode($response);
mysqli_close($conn);
?>