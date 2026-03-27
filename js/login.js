// User Login Logic

function processUserLogin() {
  var emailInput = document.getElementById("email").value.trim();
  var passwordInput = document.getElementById("password").value;

  if (emailInput == "" || passwordInput == "") {
    showPopup("Email and password required.", "error");
    return;
  }

  var loginButton = document.getElementById("loginBtn");
  if (loginButton) {
    loginButton.disabled = true;
  }

  fetch("php/login.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ email: emailInput, password: passwordInput }),
  })
    .then(function (fetchResponse) {
      return fetchResponse.json();
    })
    .then(function (authResponse) {
      if (authResponse.status == "success") {
        window.location.href = "person_index.html";
      } else {
        showPopup(authResponse.message || "Authentication failed.", "error");
        if (loginButton) {
          loginButton.disabled = false;
        }
      }
    })
    .catch(function () {
      showPopup("Network error. Try again.", "error");
      if (loginButton) {
        loginButton.disabled = false;
      }
    });
}

document.addEventListener("DOMContentLoaded", function () {
  // Enter key listener for convenience
  document.addEventListener("keydown", function (event) {
    if (event.key == "Enter") {
      processUserLogin();
    }
  });
});
