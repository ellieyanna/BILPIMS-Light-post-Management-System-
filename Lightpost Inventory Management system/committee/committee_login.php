<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Committee Login</title>
    <link href="https://fonts.googleapis.com/css2?family=Istok+Web:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../styles/styles.css">
    <style>
        body { font-family:'Istok Web',sans-serif; height:100vh; display:flex; justify-content:center; align-items:center; }
        .container { background:#fff; border-radius:8px; padding:30px; box-shadow:var(--shadow-md); max-width:600px; width:100%; min-height:410px; position:relative; }
        .container h2 { text-align:center; margin-bottom:20px; }
        .input-group { margin-bottom:20px; position:relative; }
        .input-group label { display:block; font-weight:bold; margin-bottom:8px; }
        .input-group input { width:calc(100% - 30px); padding:15px; padding-right:36px; border-radius:5px; border:1px solid var(--color-border); font-size:16px; margin-bottom:4px; }
        .field-error { color:var(--color-error); font-size:14px; margin-bottom:6px; }
        .forgot-password { position:absolute; right:0; top:100%; font-size:14px; color:#007bff; cursor:pointer; }
        .forgot-password:hover { text-decoration:underline; }
        .login-submit { display:block; width:60%; max-width:300px; margin:30px auto 0; padding:15px; background-color:var(--color-primary); color:#fff; font-size:18px; font-weight:700; border-radius:5px; border:none; cursor:pointer; transition:background-color var(--transition); }
        .login-submit:hover { background-color:var(--color-primary-dark); }
        .login-submit:disabled { opacity:0.6; cursor:not-allowed; }
        .signup-link { display:block; margin-top:15px; text-align:center; font-size:16px; }
        .reset-button { display:block; width:100%; margin-top:15px; background-color:var(--color-danger); color:#fff; font-size:16px; padding:10px; border-radius:5px; border:none; cursor:pointer; transition:background-color var(--transition); }
        .reset-button:hover { background-color:var(--color-danger-dark); }
        .success { color:#28a745; font-size:14px; margin-top:10px; }
        .error-toast { position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); background-color:var(--color-danger); color:#fff; padding:15px 30px; border-radius:5px; box-shadow:var(--shadow-md); z-index:var(--z-modal); opacity:1; transition:opacity 0.5s ease-in-out; }
        .error-toast.hide { opacity:0; }
    </style>
</head>
<body class="page-bg">
<a href="../index.php" class="back-home">Back to Home</a>
<div class="container">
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
        <div class="forgot-password" onclick="openModal()">Forgot Password?</div>
        <div id="password-error" class="field-error"></div>
    </div>
    <div id="centered-error" class="centered-error"></div>
    <button class="login-submit" id="login-btn" onclick="login()">Login</button>
    <a href="committee_signup.php" class="signup-link">Don't have an account? Sign Up</a>
</div>
<div id="forgotPasswordModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeModal()">&times;</span>
        <p>Enter your email address for password reset:</p>
        <input type="email" id="reset-email" placeholder="your-email@example.com" style="width:100%;padding:8px;margin:10px 0;">
        <button class="reset-button" onclick="resetPassword()">Send Reset Link</button>
        <div id="modal-error" class="field-error"></div>
        <div id="modal-success" class="success"></div>
    </div>
</div>
<script type="module">
    import { auth, db } from '../firebase/firebase-config.js';
    import { signInWithEmailAndPassword, signOut, sendPasswordResetEmail } from '../firebase/firebase-auth.js';
    import { ref, get, child } from '../firebase/firebase-database.js';
    const emailRegex = /^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    window.login = function() {
        const email=document.getElementById('email').value.trim(), password=document.getElementById('password').value;
        const emailError=document.getElementById('email-error'), passwordError=document.getElementById('password-error'), centeredError=document.getElementById('centered-error');
        emailError.textContent=passwordError.textContent=centeredError.textContent='';
        let hasError=false;
        if(!email){emailError.textContent='Please enter your email.';hasError=true;}
        else if(!emailRegex.test(email)){emailError.textContent='Please enter a valid email address.';hasError=true;}
        if(!password){passwordError.textContent='Please enter your password.';hasError=true;}
        if(hasError)return;
        signInWithEmailAndPassword(auth,email,password)
            .then(({user})=>get(child(ref(db),`users/${user.uid}`)).then(snap=>{
                if(!snap.exists()){showToast('Account not found.');return signOut(auth);}
                const data=snap.val();
                if(data.role==='admin'){showToast('Admin accounts must log in via the Admin page.');signOut(auth);}
                else if(data.emailVerified==='verified'){window.location.href='committee_home.php';}
                else{showToast('Your account has not been verified by the admin yet.');signOut(auth);}
            }))
            .catch(err=>{
                if(err.code==='auth/user-not-found')emailError.textContent='Account not found.';
                else if(err.code==='auth/wrong-password')passwordError.textContent='Wrong password.';
                else if(err.code==='auth/invalid-credential')centeredError.textContent='Login failed. Check your email and password.';
                else centeredError.textContent='Login failed. Please try again.';
            });
    };
    window.checkEmail=function(){const email=document.getElementById('email').value,valid=emailRegex.test(email);document.getElementById('email-error').textContent=(email&&!valid)?'Please enter a valid email address.':'';};
    window.togglePassword=function(){const field=document.getElementById('password'),icon=document.getElementById('eye-icon'),show=field.type==='password';field.type=show?'text':'password';icon.src=show?'../styles/images/open-eye-icon.png':'../styles/images/closed-eye-icon.png';};
    window.openModal=()=>{document.getElementById('forgotPasswordModal').style.display='block';};
    window.closeModal=()=>{document.getElementById('forgotPasswordModal').style.display='none';};
    window.resetPassword=function(){const email=document.getElementById('reset-email').value.trim(),errEl=document.getElementById('modal-error'),succEl=document.getElementById('modal-success');errEl.textContent=succEl.textContent='';if(!email||!emailRegex.test(email)){errEl.textContent='Please enter a valid email.';return;}sendPasswordResetEmail(auth,email).then(()=>{succEl.textContent='Reset link sent!';document.getElementById('reset-email').value='';}).catch(err=>{errEl.textContent=err.message;});};
    function showToast(msg){const t=Object.assign(document.createElement('div'),{className:'error-toast',textContent:msg});document.body.appendChild(t);setTimeout(()=>{t.classList.add('hide');setTimeout(()=>t.remove(),500);},3000);}
</script>
</body>
</html>
