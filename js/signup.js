// User Registration Logic

function processUserRegistration() {
  var fullUserName = document.getElementById("name").value.trim();
  var emailAddress = document.getElementById("email").value.trim();
  var accountPassword = document.getElementById("password").value;
  var confirmPassword = document.getElementById("confirm_password").value;

  if (emailAddress == "" || accountPassword == "" || confirmPassword == "") {
    showPopup("All fields are required.", "error");
    return;
  }

  if (accountPassword !== confirmPassword) {
    showPopup("Passwords do not match.", "error");
    return;
  }

  if (accountPassword.length < 6) {
    showPopup("Password must be at least 6 chars.", "error");
    return;
  }

  var registrationPayload = JSON.stringify({
    name: fullUserName,
    email: emailAddress,
    password: accountPassword,
  });

  fetch("php/signup.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: registrationPayload,
  })
    .then(function (fetchResponse) {
      return fetchResponse.json();
    })
    .then(function (registrationResponse) {
      if (registrationResponse.status == "success") {
        showPopup("Account created! Redirecting...", "success");

        setTimeout(function () {
          window.location.href = "login.html";
        }, 1500);
      } else {
        showPopup(
          registrationResponse.message || "Registration failed.",
          "error",
        );
      }
    })
    .catch(function () {
      showPopup("Network error. Try again.", "error");
    });
}
