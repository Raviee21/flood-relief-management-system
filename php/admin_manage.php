<?php
// Provides data for dashboard metrics and handles admin actions (delete, update, inviting admins).
 
session_start();
header("Content-Type: application/json");
include "db.php";
$dbConnection = $conn;
if (!isset($_SESSION["userId"]) || $_SESSION["role"] != "admin") {
    echo json_encode(array("status" => "error", "message" => "Unauthorized"));
    exit;
}
$requestMethod = $_SERVER["REQUEST_METHOD"];

if ($requestMethod == "GET") {
    $reportType = "";
    if (isset($_GET["type"])) {
        $reportType = $_GET["type"];
    }
    if ($reportType == "users") {
        $usersQuery = mysqli_query($dbConnection,
            "SELECT adminId AS userId, fullName, email, 'admin' AS role FROM Admin
             UNION ALL
             SELECT personId AS userId, fullName, email, 'user' AS role FROM AffectedPerson
             ORDER BY userId ASC"
        );
        $userList = array();
        while ($userRecord = mysqli_fetch_assoc($usersQuery)) {
            $userList[] = $userRecord;
        }
        echo json_encode(array(
            "status" => "success",
            "data"   => $userList
        ));
    }
    if ($reportType == "summary") {
        $districtFilter = "";
        $reliefFilter   = "";
        $severityFilter = "";
        if (isset($_GET["district"]))   $districtFilter = $_GET["district"];
        if (isset($_GET["reliefType"])) $reliefFilter   = $_GET["reliefType"];
        if (isset($_GET["severity"]))   $severityFilter = $_GET["severity"];
        $totalRequestsCount = 0;
        $remainingHighSeverityCount = 0;
        $remainingRequestsCount = 0;

        $userCountQuery = mysqli_query($dbConnection,
            "SELECT (SELECT COUNT(*) FROM Admin) + (SELECT COUNT(*) FROM AffectedPerson) AS totalCount"
        );
        $userCountRecord = mysqli_fetch_assoc($userCountQuery);
        if ($userCountRecord) $totalUsersCount = $userCountRecord["totalCount"];

        $filterWhereClause = "WHERE 1=1";
        if ($districtFilter != "") {
            $filterWhereClause .= " AND district = '" . mysqli_real_escape_string($dbConnection, $districtFilter) . "'";
        }
        if ($reliefFilter != "") {
            $filterWhereClause .= " AND reliefType = '" . mysqli_real_escape_string($dbConnection, $reliefFilter) . "'";
        }
        if ($severityFilter != "") {
            $filterWhereClause .= " AND floodSeverityLevel = '" . mysqli_real_escape_string($dbConnection, $severityFilter) . "'";
        }

        // Total Requests (All time/filtered)
        $totalRequestsQuery = mysqli_query($dbConnection, "SELECT COUNT(*) as totalCount FROM ReliefRequest $filterWhereClause");
        $totalRequestsRecord = mysqli_fetch_assoc($totalRequestsQuery);
        if ($totalRequestsRecord) $totalRequestsCount = $totalRequestsRecord["totalCount"];

        // Remaining High Severity (Filtered, Not Completed/Rejected)
        $remainingHighQuery = mysqli_query($dbConnection, "SELECT COUNT(*) as highCount FROM ReliefRequest $filterWhereClause AND floodSeverityLevel='High' AND requestStatus NOT IN ('Completed', 'Rejected')");
        $remainingHighRecord = mysqli_fetch_assoc($remainingHighQuery);
        if ($remainingHighRecord) $remainingHighSeverityCount = $remainingHighRecord["highCount"];

        // Remaining Total Requests (Filtered, Not Completed/Rejected)
        $remainingRequestsQuery = mysqli_query($dbConnection, "SELECT COUNT(*) as remCount FROM ReliefRequest $filterWhereClause AND requestStatus NOT IN ('Completed', 'Rejected')");
        $remainingRequestsRecord = mysqli_fetch_assoc($remainingRequestsQuery);
        if ($remainingRequestsRecord) $remainingRequestsCount = $remainingRequestsRecord["remCount"];

        // Successful Requests (Filtered, Completed)
        $successfulRequestsCount = 0;
        $successfulQuery = mysqli_query($dbConnection, "SELECT COUNT(*) as successCount FROM ReliefRequest $filterWhereClause AND requestStatus = 'Completed'");
        $successfulRecord = mysqli_fetch_assoc($successfulQuery);
        if ($successfulRecord) $successfulRequestsCount = $successfulRecord["successCount"];

        $availableDistricts = array();
        $districtsQuery = mysqli_query($dbConnection, "SELECT DISTINCT district FROM ReliefRequest ORDER BY district ASC");
        while ($districtRecord = mysqli_fetch_assoc($districtsQuery)) {
            $availableDistricts[] = $districtRecord["district"];
        }

        $recentRequestsWhere = "WHERE 1=1";
        if ($districtFilter != "") {
            $recentRequestsWhere .= " AND r.district = '" . mysqli_real_escape_string($dbConnection, $districtFilter) . "'";
        }
        if ($reliefFilter != "") {
            $recentRequestsWhere .= " AND r.reliefType = '" . mysqli_real_escape_string($dbConnection, $reliefFilter) . "'";
        }
        if ($severityFilter != "") {
            $recentRequestsWhere .= " AND r.floodSeverityLevel = '" . mysqli_real_escape_string($dbConnection, $severityFilter) . "'";
        }

        $submissionsQuery = "SELECT r.*, ap.fullName
                            FROM ReliefRequest r
                            JOIN AffectedPerson ap ON r.personId = ap.personId
                            $recentRequestsWhere
                            ORDER BY r.submissionDateTime DESC LIMIT 10";
        $submissionsResult = mysqli_query($dbConnection, $submissionsQuery);
        $recentRequestsList = array();
        while ($submissionRecord = mysqli_fetch_assoc($submissionsResult)) {
            $recentRequestsList[] = $submissionRecord;
        }

        echo json_encode(array(
            "status"                 => "success",
            "totalUsers"             => $totalUsersCount,
            "totalRequests"          => $totalRequestsCount,
            "remainingHighSeverity" => $remainingHighSeverityCount,
            "remainingRequests"      => $remainingRequestsCount,
            "successfulRequests"     => $successfulRequestsCount,
            "districts"              => $availableDistricts,
            "recentRequests"         => $recentRequestsList
        ));
    }
}

