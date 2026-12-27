<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Committee Sign Up</title>
    <link href="https://fonts.googleapis.com/css2?family=Istok+Web:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../styles/styles.css">
    <style>
        body { font-family:'Istok Web',sans-serif; height:100vh; display:flex; justify-content:center; align-items:center; }
        .container { background:#fff; border-radius:8px; padding:30px; box-shadow:var(--shadow-md); max-width:600px; width:100%; min-height:380px; position:relative; }
        .container h2 { text-align:center; margin-bottom:20px; }
        .input-group { margin-bottom:10px; position:relative; }
        .input-group label { display:block; font-weight:bold; margin-bottom:5px; }
        .input-group input { width:calc(100% - 30px); padding:15px; padding-right:36px; border-radius:5px; border:1px solid var(--color-border); font-size:16px; margin-bottom:8px; }
        .signup-submit { display:block; width:60%; max-width:300px; margin:20px auto; padding:15px; background-color:var(--color-primary); color:#fff; font-size:18px; font-weight:700; border-radius:5px; border:none; cursor:pointer; transition:background-color var(--transition); }
        .signup-submit:hover { background-color:var(--color-primary-dark); }
        .signup-submit:disabled { background-color:#ccc; cursor:not-allowed; }
        .field-error { color:var(--color-error); font-size:14px; }
        .login-link { display:block; margin-top:10px; text-align:center; font-size:16px; }
        .success-toast { position:fixed; top:50%; left:50%; transform:translate(-50%,-50%); background-color:var(--color-primary); color:#fff; padding:15px 30px; border-radius:5px; box-shadow:var(--shadow-md); z-index:var(--z-modal); text-align:center; max-width:400px; opacity:1; transition:opacity 0.5s ease-in-out; }
        .success-toast.hide { opacity:0; }
    </style>
</head>
<body class="page-bg">
<a href="../index.php" class="back-home">Back to Home</a>
<div class="container">
    <h2>SIGN UP</h2>
    <div class="input-group"><label for="firstName">First Name:</label><input type="text" id="firstName" placeholder="First Name" oninput="validateFirstName()"></div>
    <div class="input-group"><label for="lastName">Last Name:</label><input type="text" id="lastName" placeholder="Last Name" disabled oninput="validateLastName()"></div>
    <div class="input-group"><label for="email">Email Address:</label><input type="email" id="email" placeholder="Enter your email" disabled oninput="validateEmail()"></div>
    <div class="input-group">
        <label for="password">Password:</label>
        <input type="password" id="password" placeholder="Enter your password" disabled oninput="validatePassword()">
        <div class="show-password-container" onclick="togglePassword()"><img id="eye-icon" src="../styles/images/closed-eye-icon.png" alt="Show Password"></div>
    </div>
    <div id="error-message" class="field-error"></div>
    <button class="signup-submit" id="signup-btn" onclick="signUp()" disabled>Sign Up</button>
    <a href="committee_login.php" class="login-link">Already have an account? Login</a>
</div>
<script type="module">
    import { auth, db } from '../firebase/firebase-config.js';
    import { createUserWithEmailAndPassword, signOut, fetchSignInMethodsForEmail } from '../firebase/firebase-auth.js';
    import { ref, set } from '../firebase/firebase-database.js';
    const emailRegex=/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    const passwordRegex=/^(?=.*[a-zA-Z])(?=.*[\d_\-+@$!%*?&#])[A-Za-z\d_\-+@$!%*?&#]{8,}$/;
    function setDisabled(id,state){const el=document.getElementById(id);if(!el)return;el.disabled=state;if(state&&el.tagName==='INPUT')el.value='';}
    window.validateFirstName=function(){const ok=document.getElementById('firstName').value.trim()!=='';setDisabled('lastName',!ok);if(!ok){setDisabled('email',true);setDisabled('password',true);setDisabled('signup-btn',true);}};
    window.validateLastName=function(){const ok=document.getElementById('lastName').value.trim()!=='';setDisabled('email',!ok);if(!ok){setDisabled('password',true);setDisabled('signup-btn',true);}};
    window.validateEmail=function(){const email=document.getElementById('email').value,valid=emailRegex.test(email);setDisabled('password',!valid);if(!valid)setDisabled('signup-btn',true);validatePassword();};
    window.validatePassword=function(){const pw=document.getElementById('password').value,err=document.getElementById('error-message'),ok=passwordRegex.test(pw);setDisabled('signup-btn',!ok);err.textContent=(pw.length>0&&!ok)?'Password must be 8+ chars with letters and digits or special chars.':'';}; 
    window.signUp=async function(){const firstName=document.getElementById('firstName').value.trim(),lastName=document.getElementById('lastName').value.trim(),email=document.getElementById('email').value.trim(),password=document.getElementById('password').value,errEl=document.getElementById('error-message');errEl.textContent='';if(!firstName||!lastName||!email||!password){errEl.textContent='Please fill in all fields.';return;}try{const methods=await fetchSignInMethodsForEmail(auth,email);if(methods.length>0){errEl.textContent='An account with this email already exists.';return;}const{user}=await createUserWithEmailAndPassword(auth,email,password);await set(ref(db,'users/'+user.uid),{firstName,lastName,email,role:'',emailVerified:'not yet verified'});await signOut(auth);showSuccessToast('Sign-up complete! You can log in once the admin verifies your account.');setTimeout(()=>{window.location.href='committee_login.php';},5000);}catch(err){console.error(err);errEl.textContent='Sign-up failed. Please try again.';}};
    window.togglePassword=function(){const field=document.getElementById('password'),icon=document.getElementById('eye-icon'),show=field.type==='password';field.type=show?'text':'password';icon.src=show?'../styles/images/open-eye-icon.png':'../styles/images/closed-eye-icon.png';};
    function showSuccessToast(msg){const t=Object.assign(document.createElement('div'),{className:'success-toast',textContent:msg});document.body.appendChild(t);setTimeout(()=>{t.classList.add('hide');setTimeout(()=>t.remove(),500);},4500);}
</script>
</body>
</html>
