<?php
// User Login Handler
 
session_start();
header("Content-Type: application/json");
include "db.php";
$method = $_SERVER["REQUEST_METHOD"];
if ($method == "POST") {
    $data     = json_decode(file_get_contents("php://input"), true);
    $email    = isset($data["email"])    ? trim($data["email"])    : "";
    $password = isset($data["password"]) ? $data["password"]       : "";

    if ($email == "" || $password == "") {
        echo json_encode(array(
            "status"  => "error",
            "message" => "Missing fields"
        ));
    } else {
        $emailEsc = mysqli_real_escape_string($conn, $email);
        $result = mysqli_query($conn,
            "SELECT personId AS userId, fullName, password FROM AffectedPerson
             WHERE email='$emailEsc'"
        );
        $userRow = mysqli_fetch_assoc($result);
        if ($userRow && password_verify($password, $userRow["password"])) {
            $_SESSION["userId"]   = $userRow["userId"];
            $_SESSION["role"]     = "user";
            $_SESSION["fullName"] = $userRow["fullName"];
            echo json_encode(array(
                "status"   => "success",
                "message"  => "Login successful",
                "role"     => "user",
                "fullName" => $userRow["fullName"]
            ));
        } else {
            echo json_encode(array(
                "status"  => "error",
                "message" => "Invalid email or password"
            ));
        }
    }
}
mysqli_close($conn);
?>