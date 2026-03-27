// Popup Logic
 
function showPopup(message, type) {
  if (!type) {
    type = "success";
  }
  var existing = document.getElementById("fms-popup");
  if (existing) {
    existing.remove();
  }
  var box = document.createElement("div");
  box.id = "fms-popup";
  box.textContent = message;
  box.className = "feedback-" + type;
  document.body.appendChild(box);
  setTimeout(function () {
    box.remove();
  }, 3000);
}