if ($requestMethod == "POST") {
    $inputData = json_decode(file_get_contents("php://input"), true);
    $action = "";
    if (isset($inputData["action"])) {
        $action = $inputData["action"];
    }
    if ($action == "deleteUser") {
        $userId = $inputData["userId"];
        $userRole = "";
        if (isset($inputData["role"])) {
            $userRole = $inputData["role"];
        }
        if ($userRole == "admin") {
            mysqli_query($dbConnection, "DELETE FROM Admin WHERE adminId='$userId'");
        } else {
            mysqli_query($dbConnection, "DELETE FROM AffectedPerson WHERE personId='$userId'");
        }
        echo json_encode(array(
            "status"  => "success",
            "message" => "User deleted"
        ));
    }
    if ($action == "updateStatus") {
        $requestId = mysqli_real_escape_string($dbConnection, $inputData["requestId"]);
        $newStatus = mysqli_real_escape_string($dbConnection, $inputData["status"]);
        $updateQuery = "UPDATE ReliefRequest SET requestStatus='$newStatus' WHERE requestId='$requestId'";
        if (mysqli_query($dbConnection, $updateQuery)) {
            echo json_encode(array(
                "status"  => "success",
                "message" => "Status updated to $newStatus"
            ));
        } else {
            echo json_encode(array(
                "status"  => "error",
                "message" => "Failed to update status"
            ));
        }
    }
    if ($action == "addAdmin") {
        $newAdminEmail = isset($inputData["email"]) ? trim($inputData["email"]) : "";
        if ($newAdminEmail == "") {
            echo json_encode(array("status" => "error", "message" => "Email is required."));
        } else {
            $emailEsc = mysqli_real_escape_string($dbConnection, $newAdminEmail);
            $checkAdmin  = mysqli_query($dbConnection, "SELECT adminId FROM Admin WHERE email='$emailEsc'");
            $checkPerson = mysqli_query($dbConnection, "SELECT personId FROM AffectedPerson WHERE email='$emailEsc'");
            if (mysqli_num_rows($checkAdmin) > 0) {
                echo json_encode(array("status" => "error", "message" => "This email is already registered as an admin."));
            } elseif (mysqli_num_rows($checkPerson) > 0) {
                echo json_encode(array("status" => "error", "message" => "This email is already registered as a user."));
            } else {
                $insertQuery = "INSERT INTO Admin (fullName, email, password) VALUES ('', '$emailEsc', '')";
                if (mysqli_query($dbConnection, $insertQuery)) {
                    echo json_encode(array("status" => "success", "message" => "New admin added. They can now log in via the Admin Login page to complete their setup."));
                } else {
                    echo json_encode(array("status" => "error", "message" => "Failed to add admin."));
                }
            }
        }
    }
}
mysqli_close($dbConnection);
?>