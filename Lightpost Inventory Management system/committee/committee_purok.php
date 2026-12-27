<?php
session_start();
include '../firebase/database/db_connect.php';

if (empty($_SESSION['uid'])) {
    header("Location: ../index.php");
    exit();
}
if(!isset($_GET['area'])){header("Location: committee_home.php");exit();}
$area=trim($_GET['area']);
$stmt=$conn->prepare("SELECT pole_number FROM lightposts WHERE area=? AND deleted_at IS NULL ORDER BY pole_number");
$stmt->bind_param("s",$area);$stmt->execute();
$lightposts=array_column($stmt->get_result()->fetch_all(MYSQLI_ASSOC),'pole_number');
$stmt->close();$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($area);?></title>
    <link rel="stylesheet" href="../styles/styles.css">
    <style>
        body{font-family:'Grenze',serif;}
        .lightpost-grid{display:grid;grid-template-columns:repeat(6,1fr);gap:10px;padding:20px;}
        .search-bar{position:absolute;top:60px;right:250px;}
        .search-bar input{padding:6px 10px;border:1px solid #ccc;border-radius:6px;font-size:14px;}
        .delete-account-btn{background-color:var(--color-danger)!important;}.delete-account-btn:hover{background-color:var(--color-danger-dark)!important;}
        .view-committee-btn{background-color:var(--color-accent-blue)!important;}.view-committee-btn:hover{background-color:#007B9A!important;}
    </style>
</head>
<body class="page-bg">
<div class="site-header">
    <a href="committee_home.php"><img src="../styles/images/back_icon.png" alt="Back" class="header-back-btn"></a>
    <img src="../styles/images/barangay_irisan_logo.png" alt="Logo" class="header-logo">
    <h1><?php echo htmlspecialchars($area);?></h1>
    <div class="search-bar"><input type="text" id="searchInput" placeholder="Search..." oninput="filterPoles()"></div>
    <div style="margin-left:auto;"><div class="profile-button" onclick="toggleProfileModal()"><img id="profilePhoto" src="../styles/images/default_profile.png" alt="Profile"></div></div>
</div>
<div class="lightpost-grid">
    <?php foreach($lightposts as $post):?>
    <div class="lightpost-container">
        <button class="lightpost-btn" onclick="location.href='committee_lightpost_details.php?pole_number=<?php echo urlencode($post);?>&area=<?php echo urlencode($area);?>'">
            <?php echo htmlspecialchars($post);?>
        </button>
    </div>
    <?php endforeach;?>
</div>
<div id="profileModal" class="profile-modal">
    <div class="profile-header">
        <div class="profile-photo-container"><img id="profilePhotoLarge" src="../styles/images/default_profile.png" alt="Profile Photo" class="profile-photo"><button class="change-photo-btn" onclick="document.getElementById('photoInput').click()">+</button></div>
        <div class="profile-name"><h2 id="fullNameDisplay"></h2><p id="emailDisplay"></p><p id="roleDisplay"></p></div>
    </div>
    <button class="close-btn" onclick="closeProfileModal()">&times;</button>
    <div class="profile-body">
        <input type="file" id="photoInput" accept="image/*" onchange="handlePhotoUpload(event)" style="display:none;">
        <button onclick="showChangePasswordForm()">Change Password</button>
        <form id="changePasswordForm" class="change-password-form">
            <div class="password-input-wrapper"><input type="password" id="currentPassword" placeholder="Current Password"><div class="show-password-container" onclick="togglePassword('currentPassword')"><img src="../styles/images/closed-eye-icon.png" alt="Show Password"></div></div>
            <div class="password-input-wrapper"><input type="password" id="newPassword" placeholder="New Password"><div class="show-password-container" onclick="togglePassword('newPassword')"><img src="../styles/images/closed-eye-icon.png" alt="Show Password"></div></div>
            <div class="password-input-wrapper"><input type="password" id="confirmPassword" placeholder="Confirm New Password"><div class="show-password-container" onclick="togglePassword('confirmPassword')"><img src="../styles/images/closed-eye-icon.png" alt="Show Password"></div></div>
            <div class="form-buttons"><button type="button" onclick="hideChangePasswordForm()" class="back-button">Back</button><button type="submit" class="update-button">Change Password</button></div>
        </form>
        <button onclick="showDeleteAccountConfirmation()" class="delete-account-btn">Delete Account</button>
        <div class="button-group"><button onclick="logout()" class="logout-btn">Logout</button><button onclick="showViewCommitteeModal()" class="view-committee-btn">View Committee</button></div>
    </div>
</div>
<div id="viewCommitteeModal" class="modal">
    <div class="modal-content" style="position:absolute;overflow-y:auto;top:20%;left:50%;transform:translate(-50%,-50%);width:90%;height:80%;max-width:1000px;background-color:var(--color-modal-bg);">
        <button class="modal-close-x" onclick="closeViewCommitteeModal()">&times;</button>
        <h2>Committee Members</h2><div id="userList"></div>
    </div>
</div>
<div id="customModal" class="modal"><div class="modal-content"><p id="modalText"></p><button id="modalConfirm">OK</button><button id="modalCancel">Cancel</button></div></div>
<div id="messageOverlay" class="message-overlay"><div class="message-box"><p id="messageText"></p></div></div>
<script type="module">
    import{auth,db,storage}from'../firebase/firebase-config.js';
    import{signOut,reauthenticateWithCredential,EmailAuthProvider,updatePassword,deleteUser}from'../firebase/firebase-auth.js';
    import{ref as dbRef,get,update,remove}from'../firebase/firebase-database.js';
    import{ref as storageRef,uploadBytesResumable,getDownloadURL}from'../firebase/firebase-storage.js';
    auth.onAuthStateChanged(user=>{if(!user){window.location.href='../index.php';return;}fetchProfile();});
    window.toggleProfileModal=()=>{const m=document.getElementById('profileModal');m.style.display=m.style.display==='block'?'none':'block';if(m.style.display==='block')fetchProfile();};
    window.closeProfileModal=()=>{document.getElementById('profileModal').style.display='none';};
    async function fetchProfile(){const user=auth.currentUser;if(!user)return;const snap=await get(dbRef(db,'users/'+user.uid));const data=snap.val();if(data){document.getElementById('fullNameDisplay').textContent=`${data.firstName||''} ${data.lastName||''}`.trim();document.getElementById('emailDisplay').textContent=user.email||'';document.getElementById('roleDisplay').textContent=data.role||'';if(data.photoURL){document.getElementById('profilePhoto').src=data.photoURL;document.getElementById('profilePhotoLarge').src=data.photoURL;}}}
    window.showChangePasswordForm=()=>{document.getElementById('changePasswordForm').style.display='block';};
    window.hideChangePasswordForm=()=>{document.getElementById('changePasswordForm').style.display='none';};
    document.getElementById('changePasswordForm').addEventListener('submit',async e=>{e.preventDefault();const user=auth.currentUser,cur=document.getElementById('currentPassword').value,newPw=document.getElementById('newPassword').value,confirm=document.getElementById('confirmPassword').value,regex=/^(?=.*[a-zA-Z])(?=.*[\d_\-+@$!%*?&#])[A-Za-z\d_\-+@$!%*?&#]{8,}$/;if(newPw!==confirm){showMessage('Passwords do not match.');return;}if(!regex.test(newPw)){showMessage('Password must be 8+ chars with letters and digits or special chars.');return;}try{await reauthenticateWithCredential(user,EmailAuthProvider.credential(user.email,cur));await updatePassword(user,newPw);showMessage('Password changed.');hideChangePasswordForm();}catch(err){showMessage(err.code==='auth/wrong-password'||err.code==='auth/invalid-credential'?'Current password incorrect.':'Error: '+err.message);}});
    window.showDeleteAccountConfirmation=()=>{showCustomModal('Delete your account? This cannot be undone.',async()=>{try{const user=auth.currentUser;await remove(dbRef(db,'users/'+user.uid));await deleteUser(user);window.location.href='../index.php';}catch(err){showMessage('Error: '+err.message);}});};
    window.handlePhotoUpload=event=>{const file=event.target.files[0],user=auth.currentUser;if(!file||!user)return;const task=uploadBytesResumable(storageRef(storage,'profile_photos/'+user.uid+'/profile.jpg'),file);task.on('state_changed',null,err=>showMessage('Upload error: '+err.message),async()=>{const url=await getDownloadURL(task.snapshot.ref);document.getElementById('profilePhoto').src=url;document.getElementById('profilePhotoLarge').src=url;await update(dbRef(db,'users/'+user.uid),{photoURL:url});showMessage('Photo updated!');});};
    window.logout=async()=>{try{await signOut(auth);window.location.href='../index.php';}catch(err){showMessage('Error: '+err.message);}};
    window.showViewCommitteeModal=()=>{document.getElementById('viewCommitteeModal').style.display='block';loadCommittee();};
    window.closeViewCommitteeModal=()=>{document.getElementById('viewCommitteeModal').style.display='none';};
    async function loadCommittee(){const ul=document.getElementById('userList');ul.innerHTML='Loading...';const snap=await get(dbRef(db,'users'));const users=snap.val();if(!users){ul.innerHTML='No members found.';return;}let html='<table><tr><th>Photo</th><th>Name</th><th>Email</th><th>Role</th><th>Contact</th></tr>';Object.values(users).filter(u=>u.emailVerified==='verified'||u.role==='admin').sort((a,b)=>{if(a.role==='admin'&&b.role!=='admin')return -1;if(a.role!=='admin'&&b.role==='admin')return 1;return`${a.firstName} ${a.lastName}`.localeCompare(`${b.firstName} ${b.lastName}`);}).forEach(u=>{const isAdmin=u.role==='admin';html+=`<tr style="${isAdmin?'background:pink;':'background:lightblue;'}"><td><img src="${u.photoURL||'../styles/images/default_profile.png'}" class="user-photo" alt=""></td><td>${esc(u.firstName)} ${esc(u.lastName)}</td><td>${esc(u.email)}</td><td>${esc(u.role)}</td><td>${esc(u.contactNumber||'N/A')}</td></tr>`;});ul.innerHTML=html+'</table>';}
    function esc(s){return String(s||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');}
    window.togglePassword=id=>{const input=document.getElementById(id),icon=input.nextElementSibling.querySelector('img'),show=input.type==='password';input.type=show?'text':'password';icon.src=show?'../styles/images/open-eye-icon.png':'../styles/images/closed-eye-icon.png';};
    let _cb=null;
    window.showCustomModal=(text,cb)=>{document.getElementById('modalText').textContent=text;document.getElementById('customModal').style.display='block';_cb=cb;};
    document.getElementById('modalConfirm').addEventListener('click',()=>{document.getElementById('customModal').style.display='none';if(_cb)_cb();_cb=null;});
    document.getElementById('modalCancel').addEventListener('click',()=>{document.getElementById('customModal').style.display='none';_cb=null;});
    window.showMessage=msg=>{document.getElementById('messageText').textContent=msg;const el=document.getElementById('messageOverlay');el.style.display='block';setTimeout(()=>{el.style.display='none';},2000);};
</script>
<script>
    function filterPoles(){const q=document.getElementById('searchInput').value.toUpperCase();document.querySelectorAll('.lightpost-btn').forEach(b=>{b.parentNode.style.display=b.textContent.toUpperCase().includes(q)?'':'none';});}
</script>
</body>
</html>
