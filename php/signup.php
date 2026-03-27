<?php
// User Registration (Signup) Handler

session_start();
header("Content-Type: application/json");
include "db.php";
$method = $_SERVER["REQUEST_METHOD"];
if ($method == "POST") {
    $data     = json_decode(file_get_contents("php://input"), true);
    $name     = isset($data["name"])     ? trim($data["name"])     : "";
    $email    = isset($data["email"])    ? trim($data["email"])    : "";
    $password = isset($data["password"]) ? $data["password"]       : "";

    if ($email == "" || $password == "") {
        echo json_encode(array(
            "status"  => "error",
            "message" => "Email and Password are required"
        ));
    } else {
        $emailEsc = mysqli_real_escape_string($conn, $email);
        $checkAdmin  = mysqli_query($conn, "SELECT adminId FROM Admin WHERE email='$emailEsc'");
        $checkPerson = mysqli_query($conn, "SELECT personId FROM AffectedPerson WHERE email='$emailEsc'");
        if (mysqli_num_rows($checkAdmin) > 0 || mysqli_num_rows($checkPerson) > 0) {
            echo json_encode(array(
                "status"  => "error",
                "message" => "Email already exists"
            ));
        } else {
            $nameEsc    = mysqli_real_escape_string($conn, $name);
            $hashedPass = password_hash($password, PASSWORD_DEFAULT);
            $passEsc    = mysqli_real_escape_string($conn, $hashedPass);
            mysqli_query($conn,
                "INSERT INTO AffectedPerson (fullName, email, password)
                 VALUES ('$nameEsc', '$emailEsc', '$passEsc')"
            );
            echo json_encode(array(
                "status"  => "success",
                "message" => "Account created successfully"
            ));
        }
    }
}
mysqli_close($conn);
?>