<?php
// Database connection configuration 
$conn = mysqli_connect('localhost', 'root', '', 'floodrelief');
if (!$conn) {
    header('Content-Type: application/json');
    echo json_encode(array('status' => 'error', 'message' => 'Database connection failed'));
    exit;
}
?>