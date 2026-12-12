// =====================================
// GRAINVAULT - AUTH PAGES JAVASCRIPT
// =====================================

document.addEventListener("DOMContentLoaded", () => {
    const alertBox = document.getElementById("alertBox");
    const params = new URLSearchParams(window.location.search);

    // 1. Display Feedback Alerts from PHP Redirects
    if (alertBox) {
        if (params.get("registered")) {
            showAlert("Account created successfully! Please sign in.", "success");
        } else if (params.get("error")) {
            showAlert("Invalid email or password. Please try again.", "error");
        } else if (params.get("exists")) {
            showAlert("An account with this email already exists.", "error");
        }
    }

    // 2. Toggle Password Visibility
    document.querySelectorAll(".toggle-password").forEach((btn) => {
        btn.addEventListener("click", () => {
            const input = btn.previousElementSibling;
            const icon = btn.querySelector("i");

            if (input.type === "password") {
                input.type = "text";
                icon.classList.replace("fa-eye", "fa-eye-slash");
            } else {
                input.type = "password";
                icon.classList.replace("fa-eye-slash", "fa-eye");
            }
        });
    });

    // 3. Registration Form Validation
    const registerForm = document.getElementById("registerForm");
    if (registerForm) {
        registerForm.addEventListener("submit", (e) => {
            const password = document.getElementById("password").value;
            const phone = document.getElementById("phone").value.trim();

            if (password.length < 6) {
                e.preventDefault();
                showAlert("Password must be at least 6 characters long.", "error");
                return;
            }

            if (phone.length < 10) {
                e.preventDefault();
                showAlert("Please enter a valid 10-digit phone number.", "error");
            }
        });
    }

    function showAlert(message, type) {
        if (!alertBox) return;
        const icon = type === "success" ? "fa-circle-check" : "fa-circle-exclamation";
        alertBox.className = `alert alert-${type} show`;
        alertBox.innerHTML = `<i class="fa-solid ${icon}"></i> <span>${message}</span>`;
    }
});