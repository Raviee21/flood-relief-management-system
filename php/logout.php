<?php
// User Logout Handler
 
session_start();
header("Content-Type: application/json");
$method = $_SERVER["REQUEST_METHOD"];
if ($method == "POST") {
    session_destroy();
    echo json_encode(array(
        "status" => "success",
        "message" => "Logged out successfully"
    ));
}
?>