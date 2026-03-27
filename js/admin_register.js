// Admin Invite Registration Logic
 
function processAdminRegister() {
  var email           = document.getElementById("regEmail").value.trim();
  var fullName        = document.getElementById("regName").value.trim();
  var password        = document.getElementById("regPassword").value;
  var confirmPassword = document.getElementById("regPasswordConfirm").value;

  if (email == "" || password == "" || confirmPassword == "") {
    showPopup("Required fields missing.", "error");
    return;
  }

  if (password.length < 6) {
    showPopup("Password too short (6+).", "error");
    return;
  }
  if (password !== confirmPassword) {
    showPopup("Passwords do not match.", "error");
    return;
  }

  var regBtn = document.getElementById("adminRegisterBtn");
  if (regBtn) regBtn.disabled = true;

  // The setup process first checks if the email is on the invite list.
  fetch("php/admin_login.php", {
    method:  "POST",
    headers: { "Content-Type": "application/json" },
    body:    JSON.stringify({ email: email, password: "check" })
  })
    .then(function (response) { return response.json(); })
    .then(function (result) {
      if (result.status == "first_login") {
        // Email found and not set up yet — proceed with setup
        completeAdminSetup(result.adminId, fullName, password);
      } else if (result.status == "success") {
        showPopup("Account already exists.", "error");
        if (regBtn) regBtn.disabled = false;
      } else if (result.message && result.message.indexOf("No admin account") >= 0) {
        showPopup("Admin invite not found.", "error");
        if (regBtn) regBtn.disabled = false;
      } else {
        // Password mismatch means account exists and has password — already set up
        showPopup("Account already exists.", "error");
        if (regBtn) regBtn.disabled = false;
      }
    })
    .catch(function () {
      showPopup("Network error. Please try again.", "error");
      if (regBtn) regBtn.disabled = false;
    });
}

function completeAdminSetup(adminId, fullName, password) {
  var regBtn = document.getElementById("adminRegisterBtn");

  fetch("php/admin_setup.php", {
    method:  "POST",
    headers: { "Content-Type": "application/json" },
    body:    JSON.stringify({
      adminId:  adminId,
      fullName: fullName,
      password: password
    })
  })
    .then(function (response) { return response.json(); })
    .then(function (result) {
      if (result.status == "success") {
        showPopup("Registration complete!", "success");
        setTimeout(function () {
          window.location.href = "admin_dashboard.html";
        }, 1500);
      } else {
        showPopup(result.message || "Setup failed.", "error");
        if (regBtn) regBtn.disabled = false;
      }
    })
    .catch(function () {
      showPopup("Network error. Please try again.", "error");
      if (regBtn) regBtn.disabled = false;
    });
}

document.addEventListener("DOMContentLoaded", function () {
  // Enter key listener for convenience
  document.addEventListener("keydown", function (event) {
    if (event.key == "Enter") {
      processAdminRegister();
    }
  });
});
