let signupOtpSent = false;
let forgotOtpSent = false;
let forgotVerified = false;

/* -----------------------------------
   PAGE SWITCHING
----------------------------------- */
function resetSignupOtpState() {
    signupOtpSent = false;
    const emailEl = document.getElementById("signupEmail");
    const otpEl = document.getElementById("signupOtp");
    const otpDiv = document.getElementById("signupOtpDiv");
    const btn = document.getElementById("signupOtpBtn");
    if (emailEl) emailEl.readOnly = false;
    if (otpEl) otpEl.value = "";
    if (otpDiv) otpDiv.style.display = "none";
    if (btn) {
        btn.disabled = false;
        btn.textContent = "Send OTP";
    }
}

function resetForgotForm() {
    forgotOtpSent = false;
    forgotVerified = false;
    const emailEl = document.getElementById("femail");
    const otpEl = document.getElementById("forgotOtp");
    const newEl = document.getElementById("newpass");
    const confirmEl = document.getElementById("confirmpass");
    const otpDiv = document.getElementById("otpDiv");
    const resetDiv = document.getElementById("resetDiv");
    const btn = document.getElementById("forgotOtpBtn");
    if (emailEl) {
        emailEl.readOnly = false;
        emailEl.value = "";
    }
    if (otpEl) otpEl.value = "";
    if (newEl) newEl.value = "";
    if (confirmEl) confirmEl.value = "";
    if (otpDiv) otpDiv.style.display = "none";
    if (resetDiv) resetDiv.style.display = "none";
    if (btn) {
        btn.disabled = false;
        btn.textContent = "Send OTP";
    }
}

function showPage(page) {
    const pages = ["home", "adminLogin", "signup", "login", "forgot"];
    pages.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.add("hide");
    });
    const target = document.getElementById(page);
    if (target) target.classList.remove("hide");
    if (page === "forgot") {
        resetForgotForm();
    }
    if (page === "signup") {
        resetSignupOtpState();
    }
    if (window.location.search) {
        window.history.replaceState({}, document.title, window.location.pathname);
    }
    clearAlert();
}

function showAlert(message, type = "error") {
    const box = document.getElementById("globalAlert");
    if (!box) {
        alert(message);
        return;
    }
    box.textContent = message;
    box.className = "alert " + (type === "success" ? "alert-success" : "alert-error");
    box.classList.remove("hide");
}

function clearAlert() {
    const box = document.getElementById("globalAlert");
    if (box) box.classList.add("hide");
}

/* Read URL query parameters on load (e.g., ?view=login&msg=...) */
document.addEventListener("DOMContentLoaded", () => {
    const params = new URLSearchParams(window.location.search);
    const view = params.get("view");
    const msg = params.get("msg");
    const type = params.get("type") || "error";

    if (view && document.getElementById(view)) {
        showPage(view);
    }
    if (msg) {
        const target = document.getElementById(view || "home");
        if (target) {
            const container = target.querySelector(".form-card");
            if (container) {
                const notice = document.createElement("div");
                notice.className = "alert " + (type === "success" ? "alert-success" : "alert-error");
                notice.textContent = msg;
                const heading = container.querySelector("h2");
                if (heading && heading.nextSibling) {
                    container.insertBefore(notice, heading.nextSibling);
                } else {
                    container.prepend(notice);
                }
            }
        }
    }
});

/* -----------------------------------
   PHONE NUMBER FORMAT + VALIDATION
----------------------------------- */
function formatIndianPhone(input) {
    let raw = input.value;
    if (!raw.startsWith("+91")) {
        raw = "+91" + raw.replace(/^\+?91?/, "");
    }
    const digits = raw.replace(/\D/g, "").substring(2, 12);
    input.value = "+91" + digits;
}

function isValidIndianNumber(phone) {
    return /^\+91[6-9][0-9]{9}$/.test(phone);
}

/* -----------------------------------
   FIELD VALIDATORS
----------------------------------- */
function validateFullName(name) {
    if (name.length === 0) return "Full name cannot be empty.";
    if (name.length > 50) return "Full name cannot exceed 50 characters.";
    if (name !== name.trim()) return "Full name cannot have leading or trailing spaces.";
    if (!/^[A-Za-z]+( [A-Za-z]+)*$/.test(name)) {
        return "Full name must contain only letters and single spaces between words.";
    }
    return "valid";
}

function validateEmail(email) {
    if (email.length === 0) return "Email cannot be empty.";
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        return "Please enter a valid email address.";
    }
    return "valid";
}

function validateUsername(username) {
    if (username.length < 5) return "Username must be at least 5 characters long.";
    if (!/^[A-Za-z0-9_]+$/.test(username)) {
        return "Username can contain only letters, numbers, and underscores.";
    }
    return "valid";
}

function validatePassword(pass) {
    if (pass.length < 6) return "Password must be at least 6 characters long.";
    if (/\s/.test(pass)) return "Password cannot contain spaces.";
    if (!/[!@#$%^&*()_+\-=\[\]{};':"\\|,.<>/?]/.test(pass)) {
        return "Password must contain at least one special character.";
    }
    return "valid";
}

/* -----------------------------------
   SIGNUP (EMAIL OTP VERIFIED SERVER-SIDE)
----------------------------------- */
function sendSignupOTP() {
    const emailInput = document.getElementById("signupEmail");
    const email = emailInput.value.trim().toLowerCase();
    const btn = document.getElementById("signupOtpBtn");

    const emailCheck = validateEmail(email);
    if (emailCheck !== "valid") return alert(emailCheck);

    btn.disabled = true;
    btn.textContent = "Sending...";

    fetch("request_otp.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: new URLSearchParams({
            email: email,
            purpose: "signup"
        })
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        if (!data.ok) {
            btn.textContent = "Send OTP";
            return alert(data.message || "Could not send OTP.");
        }
        signupOtpSent = true;
        emailInput.readOnly = true;
        btn.textContent = "Resend OTP";
        document.getElementById("signupOtp").value = "";
        document.getElementById("signupOtpDiv").style.display = "block";
        alert(data.message || "OTP sent to your email.");
    })
    .catch(() => {
        btn.disabled = false;
        btn.textContent = "Send OTP";
        alert("Network error while sending OTP.");
    });
}

