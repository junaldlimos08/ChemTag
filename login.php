<?php
include 'config.php';

$error = '';

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $pass = $_POST['password'];

    $res = $conn->query("SELECT * FROM users WHERE email = '$email'");
    
    if ($res->num_rows > 0) {
        $u = $res->fetch_assoc();

        if (password_verify($pass, $u['password'])) {
            $_SESSION['user_id'] = $u['id'];
            $_SESSION['role'] = $u['role'];

            if ($u['role'] == 'admin') {
                header("Location: admin.php");
            } else {
                header("Location: user.php");
            }
            exit();
        } else {
            $error = "Incorrect password!";
        }
    } else {
        $error = "No account found with this email!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ChemTag - Login</title>

<style>
* { margin:0; padding:0; box-sizing:border-box; }

body {
    font-family: 'Comic Sans MS', 'Segoe UI', sans-serif;
    text-align:center;
    min-height:100vh;
    padding:15px;
    background: radial-gradient(circle, #facc15, #f97316);
    overflow:hidden;
    position:relative;
}

/* Floating Icons */
.floating-icon {
    position:absolute;
    font-size:55px;
    opacity:0.35;
    animation: float linear infinite;
    z-index:1;
}

@keyframes float {
    0% { transform: translateY(100vh) rotate(0deg); }
    100% { transform: translateY(-100vh) rotate(360deg); }
}

/* Main Card */
.container {
    background: white;
    padding: 40px 30px;
    border-radius: 25px;
    width: 90%;
    max-width: 420px;
    margin: 40px auto;
    box-shadow: 0 15px 40px rgba(0,0,0,0.25);
    position: relative;
    z-index: 10;
}

.flask {
    font-size: 70px;
    margin-bottom: 15px;
    animation: bounce 2s infinite;
}

@keyframes bounce {
    0%,100% { transform: translateY(0); }
    50% { transform: translateY(-10px); }
}

h2 {
    color: #22c55e;
    margin-bottom: 25px;
    font-size: 2rem;
}

/* Form Styling */
form input {
    width: 100%;
    padding: 14px;
    margin: 10px 0;
    border: 2px solid #ddd;
    border-radius: 12px;
    font-size: 1.1rem;
    font-family: 'Comic Sans MS';
}

form input:focus {
    border-color: #22c55e;
    outline: none;
}

button {
    width: 100%;
    padding: 16px;
    margin: 20px 0 15px 0;
    background: #22c55e;
    color: white;
    border: none;
    border-radius: 50px;
    font-size: 1.2rem;
    font-weight: bold;
    cursor: pointer;
    transition: 0.3s;
}

button:hover {
    background: #16a34a;
    transform: scale(1.05);
}

.error {
    color: #ef4444;
    background: #fee2e2;
    padding: 12px;
    border-radius: 10px;
    margin: 15px 0;
    font-weight: bold;
}

a {
    color: #3b82f6;
    text-decoration: none;
    font-weight: bold;
}

a:hover { text-decoration: underline; }
</style>
</head>
<body>

<!-- Floating Chemistry Icons -->
<?php
$icons = ['🧪','⚗️','🔬','🧬','💊','🧫','🧴','🔥'];
for ($i = 0; $i < 40; $i++) {
    $icon = $icons[array_rand($icons)];
    $left = rand(0, 100);
    $duration = rand(15, 35);
    $size = rand(40, 80);
    $delay = rand(0, 20);
    echo "<div class='floating-icon' style='left:{$left}%; font-size:{$size}px; animation-duration:{$duration}s; animation-delay:-{$delay}s;'>{$icon}</div>";
}
?>

<div class="container">
    <div class="flask">🧪</div>
    <h2>Login to ChemTag 🔬</h2>

    <?php if($error): ?>
        <div class="error"><?= $error ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="email" name="email" placeholder="Email Address" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit" name="login">Login Now</button>
    </form>

    <p>Don't have an account? <a href="register.php">Register Here</a></p>
</div>

</body>
</html>