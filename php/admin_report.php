<?php
// Fetches specific data records (requests, users, or summary) and renders them in a printable HTML format.
 
session_start();
include "db.php";

if (!isset($_SESSION["userId"]) || $_SESSION["role"] != "admin") {
    header("Location: ../login.html");
    exit;
}


$requestId = isset($_GET["requestId"]) ? intval($_GET["requestId"]) : 0;
$userId    = isset($_GET["userId"])    ? intval($_GET["userId"])    : 0;
$userRole  = isset($_GET["role"])      ? $_GET["role"]              : "user";
$reportType = isset($_GET["type"])      ? $_GET["type"]              : "";

$reportTitle = "System Report";
$reportData  = array();
$mode        = "";


if ($requestId > 0) {
    $mode = "request";
    $query = mysqli_query($conn, 
        "SELECT rr.*, ap.fullName, ap.email 
         FROM ReliefRequest rr 
         JOIN AffectedPerson ap ON rr.personId = ap.personId 
         WHERE rr.requestId = '$requestId'"
    );
    $reportData = mysqli_fetch_assoc($query);
    if (!$reportData) { echo "Request not found"; exit; }
    $reportTitle = "Relief Request Detail - " . $reportData['fullName'];
} 

elseif ($userId > 0) {
    $mode = "user";
    if ($userRole == "admin") {
        $query = mysqli_query($conn, "SELECT adminId as userId, fullName, email, 'Administrator' as roleName FROM Admin WHERE adminId='$userId'");
    } else {
        $query = mysqli_query($conn, "SELECT personId as userId, fullName, email, 'Affected Person' as roleName FROM AffectedPerson WHERE personId='$userId'");
    }
    $reportData['profile'] = mysqli_fetch_assoc($query);
    if (!$reportData['profile']) { echo "User not found"; exit; }
    
    $reportData['history'] = array();
    if ($userRole != "admin") {
        $histQuery = mysqli_query($conn, "SELECT * FROM ReliefRequest WHERE personId='$userId' ORDER BY submissionDateTime DESC");
        while($row = mysqli_fetch_assoc($histQuery)) { $reportData['history'][] = $row; }
    }
    $reportTitle = "User Activity Dossier - " . $reportData['profile']['fullName'];
}

elseif ($reportType == "summary") {
    $mode = "summary";
    $district = isset($_GET["district"]) ? mysqli_real_escape_string($conn, $_GET["district"]) : "";
    $relief   = isset($_GET["reliefType"]) ? mysqli_real_escape_string($conn, $_GET["reliefType"]) : "";
    $severity = isset($_GET["severity"]) ? mysqli_real_escape_string($conn, $_GET["severity"]) : "";

    $where = "WHERE 1=1";
    if ($district) $where .= " AND district='$district'";
    if ($relief)   $where .= " AND reliefType='$relief'";
    if ($severity) $where .= " AND floodSeverityLevel='$severity'";

    
    $userCount = mysqli_fetch_assoc(mysqli_query($conn, "SELECT (SELECT COUNT(*) FROM Admin) + (SELECT COUNT(*) FROM AffectedPerson) as total"))['total'];
    $highSev   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ReliefRequest $where AND floodSeverityLevel='High'"))['total'];
    $foodReq   = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ReliefRequest $where AND reliefType='Food'"))['total'];
    $medReq    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM ReliefRequest $where AND reliefType='Medicine'"))['total'];

    $reportData['metrics'] = array(
        "Total Registered Users" => $userCount,
        "High Severity Households" => $highSev,
        "Food Requests" => $foodReq,
        "Medicine Requests" => $medReq
    );

    $reportData['submissions'] = array();
    $subQuery = mysqli_query($conn, "SELECT rr.*, ap.fullName FROM ReliefRequest rr JOIN AffectedPerson ap ON rr.personId = ap.personId $where ORDER BY rr.submissionDateTime DESC LIMIT 15");
    while($row = mysqli_fetch_assoc($subQuery)) { $reportData['submissions'][] = $row; }
    
    $reportTitle = "System Summary Report" . ($district ? " - " . $district : "");
} else {
    echo "Invalid Report Parameters";
    exit;
}


