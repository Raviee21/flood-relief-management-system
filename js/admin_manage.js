// Admin Dashboard logic including metrics, user management, and report generation.

function escapeHtml(text) {
  return String(text)
    .split("&")
    .join("&amp;")
    .split("<")
    .join("&lt;")
    .split(">")
    .join("&gt;")
    .split('"')
    .join("&quot;");
}
function verifyAdminAuthorization() {
  fetch("php/session_check.php")
    .then(function (response) {
      return response.json();
    })
    .then(function (sessionData) {
      if (!sessionData.loggedIn || sessionData.role != "admin") {
        window.location.href = "admin_login.html";
      }
    })
    .catch(function () {
      window.location.href = "admin_login.html";
    });
}
function generateStatCard(statValue, statLabel) {
  var displayValue = statValue !== undefined ? statValue : 0;
  var valClass = "stat-val";
  if (statLabel.indexOf("High Severity") !== -1) {
    valClass += " highlight-red";
  } else if (statLabel.indexOf("Successful Reliefs") !== -1) {
    valClass += " highlight-purple";
  }

  return (
    "<div class='stat-card'>" +
    "<span class='" +
    valClass +
    "'>" +
    displayValue +
    "</span>" +
    "<span class='stat-label'>" +
    statLabel +
    "</span>" +
    "</div>"
  );
}
function inspectRequest(requestId, currentStatus) {
  if (currentStatus == "Pending") {
    updateRecordStatus(requestId, "Processing");
  }
  window.open("php/admin_report.php?requestId=" + requestId, "_blank");
}

// DASHBOARD METRICS & DATA LOADING
function loadDashboardStats() {
  var selectedDistrict = "";
  var selectedRelief = "";
  var selectedSeverity = "";
  var districtDropdown = document.getElementById("filter_district");
  var reliefDropdown = document.getElementById("filter_relief_type");
  var severityDropdown = document.getElementById("filter_severity");
  if (districtDropdown) selectedDistrict = districtDropdown.value;
  if (reliefDropdown) selectedRelief = reliefDropdown.value;
  if (severityDropdown) selectedSeverity = severityDropdown.value;
  var apiUrl =
    "php/admin_manage.php?type=summary" +
    "&district=" +
    encodeURIComponent(selectedDistrict) +
    "&reliefType=" +
    encodeURIComponent(selectedRelief) +
    "&severity=" +
    encodeURIComponent(selectedSeverity);
  fetch(apiUrl)
    .then(function (response) {
      return response.json();
    })
    .then(function (reportResult) {
      if (reportResult.status != "success") return;
      var statsGrid = document.getElementById("statsContainer");
      if (statsGrid) {
        statsGrid.innerHTML =
          generateStatCard(
            reportResult.totalRequests,
            "Total Relief Requests",
          ) +
          generateStatCard(
            reportResult.remainingHighSeverity,
            "Remaining High Severity",
          ) +
          generateStatCard(
            reportResult.remainingRequests,
            "Remaining Requests",
          ) +
          generateStatCard(
            reportResult.successfulRequests,
            "Successful Reliefs",
          );
      }
      var districtList = document.getElementById("filter_district");
      if (
        districtList &&
        reportResult.districts &&
        reportResult.districts.length > 0
      ) {
        var previousSelection = districtList.value;
        districtList.innerHTML = "<option value=''>All Districts</option>";
        var modalDistrictList = document.getElementById("modal_district");
        if (modalDistrictList)
          modalDistrictList.innerHTML =
            "<option value=''>All Districts</option>";

        var i;
        for (i = 0; i < reportResult.districts.length; i++) {
          var districtName = reportResult.districts[i];
          var optionElement = document.createElement("option");
          optionElement.value = districtName;
          optionElement.textContent = districtName;
          if (districtName == previousSelection) optionElement.selected = true;
          districtList.appendChild(optionElement);

          if (modalDistrictList) {
            var modalOption = optionElement.cloneNode(true);
            modalDistrictList.appendChild(modalOption);
          }
        }
      }
      var tableBody = document.getElementById("recent-submissions-list");
      if (tableBody) {
        if (
          !reportResult.recentRequests ||
          reportResult.recentRequests.length == 0
        ) {
          tableBody.innerHTML =
            "<tr><td colspan='6' class='loading-text'>No requests found.</td></tr>";
        } else {
          var tableHtml = "";
          var j;
          for (j = 0; j < reportResult.recentRequests.length; j++) {
            var request = reportResult.recentRequests[j];
            var severityCssClass =
              "severity-" + (request.floodSeverityLevel || "Low").toLowerCase();
            var statusOptions = [
              "Pending",
              "Processing",
              "In Progress",
              "Completed",
              "Rejected",
            ];
            var statusDropdown =
              "<select class='status-select' onchange='updateRecordStatus(" +
              request.requestId +
              ", this.value)'>";
            for (var k = 0; k < statusOptions.length; k++) {
              var label = statusOptions[k];
              if (label == "Pending" && request.requestStatus != "Pending")
                continue;
              var isSelected =
                request.requestStatus == label ? " selected" : "";
              statusDropdown +=
                "<option value='" +
                label +
                "'" +
                isSelected +
                ">" +
                label +
                "</option>";
            }
            statusDropdown += "</select>";
            tableHtml +=
              "<tr>" +
              "<td><strong>" +
              escapeHtml(request.fullName) +
              "</strong></td>" +
              "<td>" +
              escapeHtml(request.reliefType) +
              "</td>" +
              "<td>" +
              escapeHtml(request.district) +
              "</td>" +
              "<td class='text-center'><span class='severity-tag " +
              severityCssClass +
              "'>" +
              escapeHtml(request.floodSeverityLevel || "Low") +
              "</span></td>" +
              "<td class='text-center'>" +
              statusDropdown +
              "</td>" +
              "<td><button class='btn-inspect' onclick=\"inspectRequest(" +
              request.requestId +
              ", '" +
              request.requestStatus +
              "')\">View Details</button></td>" +
              "</tr>";
          }
          tableBody.innerHTML = tableHtml;
        }
      }
    })
    .catch(function () {
      console.log("Error fetching dashboard statistics");
    });
}

