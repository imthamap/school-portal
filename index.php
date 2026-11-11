<!DOCTYPE html>
<html>
<head>

<title>School Portal Login</title>

<link rel="stylesheet" href="css/style.css">

</head>

<body>

<div class="login-box">

<h1>School Portal</h1>

<form action="login.php" method="POST">

<input
type="text"
name="username"
placeholder="Username"
required>

<div class="password-container">

<input
type="password"
id="password"
name="password"
placeholder="Password"
required>

<span class="toggle-password" onclick="togglePassword()">
👁
</span>

</div>

<button type="submit">
Login
</button>

</form>

</div>

<script>

function togglePassword(){

var pass=document.getElementById("password");

if(pass.type==="password"){

pass.type="text";

}else{

pass.type="password";

}

}

</script>

</body>
</html>