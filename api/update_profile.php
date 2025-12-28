<?php
include '../config/database.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

function sendError($msg, $conn) {
echo json_encode(['success' => false, 'message' => $msg]);
mysqli_close($conn);
exit;
}

if(isset($_POST['email']) && isset($_POST['current_password'])){
$userEmail = mysqli_real_escape_string($conn, $_POST['email']);
$currentPass = mysqli_real_escape_string($conn, $_POST['current_password']);
$newEmail = isset($_POST['new_email']) ? mysqli_real_escape_string($conn, $_POST['new_email']) : '';
$newPhone = isset($_POST['new_phone']) ? mysqli_real_escape_string($conn, $_POST['new_phone']) : '';
$newPass = isset($_POST['new_password']) ? mysqli_real_escape_string($conn, $_POST['new_password']) : '';
    
$sql = "SELECT * FROM users WHERE email = '$userEmail'";
$result = mysqli_query($conn, $sql);
if($result->num_rows > 0){
$user = $result->fetch_assoc();
if(password_verify($currentPass, $user['password'])){
$changes = [];
if(!empty($newEmail)){
if(strlen($newEmail) < 5 || strlen($newEmail) > 100){
sendError('Email format is not valid. Please check and try again.', $conn);
}
$emailCheck = "SELECT * FROM users WHERE email = '$newEmail' AND email != '$userEmail'";
$emailResult = mysqli_query($conn, $emailCheck);
if($emailResult->num_rows > 0){
sendError('This email is already registered. Try a different one.', $conn);
}
$changes[] = "email = '$newEmail'";
}
if(!empty($newPhone)){
if(strlen($newPhone) < 10 || strlen($newPhone) > 15){
sendError('Phone number length should be 10-15 digits.', $conn);
}
$changes[] = "phone = '$newPhone'";
}       
if(!empty($newPass)){
// validate password strength to avoid weak credentials
if(strlen($newPass) < 8){
sendError('Your new password is too short. Use at least 8 characters.', $conn);
}
if(!preg_match('/[0-9]/', $newPass)){
sendError('Weak password: must include at least one number.', $conn);
}
if(!preg_match('/[A-Z]/', $newPass)){
sendError('Weak password: must include at least one uppercase letter.', $conn);
}
$hashedPass = password_hash($newPass, PASSWORD_DEFAULT);
$changes[] = "password = '$hashedPass'";
}    
if(count($changes) > 0){
$updateQuery = "UPDATE users SET " . implode(", ", $changes) . " WHERE email = '$userEmail'";
if(mysqli_query($conn, $updateQuery)){
$response = ['success' => true, 'message' => 'Profile updated successfully'];
}else{
$response = ['success' => false, 'message' => 'Something went wrong. Please try again.'];
}
}else{
$response = ['success' => false, 'message' => 'No changes detected.'];
}
}else{
sendError('Current password is incorrect.', $conn);
}
}else{
sendError('Account not found.', $conn);
}
}else{
sendError('Email and current password are required.', $conn);
}
echo json_encode($response);
mysqli_close($conn);
?>