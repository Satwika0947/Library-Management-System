let signupOtp = null;
let forgotOtp = null;
let forgotVerified = false;

/* -----------------------------------
   PAGE SWITCHING
----------------------------------- */
function showPage(page) {
    const pages = ["home", "adminLogin", "signup", "login", "forgot"];
    pages.forEach(id => {
        const el = document.getElementById(id);
        if (el) el.classList.add("hide");
    });
    const target = document.getElementById(page);
    if (target) target.classList.remove("hide");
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
   SIGNUP (WITH DEMO OTP)
----------------------------------- */
function sendSignupOTP() {
    const phone = document.getElementById("signupPhone").value;
    if (!isValidIndianNumber(phone)) {
        alert("Enter a valid Indian phone number (+91 followed by 10 digits starting with 6-9).");
        return;
    }
    signupOtp = String(Math.floor(100000 + Math.random() * 900000));
    alert("Demo OTP (no SMS gateway connected): " + signupOtp);
    document.getElementById("signupOtpDiv").style.display = "block";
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
    if (!signupOtp || enteredOtp !== signupOtp) return alert("Please enter the valid OTP.");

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
            phone: phone
        })
    })
    .then(res => res.text())
    .then(data => {
        const result = data.trim();
        if (result === "success") {
            alert("Account created successfully. Please log in.");
            showPage("login");
        } else {
            alert(result);
        }
    })
    .catch(() => alert("Network error while creating account."));
}

/* -----------------------------------
   FORGOT PASSWORD (DEMO OTP + DB UPDATE)
----------------------------------- */
function sendForgotOTP() {
    const phone = document.getElementById("fphone").value;
    if (!isValidIndianNumber(phone)) {
        return alert("Enter a valid Indian phone number (+91 followed by 10 digits starting with 6-9).");
    }
    forgotOtp = String(Math.floor(100000 + Math.random() * 900000));
    forgotVerified = false;
    alert("Demo OTP (no SMS gateway connected): " + forgotOtp);
    document.getElementById("otpDiv").style.display = "block";
}

function verifyForgotOtp() {
    const entered = document.getElementById("forgotOtp").value.trim();
    if (forgotOtp && entered === forgotOtp) {
        forgotVerified = true;
        alert("OTP verified. Enter your new password.");
        document.getElementById("resetDiv").style.display = "block";
    } else {
        alert("Invalid OTP.");
    }
}

function resetPassword() {
    if (!forgotVerified) return alert("Please verify the OTP first.");

    const phone = document.getElementById("fphone").value;
    const newpass = document.getElementById("newpass").value;
    const confirmpass = document.getElementById("confirmpass").value;

    const passCheck = validatePassword(newpass);
    if (passCheck !== "valid") return alert(passCheck);
    if (newpass !== confirmpass) return alert("Passwords do not match.");

    fetch("reset_password.php", {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: new URLSearchParams({
            phone: phone,
            password: newpass
        })
    })
    .then(res => res.text())
    .then(data => {
        const result = data.trim();
        if (result === "success") {
            alert("Password reset successfully. Please log in.");
            showPage("login");
        } else {
            alert(result);
        }
    })
    .catch(() => alert("Network error while resetting password."));
}