// USER MANAGEMENT
function fetchRegisteredUsers() {
  fetch("php/admin_manage.php?type=users")
    .then(function (response) {
      return response.json();
    })
    .then(function (userResult) {
      var tableBody = document.getElementById("registered-users-list");
      if (!tableBody) return;
      if (!userResult.data || userResult.data.length == 0) {
        tableBody.innerHTML =
          "<tr><td colspan='4' class='loading-text'>No registered users found.</td></tr>";
        return;
      }
      var tableHtml = "";
      var i;
      for (i = 0; i < userResult.data.length; i++) {
        var userAccount = userResult.data[i];
        var actionButtons = "";
        if (userAccount.role == "user") {
          actionButtons =
            "<button class='btn-remove' onclick=\"removeUserAccount(" +
            userAccount.userId +
            ", '" +
            escapeHtml(userAccount.fullName) +
            "', '" +
            userAccount.role +
            "')\">Delete</button>";
        } else {
          actionButtons =
            "<span class='status-note' style='color:#64748b; font-size: 0.85em;'>Protected System Account</span>";
        }
        tableHtml +=
          "<tr>" +
          "<td><strong>" +
          escapeHtml(userAccount.fullName) +
          "</strong></td>" +
          "<td>" +
          escapeHtml(userAccount.email) +
          "</td>" +
          "<td>" +
          escapeHtml(userAccount.role) +
          "</td>" +
          "<td>" +
          actionButtons +
          "</td>" +
          "</tr>";
      }
      tableBody.innerHTML = tableHtml;
    })
    .catch(function () {
      console.log("Failed to retrieve user list");
    });
}
function removeUserAccount(userId, userName, userRole) {
  if (
    !window.SILENT_MODE &&
    !confirm(
      'Delete user "' +
        userName +
        '"? This will also remove all their relief requests.',
    )
  )
    return;
  fetch("php/admin_manage.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      action: "deleteUser",
      userId: userId,
      role: userRole,
    }),
  })
    .then(function (response) {
      return response.json();
    })
    .then(function (responsePayload) {
      showPopup(responsePayload.message, responsePayload.status);
      if (responsePayload.status == "success") {
        fetchRegisteredUsers();
      }
    })
    .catch(function () {
      showPopup("Delete failed.", "error");
    });
}
function updateRecordStatus(requestId, updatedStatus) {
  fetch("php/admin_manage.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      action: "updateStatus",
      requestId: requestId,
      status: updatedStatus,
    }),
  })
    .then(function (response) {
      return response.json();
    })
    .then(function (responsePayload) {
      showPopup(responsePayload.message, responsePayload.status);
      if (responsePayload.status == "success") {
        loadDashboardStats();
      }
    })
    .catch(function () {
      showPopup("Update failed.", "error");
    });
}

