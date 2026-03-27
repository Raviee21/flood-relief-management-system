<?php
// Relief Request API - Handles CRUD operations for household relief requests.

session_start();
header("Content-Type: application/json");
include "db.php";
if (!isset($_SESSION["userId"])) {
    echo json_encode(array(
        "status"  => "error",
        "message" => "Unauthorized"
    ));
    exit;
}
$personId = $_SESSION["userId"];
$method   = $_SERVER["REQUEST_METHOD"];
$id       = isset($_GET["id"]) ? $_GET["id"] : 0;
$data = json_decode(file_get_contents("php://input"), true);
// Get all requests for the logged in user
if ($method == "GET") {
    $result = mysqli_query($conn,
    "SELECT * FROM ReliefRequest
     WHERE personId='$personId'
     ORDER BY submissionDateTime DESC"
    );
    $requests = array();
    while ($row = mysqli_fetch_assoc($result)) {
        $requests[] = $row;
    }
    echo json_encode(array(
        "status" => "success",
        "data"   => $requests
    ));
}
// Submit or Update a relief request
if ($method == "POST" || $method == "PUT") {
    $reliefType            = mysqli_real_escape_string($conn, $data["reliefType"]);
    $district              = mysqli_real_escape_string($conn, $data["district"]);
    $divisionalSecretariat = mysqli_real_escape_string($conn, $data["divisionalSecretariat"]);
    $gnDivision            = mysqli_real_escape_string($conn, $data["gnDivision"]);
    $contactPersonName     = mysqli_real_escape_string($conn, $data["contactPersonName"]);
    $contactNumber         = mysqli_real_escape_string($conn, $data["contactNumber"]);
    $address               = mysqli_real_escape_string($conn, $data["address"]);
    $familyMemberCount     = mysqli_real_escape_string($conn, $data["familyMemberCount"]);
    $floodSeverityLevel    = mysqli_real_escape_string($conn, $data["floodSeverityLevel"]);
    $description           = mysqli_real_escape_string($conn, $data["description"]);

    if ($method == "POST") {
        mysqli_query($conn,
        "INSERT INTO ReliefRequest
        (personId,reliefType,district,divisionalSecretariat,gnDivision,
         contactPersonName,contactNumber,address,
         familyMemberCount,floodSeverityLevel,description)
         VALUES
        ('$personId','$reliefType','$district','$divisionalSecretariat','$gnDivision',
         '$contactPersonName','$contactNumber','$address',
         '$familyMemberCount','$floodSeverityLevel','$description')"
        );
        echo json_encode(array("status" => "success", "message" => "Relief request created"));
    } else {
        mysqli_query($conn,
        "UPDATE ReliefRequest SET
        reliefType='$reliefType',
        district='$district',
        divisionalSecretariat='$divisionalSecretariat',
        gnDivision='$gnDivision',
        contactPersonName='$contactPersonName',
        contactNumber='$contactNumber',
        address='$address',
        familyMemberCount='$familyMemberCount',
        floodSeverityLevel='$floodSeverityLevel',
        description='$description'
        WHERE requestId='$id' AND personId='$personId'"
        );
        echo json_encode(array("status" => "success", "message" => "Request updated"));
    }
}
// Delete a request
if ($method == "DELETE") {
    mysqli_query($conn,
    "DELETE FROM ReliefRequest
     WHERE requestId='$id' AND personId='$personId'"
    );
    echo json_encode(array(
        "status"  => "success",
        "message" => "Request deleted"
    ));
}
mysqli_close($conn);
?>