function signup() {
    const fullName = document.getElementById("fullname").value;
    const email = document.getElementById("signupEmail").value.trim().toLowerCase();
    const age = document.getElementById("signupAge").value;
    const gender = document.getElementById("signupGender").value;
    const username = document.getElementById("suUsername").value.trim();
    const pass = document.getElementById("suPassword").value;
    const confirmPass = document.getElementById("suConfirmPassword").value;
    const phone = document.getElementById("signupPhone").value;
    const enteredOtp = document.getElementById("signupOtp").value.trim();

    const nameCheck = validateFullName(fullName);
    if (nameCheck !== "valid") return alert(nameCheck);

    const emailCheck = validateEmail(email);
    if (emailCheck !== "valid") return alert(emailCheck);

    if (!signupOtpSent || enteredOtp === "") {
        return alert("Please request and enter the OTP sent to your email.");
    }

    if (age === "" || isNaN(age) || Number(age) < 10 || Number(age) > 100) {
        return alert("Age must be between 10 and 100.");
    }
    if (gender === "") return alert("Please select your gender.");

    const userCheck = validateUsername(username);
    if (userCheck !== "valid") return alert(userCheck);

    const passCheck = validatePassword(pass);
    if (passCheck !== "valid") return alert(passCheck);

    const passMsg = document.getElementById("passMsg");
    if (pass !== confirmPass) {
        passMsg.style.display = "block";
        return alert("Passwords do not match.");
    }
    passMsg.style.display = "none";

    if (!isValidIndianNumber(phone)) return alert("Enter a valid Indian phone number.");

    fetch("signup.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: new URLSearchParams({
            fullname: fullName,
            email: email,
            age: age,
            gender: gender,
            username: username,
            password: pass,
            phone: phone,
            otp: enteredOtp
        })
    })
    .then(res => res.text())
    .then(data => {
        const result = data.trim();
        if (result === "success") {
            resetSignupOtpState();
            alert("Account created successfully. Please log in.");
            showPage("login");
        } else {
            alert(result);
        }
    })
    .catch(() => alert("Network error while creating account."));
}

/* -----------------------------------
   FORGOT PASSWORD (EMAIL OTP VERIFIED SERVER-SIDE)
----------------------------------- */
function sendForgotOTP() {
    const emailInput = document.getElementById("femail");
    const email = emailInput.value.trim().toLowerCase();
    const btn = document.getElementById("forgotOtpBtn");

    const emailCheck = validateEmail(email);
    if (emailCheck !== "valid") return alert(emailCheck);

    btn.disabled = true;
    btn.textContent = "Sending...";

    fetch("request_otp.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: new URLSearchParams({
            email: email,
            purpose: "forgot"
        })
    })
    .then(res => res.json())
    .then(data => {
        btn.disabled = false;
        if (!data.ok) {
            btn.textContent = "Send OTP";
            return alert(data.message || "Could not send OTP.");
        }
        forgotOtpSent = true;
        forgotVerified = false;
        emailInput.readOnly = true;
        btn.textContent = "Resend OTP";
        document.getElementById("forgotOtp").value = "";
        document.getElementById("resetDiv").style.display = "none";
        document.getElementById("otpDiv").style.display = "block";
        alert(data.message || "OTP sent to your email.");
    })
    .catch(() => {
        btn.disabled = false;
        btn.textContent = "Send OTP";
        alert("Network error while requesting OTP.");
    });
}

function verifyForgotOtp() {
    const email = document.getElementById("femail").value.trim().toLowerCase();
    const entered = document.getElementById("forgotOtp").value.trim();
    if (!forgotOtpSent || !entered) {
        return alert("Please enter the OTP sent to your email.");
    }

    fetch("reset_password.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: new URLSearchParams({
            action: "verify",
            email: email,
            otp: entered
        })
    })
    .then(res => res.text())
    .then(data => {
        const result = data.trim();
        if (result === "verified") {
            forgotVerified = true;
            alert("OTP verified. Enter your new password.");
            document.getElementById("resetDiv").style.display = "block";
        } else {
            forgotVerified = false;
            alert(result);
        }
    })
    .catch(() => alert("Network error while verifying OTP."));
}

function resetPassword() {
    if (!forgotVerified) return alert("Please verify the OTP first.");

    const email = document.getElementById("femail").value.trim().toLowerCase();
    const newpass = document.getElementById("newpass").value;
    const confirmpass = document.getElementById("confirmpass").value;

    const passCheck = validatePassword(newpass);
    if (passCheck !== "valid") return alert(passCheck);
    if (newpass !== confirmpass) return alert("Passwords do not match.");

    fetch("reset_password.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: new URLSearchParams({
            action: "reset",
            email: email,
            password: newpass
        })
    })
    .then(res => res.text())
    .then(data => {
        const result = data.trim();
        if (result === "success") {
            resetForgotForm();
            alert("Password reset successfully. Please log in.");
            showPage("login");
        } else {
            alert(result);
        }
    })
    .catch(() => alert("Network error while resetting password."));
}
