// Relief Request Management Logics - Handles submission, retrieval, editing, and deletion of relief requests for affected persons.

var activeEditingRequestId = null;

// DATA FETCHING & FORMATTING
function escapeHtmlCharacter(text) {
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
function apiFetchReliefRequests() {
  return fetch("php/relief_request.php").then(function (fetchResponse) {
    return fetchResponse.json();
  });
}


// RENDERING & UI UPDATES
function displayUserReliefRequests() {
  apiFetchReliefRequests()
    .then(function (apiResponse) {
      if (apiResponse.status != "success") {
        if (apiResponse.message == "Unauthorized") {
          window.location.href = "login.html";
        }
        return;
      }

      var requestsTableBody = document.getElementById(
        "assistance-requests-list",
      );
      if (!requestsTableBody) return;

      if (!apiResponse.data || apiResponse.data.length == 0) {
        requestsTableBody.innerHTML =
          "<tr><td colspan='8' style='text-align:center;padding:60px;color:#94a3b8'>You haven't submitted any requests yet. Click \"+ New Request\" to get started.</td></tr>";
        refreshDashboardStatus(0, 0);
        return;
      }

      var activeCount = 0;
      var pendingCount = 0;
      var tableHtml = "";

      for (var i = 0; i < apiResponse.data.length; i++) {
        var requestRecord = apiResponse.data[i];
        activeCount++;
        if (requestRecord.requestStatus == "Pending") {
          pendingCount++;
        }

        var formattedDate = (requestRecord.submissionDateTime || "").substring(
          0,
          10,
        );
        var severityClass =
          "severity-" + requestRecord.floodSeverityLevel.toLowerCase();
        var statusClass =
          "status-" + (requestRecord.requestStatus || "Pending").toLowerCase();

        tableHtml +=
          "<tr>" +
          "<td><strong>" +
          escapeHtmlCharacter(requestRecord.reliefType) +
          "</strong></td>" +
          "<td>" +
          escapeHtmlCharacter(requestRecord.district) +
          "</td>" +
          "<td>" +
          escapeHtmlCharacter(requestRecord.contactPersonName) +
          "</td>" +
          "<td>" +
          escapeHtmlCharacter(String(requestRecord.familyMemberCount)) +
          "</td>" +
          "<td class='text-center'><span class='severity-tag " +
          severityClass +
          "'>" +
          escapeHtmlCharacter(requestRecord.floodSeverityLevel) +
          "</span></td>" +
          "<td class='text-center'><span class='status-tag " +
          statusClass +
          "'>" +
          escapeHtmlCharacter(requestRecord.requestStatus || "Pending") +
          "</span></td>" +
          "<td>" +
          formattedDate +
          "</td>" +
          "<td>" +
          "<button class='btn-edit'   onclick='initiateRequestEditing(" +
          requestRecord.requestId +
          ")'>Edit</button> " +
          "<button class='btn-delete' onclick='removeReliefRequestRecord(" +
          requestRecord.requestId +
          ")'>Delete</button>" +
          "</td>" +
          "</tr>";
      }

      requestsTableBody.innerHTML = tableHtml;
      refreshDashboardStatus(activeCount, pendingCount);
    })
    .catch(function () {
      var requestsTableBody = document.getElementById(
        "assistance-requests-list",
      );
      if (requestsTableBody) {
        requestsTableBody.innerHTML =
          "<tr><td colspan='8' style='text-align:center;color:#e11d48;padding:40px;'>Error: Failed to retrieve your requests. Please refresh the page.</td></tr>";
      }
    });
}

function refreshDashboardStatus(activeCount, pendingCount) {
  var activeElement = document.getElementById("activeRequestsCount");
  var pendingElement = document.getElementById("pendingRequestsCount");

  if (activeElement) activeElement.textContent = activeCount;
  if (pendingElement) pendingElement.textContent = pendingCount;
}


// EDITING & UPDATING
function initiateRequestEditing(requestId) {
  apiFetchReliefRequests().then(function (apiResponse) {
    if (apiResponse.status != "success") return;

    var selectedRequest = null;
    for (var i = 0; i < apiResponse.data.length; i++) {
      if (apiResponse.data[i].requestId == requestId) {
        selectedRequest = apiResponse.data[i];
        break;
      }
    }

    if (!selectedRequest) return;
    activeEditingRequestId = selectedRequest.requestId;

    var dataFields = [
      "reliefType",
      "district",
      "divisionalSecretariat",
      "gnDivision",
      "contactPersonName",
      "contactNumber",
      "address",
      "familyMemberCount",
      "floodSeverityLevel",
      "description",
    ];

    for (var j = 0; j < dataFields.length; j++) {
      var inputElement = document.getElementById("edit_" + dataFields[j]);
      if (inputElement) {
        inputElement.value = selectedRequest[dataFields[j]] || "";
      }
    }
    document.getElementById("editModal").showModal();
  });
}

function submitRequestUpdates() {
  if (!activeEditingRequestId) return;

  var requestPayload = {
    reliefType: document.getElementById("edit_reliefType").value,
    district: document.getElementById("edit_district").value,
    divisionalSecretariat: document.getElementById("edit_divisionalSecretariat")
      .value,
    gnDivision: document.getElementById("edit_gnDivision").value,
    contactPersonName: document.getElementById("edit_contactPersonName").value,
    contactNumber: document.getElementById("edit_contactNumber").value,
    address: document.getElementById("edit_address").value,
    familyMemberCount: document.getElementById("edit_familyMemberCount").value,
    floodSeverityLevel: document.getElementById("edit_floodSeverityLevel")
      .value,
    description: document.getElementById("edit_description").value,
  };

  fetch("php/relief_request.php?id=" + activeEditingRequestId, {
    method: "PUT",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(requestPayload),
  })
    .then(function (res) {
      return res.json();
    })
    .then(function (apiResponse) {
      showPopup(apiResponse.message, apiResponse.status);
      if (apiResponse.status == "success") {
        document.getElementById("editModal").close();
        displayUserReliefRequests();
      }
    })
    .catch(function () {
      showPopup("Communication error.", "error");
    });
}


// NEW REQUEST SUBMISSION 
function submitNewReliefRequest() {
  function getFieldValue(fieldId) {
    var element = document.getElementById(fieldId);
    return element ? element.value.trim() : "";
  }

  var requestPayload = {
    reliefType: getFieldValue("reliefType"),
    district: getFieldValue("district"),
    divisionalSecretariat: getFieldValue("divisionalSecretariat"),
    gnDivision: getFieldValue("gnDivision"),
    contactPersonName: getFieldValue("contactPersonName"),
    contactNumber: getFieldValue("contactNumber"),
    address: getFieldValue("address"),
    familyMemberCount: getFieldValue("familyMemberCount"),
    floodSeverityLevel: getFieldValue("floodSeverityLevel"),
    description: getFieldValue("description"),
  };

  if (
    !requestPayload.reliefType ||
    !requestPayload.district ||
    !requestPayload.divisionalSecretariat ||
    !requestPayload.gnDivision ||
    !requestPayload.contactPersonName ||
    !requestPayload.contactNumber ||
    !requestPayload.address ||
    !requestPayload.floodSeverityLevel
  ) {
    showPopup(
      "All fields required.",
      "error",
    );
    return;
  }

  fetch("php/relief_request.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(requestPayload),
  })
    .then(function (res) {
      return res.json();
    })
    .then(function (apiResponse) {
      showPopup(apiResponse.message, apiResponse.status);
      if (apiResponse.status == "success") {
        setTimeout(function () {
          window.location.href = "person_index.html";
        }, 1500);
      }
    })
    .catch(function () {
      showPopup("Submission failed.", "error");
    });
}