// INITIALIZATION
document.addEventListener("DOMContentLoaded", function () {
  verifyAdminAuthorization();
  if (document.getElementById("statsContainer")) {
    loadDashboardStats();
  }
  if (document.getElementById("registered-users-list")) {
    fetchRegisteredUsers();
  }
});

// MODALS & REPORTING
function generateSummaryReport() {
  var modal = document.getElementById("reportModal");
  if (modal) {
    modal.style.display = "flex";

    if (document.getElementById("filter_district"))
      document.getElementById("modal_district").value =
        document.getElementById("filter_district").value;
    if (document.getElementById("filter_relief_type"))
      document.getElementById("modal_relief_type").value =
        document.getElementById("filter_relief_type").value;
    if (document.getElementById("filter_severity"))
      document.getElementById("modal_severity").value =
        document.getElementById("filter_severity").value;
  } else {
    submitFilteredReport();
  }
}

function closeReportModal() {
  var modal = document.getElementById("reportModal");
  if (modal) modal.style.display = "none";
}

function submitFilteredReport() {
  var district = document.getElementById("modal_district")
    ? document.getElementById("modal_district").value
    : "";
  var relief = document.getElementById("modal_relief_type")
    ? document.getElementById("modal_relief_type").value
    : "";
  var severity = document.getElementById("modal_severity")
    ? document.getElementById("modal_severity").value
    : "";

  if (!district && !relief && !severity) {
    district = document.getElementById("filter_district")
      ? document.getElementById("filter_district").value
      : "";
    relief = document.getElementById("filter_relief_type")
      ? document.getElementById("filter_relief_type").value
      : "";
    severity = document.getElementById("filter_severity")
      ? document.getElementById("filter_severity").value
      : "";
  }

  var queryParams = "?type=summary";
  if (district) queryParams += "&district=" + encodeURIComponent(district);
  if (relief) queryParams += "&reliefType=" + encodeURIComponent(relief);
  if (severity) queryParams += "&severity=" + encodeURIComponent(severity);

  window.open("php/admin_report.php" + queryParams, "_blank");
  closeReportModal();
}

function openAddAdminModal() {
  var modal = document.getElementById("addAdminModal");
  if (modal) {
    modal.style.display = "flex";
    var emailInput = document.getElementById("newAdminEmail");
    if (emailInput) {
      emailInput.value = "";
      emailInput.focus();
    }
  }
}

function closeAddAdminModal() {
  var modal = document.getElementById("addAdminModal");
  if (modal) modal.style.display = "none";
}

function submitAddAdmin() {
  var emailInput = document.getElementById("newAdminEmail");
  var email = emailInput ? emailInput.value.trim() : "";

  if (email == "") {
    showPopup("Email required.", "error");
    return;
  }

  fetch("php/admin_manage.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ action: "addAdmin", email: email }),
  })
    .then(function (response) {
      return response.json();
    })
    .then(function (result) {
      showPopup(result.message, result.status);
      if (result.status == "success") {
        closeAddAdminModal();
        fetchRegisteredUsers();
      }
    })
    .catch(function () {
      showPopup("Operation failed.", "error");
    });
}
