<?php
// Public endpoint for landing page statistics.
header("Content-Type: application/json");
include "db.php";

$query = mysqli_query($conn, "SELECT COUNT(*) as completedCount FROM ReliefRequest WHERE requestStatus = 'Completed'");
$result = mysqli_fetch_assoc($query);

echo json_encode(array(
    "status" => "success",
    "completedCount" => $result ? $result['completedCount'] : 0
));
?>
