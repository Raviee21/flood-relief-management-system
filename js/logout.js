// User Logout Logic
 
function processUserLogout() {
  fetch("php/logout.php", { method: "POST" })
    .then(function (fetchResponse) {
      window.location.href = "login.html";
    })
    .catch(function () {
      console.log("Authentication service: Logout request failed.");
    });
}