$reportGenerationTime = date("Y-m-d H:i");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $reportTitle; ?></title>
    <link rel="stylesheet" href="../styles/report.css">
</head>
<body>
    <div class="report-paper">
        <div class="top-nav no-print">
            <a href="../admin_dashboard.html" class="btn-back">
                ← Back to Dashboard
            </a>
            <button onclick="window.print()" class="btn-download">Download PDF / Print</button>
        </div>

        <header class="header">
            <div class="brand">
                <h1>Flood Relief System</h1>
                <p style="margin: 4px 0 0; font-size: 13px; color: #94a3b8; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em;"><?php echo $mode == 'summary' ? 'Operational Oversight' : 'Official Record'; ?></p>
            </div>
            <div class="meta">
                <div><strong>Report ID:</strong> RPT-<?php echo $mode == 'request' ? $requestId : (time() % 10000); ?></div>
                <div><strong>Export Date:</strong> <?php echo date("M d, Y | H:i"); ?></div>
            </div>
        </header>

        <?php if ($mode == "request"): ?>
            
            <div class="info-card">
                <div class="section-header">
                    Household Profile & Location
                </div>
                <div class="grid-3" style="gap: 32px 24px;">
                    <div class="info-field"><span class="label">Contact Person</span><span class="value"><?php echo htmlspecialchars($reportData['contactPersonName']); ?></span></div>
                    <div class="info-field"><span class="label">Contact Number</span><span class="value"><?php echo htmlspecialchars($reportData['contactNumber']); ?></span></div>
                    <div class="info-field"><span class="label">Family Size</span><span class="value"><?php echo intval($reportData['familyMemberCount']); ?> Members</span></div>
                    <div class="info-field"><span class="label">GN Division</span><span class="value"><?php echo htmlspecialchars($reportData['gnDivision']); ?></span></div>
                    <div class="info-field"><span class="label">District</span><span class="value"><?php echo htmlspecialchars($reportData['district']); ?></span></div>
                    <div class="info-field">
                        <span class="label">Precise Address</span>
                        <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                            <span class="value"><?php echo htmlspecialchars($reportData['address']); ?></span>
                             <a href="https://www.google.com/maps?q=<?php echo urlencode($reportData['address'] . ', Sri Lanka'); ?>" 
                                target="_blank" 
                                class="map-link no-print" 
                                style="padding: 4px 10px; font-size: 10px;">
                                 View on Map
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="grid-2">
                <div class="info-card">
                    <div class="section-header">
                        Relief Specifications
                    </div>
                    <div class="grid-2">
                        <div class="info-field">
                            <span class="label">Required Assistance</span>
                            <span class="value accent"><?php echo htmlspecialchars($reportData['reliefType']); ?></span>
                        </div>
                        <div class="info-field">
                            <span class="label">Urgency Level</span>
                            <span class="value">
                                <span class="badge severity-tag <?php echo strtolower($reportData['floodSeverityLevel']); ?>">
                                    <?php echo htmlspecialchars($reportData['floodSeverityLevel']); ?>
                                </span>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="info-card">
                    <div class="section-header">
                        Special Notes
                    </div>
                    <div class="info-field">
                        <?php if ($reportData['description']): ?>
                            <span class="value" style="font-weight: 500; line-height: 1.6;"><?php echo htmlspecialchars($reportData['description']); ?></span>
                        <?php else: ?>
                            <span class="value subtle">No additional situational notes provided.</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        <?php elseif ($mode == "user"): ?>
            <div class="info-card">
                <div class="section-header">
                    Identity Profile
                </div>
                <div class="grid-3">
                    <div class="info-field"><span class="label">Full Name</span><span class="value"><?php echo htmlspecialchars($reportData['profile']['fullName']); ?></span></div>
                    <div class="info-field"><span class="label">Email Address</span><span class="value"><?php echo htmlspecialchars($reportData['profile']['email']); ?></span></div>
                    <div class="info-field"><span class="label">Portal Role</span><span class="value"><span class="badge status-tag pending"><?php echo htmlspecialchars($reportData['profile']['roleName']); ?></span></span></div>
                </div>
            </div>

            <div class="info-card">
                <div class="section-header">
                    Participation History
                </div>
                <table>
                    <thead>
                        <tr><th>Classification</th><th>District</th><th>Priority</th><th>Current Status</th><th>Recorded Date</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reportData['history'])): ?>
                            <tr><td colspan="5" style="text-align:center; padding: 60px; color: var(--slate-400);">No situational records detected for this profile.</td></tr>
                        <?php else: foreach ($reportData['history'] as $req): ?>
                            <tr>
                                <td><strong style="color: var(--slate-900);"><?php echo htmlspecialchars($req['reliefType']); ?></strong></td>
                                <td><?php echo htmlspecialchars($req['district']); ?></td>
                                <td><span class="badge severity-tag <?php echo strtolower($req['floodSeverityLevel']); ?>"><?php echo htmlspecialchars($req['floodSeverityLevel']); ?></span></td>
                                <td><span class="badge status-tag <?php echo str_replace(' ', '-', strtolower($req['requestStatus'])); ?>"><?php echo htmlspecialchars($req['requestStatus']); ?></span></td>
                                <td style="color: var(--slate-400); font-size: 13px;"><?php echo date("M d, Y", strtotime($req['submissionDateTime'])); ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>

        <?php elseif ($mode == "summary"): ?>
            <div class="info-card">
                <div class="section-header">
                    Active Insight Filters
                </div>
                <div class="grid-3">
                    <div class="info-field"><span class="label">Geographic Range</span><span class="value"><?php echo $district ?: 'All Affected Regions'; ?></span></div>
                    <div class="info-field"><span class="label">Resource Category</span><span class="value accent"><?php echo $relief ?: 'Universal Relief'; ?></span></div>
                    <div class="info-field"><span class="label">Priority Threshold</span><span class="value"><?php echo $severity ?: 'All Severity Levels'; ?></span></div>
                </div>
            </div>

            <div class="metrics-grid no-print">
                <?php foreach ($reportData['metrics'] as $label => $val): ?>
                    <div class="metric-card">
                        <span class="metric-val"><?php echo $val; ?></span>
                        <span class="metric-label"><?php echo htmlspecialchars($label); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="info-card">
                <div class="section-header">
                    Operational Submission Log
                </div>
                <table>
                    <thead>
                        <tr><th>Lead Contact</th><th>Type</th><th>District</th><th>Severity</th><th>Submission Date</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reportData['submissions'])): ?>
                            <tr><td colspan="5" style="text-align:center; padding: 60px; color: var(--slate-400);">No records found matching the specified parameters.</td></tr>
                        <?php else: foreach ($reportData['submissions'] as $req): ?>
                            <tr>
                                <td style="font-weight: 700; color: var(--slate-900);"><?php echo htmlspecialchars($req['fullName']); ?></td>
                                <td><?php echo htmlspecialchars($req['reliefType']); ?></td>
                                <td><?php echo htmlspecialchars($req['district']); ?></td>
                                <td><span class="badge severity-tag <?php echo strtolower($req['floodSeverityLevel']); ?>"><?php echo htmlspecialchars($req['floodSeverityLevel']); ?></span></td>
                                <td style="color: var(--slate-400); font-size: 13px;"><?php echo date("M d, Y", strtotime($req['submissionDateTime'])); ?></td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <footer style="margin-top: 80px; border-top: 1px solid #f1f5f9; padding-top: 40px; text-align: center;">
            <p style="font-size: 13px; color: #1e293b; font-weight: 700; margin: 0 0 8px;">Official System Record</p>
            <p style="font-size: 11px; color: #94a3b8; margin: 0; line-height: 1.8;">
                This document is electronically generated and verified by the Flood Relief Management system.<br>
                Unauthorized distribution or alteration of this record is strictly prohibited.<br>
                &copy; <?php echo date("Y"); ?> FMS Administration. All Rights Reserved.
            </p>
        </footer>
    </div>

</body>
</html>