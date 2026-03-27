<?php
// Checks if a user is logged in and returns their basic profile details.

session_start();
header("Content-Type: application/json");
include "db.php";
$requestMethod = $_SERVER["REQUEST_METHOD"];
if ($requestMethod == "GET") {
    if (isset($_SESSION["userId"])) {
        $sessionUserId = $_SESSION["userId"];
        $userRole      = $_SESSION["role"];
        if ($userRole == "admin") {
            $userQueryResult = mysqli_query($conn,
                "SELECT fullName FROM Admin WHERE adminId='$sessionUserId'"
            );
        } else {
            $userQueryResult = mysqli_query($conn,
                "SELECT fullName FROM AffectedPerson WHERE personId='$sessionUserId'"
            );
        }
        $userAccountRecord = mysqli_fetch_assoc($userQueryResult);
        $accountFullName   = "";
        if ($userAccountRecord) {
            $accountFullName = $userAccountRecord["fullName"];
        }
        echo json_encode(array(
            "loggedIn" => true,
            "userId"   => $sessionUserId,
            "role"     => $userRole,
            "fullName" => $accountFullName
        ));
    } else {
        echo json_encode(array(
            "loggedIn" => false
        ));
    }
}
mysqli_close($conn);
?>