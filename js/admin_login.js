// Admin Login Logic
 
function processAdminLogin() {
  var emailInput    = document.getElementById("loginEmail").value.trim();
  var passwordInput = document.getElementById("loginPassword").value;

  if (emailInput == "") {
    showPopup("Admin email required.", "error");
    return;
  }
  if (passwordInput == "") {
    showPopup("Password required.", "error");
    return;
  }

  var loginBtn = document.getElementById("adminLoginBtn");
  if (loginBtn) loginBtn.disabled = true;

  fetch("php/admin_login.php", {
    method:  "POST",
    headers: { "Content-Type": "application/json" },
    body:    JSON.stringify({ email: emailInput, password: passwordInput })
  })
    .then(function (response) { return response.json(); })
    .then(function (result) {
      if (result.status == "success") {
        showPopup("Login successful!", "success");
        setTimeout(function () {
          window.location.href = "admin_dashboard.html";
        }, 1000);
      } else if (result.status == "first_login") {
        // Account is recognized but password isn't set yet (first time invite).
        setTimeout(function () {
          window.location.href = "admin_register.html";
        }, 1500);
      } else {
        showPopup(result.message || "Login failed.", "error");
        if (loginBtn) loginBtn.disabled = false;
      }
    })
    .catch(function () {
      showPopup("Network error. Try again.", "error");
      if (loginBtn) loginBtn.disabled = false;
    });
}

document.addEventListener("DOMContentLoaded", function () {
  document.addEventListener("keydown", function (event) {
    if (event.key == "Enter") {
      processAdminLogin();
    }
  });
});
