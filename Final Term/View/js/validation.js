function validateUserForm(form) {
    let valid = true;

    function check(name, condition, message) {
        document.getElementById(name + "-error").textContent = condition ? "" : message;
        if (!condition) valid = false;
    }

    if (form.elements.username) {
        let username = form.elements.username.value.trim();
        if (form.id === "loginForm" && username.includes("@")) {
            check("username", /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(username), "Enter a valid email.");
        } else {
            check("username", /^[a-zA-Z0-9_]{4,20}$/.test(username), "Use 4–20 letters, numbers or underscores.");
        }
    }
    if (form.elements.phone) {
        let phone = form.elements.phone.value.trim();
        check("phone", /^(?:\+?88)?01[3-9]\d{8}$/.test(phone), "Enter a valid Bangladesh mobile number.");
    }
    if (form.querySelector('input[name="extra[]"]')) {
        let option = form.querySelector('input[name="extra[]"]:checked');
        check("extra", option, "Select at least one option.");
    }
    if (form.elements.confirm) {
        let password = form.elements.password.value;
        check("password", /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^a-zA-Z0-9\s]).{8,}$/u.test(password),
            "Include uppercase, lowercase, a number and a symbol in at least 8 characters.");
        check("confirm", password === form.elements.confirm.value, "Passwords do not match.");
    }
    return valid;
}

for (let form of document.querySelectorAll("#registrationForm, #loginForm")) {
    form.onsubmit = function () {
        return validateUserForm(form);
    };
}

document.addEventListener("click", function (event) {
    let button = event.target.closest("button.danger");
    if (button && !confirm(button.textContent.trim() + "?")) event.preventDefault();
});

window.addEventListener("pageshow", function (event) {
    if (event.persisted) location.reload();
});

document.addEventListener("reset", function (event) {
    let form = event.target;
    if (form.id !== "registrationForm" && form.id !== "loginForm") return;
    event.preventDefault();
    for (let field of form.querySelectorAll("input:not([type=hidden]), select")) {
        if (field.type === "checkbox" || field.type === "radio") field.checked = false;
        else field.value = "";
    }
    for (let error of form.querySelectorAll(".error-message")) error.textContent = "";
    document.querySelector(".notice.error")?.remove();
});
