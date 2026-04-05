<?php
include 'config.php';

/* ✅ SAFE SESSION HANDLING (NO WARNING) */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// If already logged in → redirect
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin.php");
    } else {
        header("Location: user.php");
    }
    exit();
}

$error = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reg'])) {

    $firstname  = trim($_POST['firstname'] ?? '');
    $middlename = trim($_POST['middlename'] ?? '');
    $lastname   = trim($_POST['lastname'] ?? '');
    $section    = trim($_POST['section'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $year       = trim($_POST['year'] ?? '');

    if (empty($firstname) || empty($lastname) || empty($email) || empty($password) || empty($year) || empty($section)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters long.";
    } else {

        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();

        if ($stmt->get_result()->num_rows > 0) {
            $error = "This email is already registered.";
        }
        $stmt->close();

        if (!$error) {

            $hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("
                INSERT INTO users 
                (firstname, middlename, lastname, section, email, password, year_level, role)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'user')
            ");

            $stmt->bind_param("sssssss", $firstname, $middlename, $lastname, $section, $email, $hash, $year);

            if ($stmt->execute()) {
                $message = "Registration successful! Redirecting to login page...";
                header("refresh:2; url=login.php");
            } else {
                $error = "Registration failed. Please try again.";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ChemTag - Register</title>

<style>
* {
    margin:0;
    padding:0;
    box-sizing:border-box;
}

body {
    font-family:'Comic Sans MS','Segoe UI',sans-serif;
    background: radial-gradient(circle,#facc15,#f97316);
    display:flex;
    justify-content:center;
    align-items:center;
    min-height:100vh;
    overflow:hidden;
}

/* Floating icons */
.floating-icon {
    position:absolute;
    font-size:60px;
    opacity:0.4;
    animation: float linear infinite;
    pointer-events:none;
}

@keyframes float {
    0% { transform: translateY(100vh) rotate(0deg); }
    100% { transform: translateY(-100vh) rotate(360deg); }
}

/* Container */
.container {
    position:relative;
    z-index:10;
    background:white;
    padding:30px 25px;
    border-radius:20px;
    width:90%;
    max-width:400px;
    box-shadow:0 10px 30px rgba(0,0,0,0.3);
    text-align:center;
}

/* Flask animation */
.flask {
    font-size:60px;
    margin-bottom:10px;
    animation:bounce 2s infinite;
}

@keyframes bounce {
    0%,100% { transform:translateY(0); }
    50% { transform:translateY(-8px); }
}

h2 {
    color:#22c55e;
    margin-bottom:20px;
    font-size:1.8rem;
}

.success {
    background:#dcfce7;
    color:#166534;
    padding:10px;
    border-radius:8px;
    margin-bottom:15px;
}

.error {
    background:#fee2e2;
    color:#991b1b;
    padding:10px;
    border-radius:8px;
    margin-bottom:15px;
}

input, select {
    width:100%;
    padding:13px;
    margin:10px 0;
    border-radius:10px;
    border:2px solid #e5e7eb;
    font-size:1rem;
}

input:focus, select:focus {
    outline:none;
    border-color:#22c55e;
    box-shadow:0 0 0 3px rgba(34,197,94,0.2);
}

button {
    width:100%;
    padding:13px;
    margin-top:10px;
    background:linear-gradient(145deg,#22c55e,#16a34a);
    color:white;
    border:none;
    border-radius:50px;
    font-size:1.1rem;
    font-weight:bold;
    cursor:pointer;
    transition:0.2s;
}

button:hover {
    transform:scale(1.05);
}

.name-group {
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:10px;
}

.register-link {
    margin-top:15px;
    font-size:0.9rem;
}

.register-link a {
    color:#22c55e;
    font-weight:bold;
    text-decoration:none;
}

.register-link a:hover {
    text-decoration:underline;
}

@media(max-width:400px){
    .container{padding:20px;}
    .name-group{grid-template-columns:1fr;}
    h2{font-size:1.5rem;}
    .flask{font-size:50px;}
}
</style>
</head>

<body>

<?php
$icons = ['🧪','⚗️','🔬','🧬','💊','🧫','🧴','🧹','🧼','🧯'];
for($i=0;$i<30;$i++):
    $icon = $icons[array_rand($icons)];
    $left = rand(0,95);
    $duration = rand(8,20);
    $size = rand(50,80);
    $opacity = rand(3,7)/10;
    echo "<div class='floating-icon' style='left:{$left}%; font-size:{$size}px; animation-duration:{$duration}s; opacity:{$opacity};'>{$icon}</div>";
endfor;
?>

<div class="container">

    <div class="flask">🧪</div>
    <h2>Register to ChemTag 🔬</h2>

    <?php if($message): ?>
        <div class="success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>

    <?php if($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">

        <div class="name-group">
            <input type="text" name="firstname" placeholder="First Name" required>
            <input type="text" name="lastname" placeholder="Last Name" required>
        </div>

        <input type="text" name="middlename" placeholder="Middle Name (Optional)">
        <input type="email" name="email" placeholder="Email" required>
        <input type="password" name="password" placeholder="Password (min 6 chars)" required minlength="6">

        <select name="year" required>
            <option value="" disabled selected>Select Year Level</option>
            <option>1st Year</option>
            <option>2nd Year</option>
            <option>3rd Year</option>
            <option>4th Year</option>
        </select>

        <input type="text" name="section" placeholder="Section (e.g. BSCHEM-1A)" required>

        <button type="submit" name="reg">Register</button>
    </form>

    <div class="register-link">
        Already have an account? <a href="login.php">Login</a>
    </div>

</div>

</body>
</html>