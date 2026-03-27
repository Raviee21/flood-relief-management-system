<?php
// Admin Account Setup
 
session_start();
header("Content-Type: application/json");
include "db.php";

$method = $_SERVER["REQUEST_METHOD"];
if ($method == "POST") {
    $data     = json_decode(file_get_contents("php://input"), true);
    $adminId  = isset($data["adminId"])  ? intval($data["adminId"]) : 0;
    $fullName = isset($data["fullName"]) ? trim($data["fullName"]) : "";
    $password = isset($data["password"]) ? $data["password"] : "";

    if ($adminId == 0 || $password == "") {
        echo json_encode(array("status" => "error", "message" => "Admin ID and Password are required."));
        exit;
    }

    if (strlen($password) < 6) {
        echo json_encode(array("status" => "error", "message" => "Password must be at least 6 characters."));
        exit;
    }

    // Ensure the account hasn't already been set up.
    $checkResult = mysqli_query($conn, "SELECT adminId, password FROM Admin WHERE adminId='$adminId'");
    $adminRow    = mysqli_fetch_assoc($checkResult);

    if (!$adminRow) {
        echo json_encode(array("status" => "error", "message" => "Admin account not found."));
        exit;
    }

    if ($adminRow["password"] !== null && $adminRow["password"] !== "") {
        echo json_encode(array("status" => "error", "message" => "Account is already set up. Please use the login page."));
        exit;
    }

    $hashedPass  = password_hash($password, PASSWORD_DEFAULT);
    $nameEsc     = mysqli_real_escape_string($conn, $fullName);
    $passEsc     = mysqli_real_escape_string($conn, $hashedPass);

    $updateQuery = "UPDATE Admin SET fullName='$nameEsc', password='$passEsc' WHERE adminId='$adminId'";
    if (mysqli_query($conn, $updateQuery)) {
        // Log the admin in immediately after setup
        $_SESSION["userId"]   = $adminId;
        $_SESSION["role"]     = "admin";
        $_SESSION["fullName"] = $fullName;
        echo json_encode(array(
            "status"   => "success",
            "message"  => "Account setup complete. Welcome!",
            "fullName" => $fullName
        ));
    } else {
        echo json_encode(array("status" => "error", "message" => "Failed to save account details."));
    }
}
mysqli_close($conn);
?>
