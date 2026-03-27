<?php
// Handles login for existing admins and redirects new admins to setup.
 
session_start();
header("Content-Type: application/json");
include "db.php";

$method = $_SERVER["REQUEST_METHOD"];
if ($method == "POST") {
    $data     = json_decode(file_get_contents("php://input"), true);
    $email    = isset($data["email"]) ? trim($data["email"]) : "";
    $password = isset($data["password"]) ? $data["password"] : "";

    if ($email == "" || $password == "") {
        echo json_encode(array("status" => "error", "message" => "Please provide both email and password."));
        exit;
    }

    $emailEsc = mysqli_real_escape_string($conn, $email);
    $result   = mysqli_query($conn,
        "SELECT adminId, fullName, email, password FROM Admin WHERE email='$emailEsc'"
    );
    $adminRow = mysqli_fetch_assoc($result);

    if (!$adminRow) {
        echo json_encode(array("status" => "error", "message" => "No admin account found with this email."));
        exit;
    }

    // If admin has no password, they need to complete the one-time account setup.
    if ($adminRow["password"] === null || $adminRow["password"] === "") {
        echo json_encode(array(
            "status"   => "first_login",
            "message"  => "Please complete your account setup.",
            "adminId"  => $adminRow["adminId"],
            "email"    => $adminRow["email"]
        ));
        exit;
    }

    // Standard login flow for established accounts.
    if (password_verify($password, $adminRow["password"])) {
        $_SESSION["userId"]   = $adminRow["adminId"];
        $_SESSION["role"]     = "admin";
        $_SESSION["fullName"] = $adminRow["fullName"];
        echo json_encode(array(
            "status"   => "success",
            "message"  => "Login successful.",
            "fullName" => $adminRow["fullName"]
        ));
    } else {
        echo json_encode(array("status" => "error", "message" => "Incorrect password. Please try again."));
    }
}
mysqli_close($conn);
?>
