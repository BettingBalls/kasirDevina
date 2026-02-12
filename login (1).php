<?php
session_start();
include 'koneksi.php';

$error = "";

if (isset($_POST['login'])) { 
$username = ($_POST['username']); 
$password = $_POST['password']; 

// cek username
 $cek = mysqli_query($koneksi, "SELECT * FROM admin WHERE username='$username'"); 
 $data = mysqli_fetch_assoc($cek);

 if ($data) { 
 // username ada → cek password
 if (password_verify($password, $data['password']))
     { $_SESSION['login'] = true; 
       $_SESSION['username'] = $data['username'];
       $_SESSION['nm_admin'] = $data['nm_admin']; 
       
       header("Location: dashboard.php"); 
       exit; 

    } else { 
       $error = "Username atau password salah!"; 
 } 
    } else { 
       $error = "Username atau password salah!"; 
 }
     }
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login</title>
    <style>
        * { margin:0; padding:0; box-sizing:border-box; }
        body {
            font-family: Arial, sans-serif;
            background: #bbb4b4;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
        }
        .login-box {
            background: #323030;
            padding: 40px;
            border-radius: 5px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            width: 300px;
        }
        .login-box h3 {
            text-align: center;
            color: #faf6f6;
            margin-bottom: 30px;
        }
        input {
            width: 100%;
            padding: 12px;
            margin: 10px 0;
            border: 1px solid #7a7474;
            border-radius: 3px;
            font-size: 14px;
        }
        input:focus { outline: none; border-color: #878d87; }
        button {
            width: 100%;
            padding: 12px;
            margin-top: 20px;
            background: #575b57;
            color: white;
            border: none;
            border-radius: 3px;
            font-size: 16px;
            cursor: pointer;
        }
        button:hover { background: #959695; }
        .error {
            color: #f44336;
            margin-top: 15px;
            text-align: center;
            font-size: 14px;
        }
    </style>
</head>
<body>

<div class="login-box">
    <h3>Login Penjualan</h3>

    <?php if ($error): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>

    <form method="post">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login">Login</button>
    </form>
</div>

</body>
</html>
