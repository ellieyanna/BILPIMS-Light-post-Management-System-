<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Istok+Web:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../styles/styles.css">
    <style>
        body {
            font-family: 'Istok Web', sans-serif;
            height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        /* Login-card overrides (too specific for shared CSS) */
        .input-group { margin-bottom: 20px; position: relative; }
        .input-group label { display: block; font-weight: bold; margin-bottom: 8px; }
        .input-group input {
            width: calc(100% - 30px);
            padding: 15px;
            padding-right: 36px;
            border-radius: 5px;
            border: 1px solid var(--color-border);
            font-size: 16px;
            margin-bottom: 4px;
        }
        .login-submit {
            display: block;
            width: 60%;
            max-width: 300px;
            margin: 30px auto 0;
            padding: 15px;
            background-color: var(--color-primary);
            color: var(--color-white);
            font-size: 18px;
            font-weight: 700;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            transition: background-color var(--transition);
        }
        .login-submit:hover { background-color: var(--color-primary-dark); }
        .login-submit:disabled { opacity: 0.6; cursor: not-allowed; }
        .field-error { color: var(--color-error); font-size: 14px; margin-bottom: 6px; }
        /* Floating error toast (role-mismatch) */
        .error-toast {
            position: fixed;
            top: 50%; left: 50%;
            transform: translate(-50%, -50%);
            background-color: var(--color-danger);
            color: var(--color-white);
            padding: 15px 30px;
            border-radius: 5px;
            box-shadow: var(--shadow-md);
            z-index: var(--z-modal);
            opacity: 1;
            transition: opacity 0.5s ease-in-out;
        }
        .error-toast.hide { opacity: 0; }
    </style>
</head>
<body class="page-bg">

<a href="../index.php" class="back-home">Back to Home</a>

<div class="admin-login-container">
    <h2>LOGIN</h2>

    <div class="input-group">
        <label for="email">Email Address:</label>
        <input type="email" id="email" placeholder="Enter your email" oninput="checkEmail()">
        <div id="email-error" class="field-error"></div>
    </div>

    <div class="input-group">
        <label for="password">Password:</label>
        <input type="password" id="password" placeholder="Enter your password">
        <div class="show-password-container" onclick="togglePassword()">
            <img id="eye-icon" src="../styles/images/closed-eye-icon.png" alt="Show Password">
        </div>
        <div id="password-error" class="field-error"></div>
    </div>

    <div id="centered-error" class="centered-error"></div>
    <button class="login-submit" id="login-btn" onclick="login()">Login</button>
</div>

<script type="module">
    import { auth, db } from '../firebase/firebase-config.js';
    import { signInWithEmailAndPassword, signOut } from '../firebase/firebase-auth.js';
    import { ref, get, child } from '../firebase/firebase-database.js';

    const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;

    window.login = function () {
        const email         = document.getElementById('email').value.trim();
        const password      = document.getElementById('password').value;
        const emailError    = document.getElementById('email-error');
        const passwordError = document.getElementById('password-error');
        const centeredError = document.getElementById('centered-error');

        emailError.textContent    = '';
        passwordError.textContent = '';
        centeredError.textContent = '';

        let hasError = false;

        if (!email) {
            emailError.textContent = 'Please enter your email.';
            hasError = true;
        } else if (!emailRegex.test(email)) {
            emailError.textContent = 'Please enter a valid email address.';
            hasError = true;
        }

        if (!password) {
            passwordError.textContent = 'Please enter your password.';
            hasError = true;
        }

        if (hasError) return;

        signInWithEmailAndPassword(auth, email, password)
            .then((userCredential) => {
                const user   = userCredential.user;
                const dbRef  = ref(db);
                return get(child(dbRef, `users/${user.uid}`)).then((snapshot) => {
                    if (!snapshot.exists()) {
                        centeredError.textContent = 'User data not found.';
                        return signOut(auth);
                    }
                    if (snapshot.val().role === 'admin') {
                        window.location.href = 'admin_home.php';
                    } else {
                        showErrorToast('Only admins can log in on this page.');
                        signOut(auth);
                    }
                });
            })
            .catch((error) => {
                if (error.code === 'auth/user-not-found') {
                    emailError.textContent = 'Account not found.';
                } else if (error.code === 'auth/wrong-password') {
                    passwordError.textContent = 'Wrong password. Please try again.';
                } else if (error.code === 'auth/invalid-credential') {
                    centeredError.textContent = 'Login failed. Please check your email and password.';
                } else {
                    centeredError.textContent = 'Login failed. Please try again.';
                }
            });
    };

    window.checkEmail = function () {
        const email         = document.getElementById('email').value;
        const emailError    = document.getElementById('email-error');
        const valid         = emailRegex.test(email);

        emailError.textContent    = (email && !valid) ? 'Please enter a valid email address.' : '';
    };

    window.togglePassword = function () {
        const field = document.getElementById('password');
        const icon  = document.getElementById('eye-icon');
        const show  = field.type === 'password';
        field.type  = show ? 'text'     : 'password';
        icon.src    = show ? '../styles/images/open-eye-icon.png' : '../styles/images/closed-eye-icon.png';
        icon.alt    = show ? 'Hide Password' : 'Show Password';
    };

    function showErrorToast(message) {
        const toast = document.createElement('div');
        toast.className   = 'error-toast';
        toast.textContent = message;
        document.body.appendChild(toast);
        setTimeout(() => {
            toast.classList.add('hide');
            setTimeout(() => toast.remove(), 500);
        }, 3000);
    }
</script>
</body>
</html>