// DELETION
function removeReliefRequestRecord(requestId) {
  if (
    !window.SILENT_MODE &&
    !confirm("Are you certain you want to permanently delete this request?")
  ) {
    return;
  }

  fetch("php/relief_request.php?id=" + requestId, {
    method: "DELETE",
  })
    .then(function (res) {
      return res.json();
    })
    .then(function (apiResponse) {
      showPopup(apiResponse.message, apiResponse.status);
      if (apiResponse.status == "success") {
        displayUserReliefRequests();
      }
    })
    .catch(function () {
      showPopup("Delete failed.", "error");
    });
}

function fetchAndDisplayUserName() {
  fetch("php/session_check.php")
    .then(function (res) {
      return res.json();
    })
    .then(function (apiResponse) {
      if (!apiResponse.loggedIn) {
        window.location.href = "login.html";
        return;
      }
      if (apiResponse.role == "admin") {
        window.location.href = "admin_dashboard.html";
        return;
      }
      var displayNameElement = document.getElementById("userNameDisplay");
      if (displayNameElement) {
        displayNameElement.textContent = apiResponse.fullName || "User";
      }
    })
    .catch(function () {
      window.location.href = "login.html";
    });
}


// INITIALIZATION 
document.addEventListener("DOMContentLoaded", function () {
  var requestsList = document.getElementById("assistance-requests-list");
  var creationForm = document.getElementById("createRequestForm");

  if (requestsList || creationForm) {
    fetchAndDisplayUserName();
    if (requestsList) {
      displayUserReliefRequests();
    }
  }
});
