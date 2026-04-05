<?php
require_once 'config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* ================= LEVELS ================= */
$result = $conn->query("SELECT * FROM levels ORDER BY id ASC");
$levels = [];
while ($row = $result->fetch_assoc()) {
    $levels[] = $row;
}

/* ================= PROGRESS ================= */
$progress = [];
$res = $conn->query("SELECT * FROM user_progress WHERE user_id = $user_id");
while ($p = $res->fetch_assoc()) {
    $progress[$p['level_id']] = $p;
}

/* ================= CHECK IF ALL LEVELS ARE COMPLETED ================= */
$all_levels_completed = true;
$total_stars = 0;

if (count($levels) > 0) {
    foreach ($levels as $l) {
        if (isset($progress[$l['id']]) && $progress[$l['id']]['completed'] == 1) {
            $total_stars += (int)$progress[$l['id']]['stars'];
        } else {
            $all_levels_completed = false;
        }
    }
} else {
    $all_levels_completed = false;
}

/* ================= UNLOCK NEXT LEVEL ================= */
$unlock = 1;
foreach ($levels as $l) {
    if (isset($progress[$l['id']]) && $progress[$l['id']]['completed'] == 1) {
        $unlock = $l['id'] + 1;
    } else break;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ChemTag - Dashboard</title>

<style>
* {
    margin:0;
    padding:0;
    box-sizing:border-box;
}

/* ================= BODY ================= */
body {
    font-family: 'Comic Sans MS', 'Segoe UI', sans-serif;
    min-height:100vh;
    background: radial-gradient(circle, #facc15, #f97316);
    overflow-x:hidden;
    position:relative;
}

/* ================= FLOATING ICONS ================= */
.floating-icon {
    position:fixed;
    bottom:-100px;
    font-size:50px;
    opacity:0.18;
    animation: floatUp linear infinite;
    pointer-events:none;
    user-select:none;
    z-index:0;
}

@keyframes floatUp {
    0% { transform: translateY(0) rotate(0deg); }
    100% { transform: translateY(-120vh) rotate(360deg); }
}

/* ================= MAIN CONTAINER ================= */
.container {
    max-width:1100px;
    margin:auto;
    padding:20px;
    position:relative;
    z-index:10;
}

/* ================= TOP BAR ================= */
.topbar {
    display:flex;
    justify-content:space-between;
    align-items:center;
    background:white;
    padding:15px 20px;
    border-radius:12px;
    margin-bottom:25px;
    box-shadow:0 4px 15px rgba(0,0,0,0.1);
}

/* ================= TITLE ================= */
h2 {
    text-align:center;
    color:white;
    margin-bottom:25px;
}

/* ================= GRID ================= */
.grid {
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(150px, 1fr));
    gap:20px;
    justify-items:center;
}

/* ================= LEVEL CARD ================= */
.level {
    width:100%;
    max-width:160px;
    background:white;
    padding:25px 15px;
    text-align:center;
    border-radius:14px;
    font-weight:bold;
    cursor:pointer;
    transition:0.3s;
    box-shadow:0 5px 15px rgba(0,0,0,0.08);
}

.level:hover {
    transform:translateY(-6px);
    box-shadow:0 10px 25px rgba(0,0,0,0.15);
}

/* STATUS */
.done { border:4px solid #22c55e; }
.open { border:4px solid #3b82f6; }
.lock { opacity:0.6; cursor:not-allowed; }

/* STARS */
.stars {
    font-size:26px;
    margin:10px 0;
    color:#facc15;
}

/* COMPLETION BOX */
.completion-box {
    background:white;
    padding:40px 25px;
    border-radius:16px;
    text-align:center;
    margin:40px auto;
    max-width:650px;
    box-shadow:0 10px 30px rgba(0,0,0,0.1);
}

.total-stars {
    font-size:28px;
    color:#facc15;
    margin-top:15px;
}

/* ================= RESPONSIVE ================= */
@media (max-width:600px){
    .level {
        max-width:100%;
    }
}
</style>
</head>

<body>

<!-- ================= FLOATING ICONS ================= -->
<?php
$icons = ['🧪','⚗️','🔬','🧬','💊','🧫','🧴','🔥'];

for ($i = 0; $i < 45; $i++) {
    $icon = $icons[array_rand($icons)];
    $left = rand(0, 100);
    $duration = rand(15, 35);
    $size = rand(30, 65);
    $delay = rand(0, 20);

    echo "<div class='floating-icon' style='left:{$left}%; font-size:{$size}px; animation-duration:{$duration}s; animation-delay:-{$delay}s;'>{$icon}</div>";
}
?>

<div class="container">

<div class="topbar">
    <h3>🎮 ChemTag Dashboard</h3>
    <a href="logout.php" style="color:#e11d48;text-decoration:none;font-weight:bold;">Logout</a>
</div>

<?php if ($all_levels_completed && count($levels) > 0): ?>

    <div class="completion-box">
        <h2 style="color:#22c55e;">🎉 All Levels Completed!</h2>
        <p>Please wait for new updates.</p>
        <div class="total-stars">
            Total Stars Earned: <?= $total_stars ?> ⭐
        </div>
    </div>

<?php else: ?>

    <h2>Select a Level to Play</h2>

    <div class="grid">

    <?php foreach ($levels as $l):

        $status = "lock";
        $stars = 0;
        $star_display = "";

        if (isset($progress[$l['id']]) && $progress[$l['id']]['completed'] == 1) {
            $status = "done";
            $star_display = str_repeat("⭐", (int)$progress[$l['id']]['stars']);
        } elseif ($l['id'] == $unlock) {
            $status = "open";
        }
    ?>

    <div class="level <?= $status ?>"
        <?php if ($status != "lock"): ?>
            onclick="window.location='game.php?level=<?= $l['id'] ?>'"
        <?php endif; ?>>

        <div>Level <?= $l['id'] ?></div>

        <?php if ($status == "done"): ?>
            <div class="stars"><?= $star_display ?></div>
            <div style="color:#22c55e;">✔ Completed</div>

        <?php elseif ($status == "open"): ?>
            <div style="font-size:28px;">▶</div>
            <div style="color:#3b82f6;">Play Now</div>

        <?php else: ?>
            <div style="font-size:32px;">🔒</div>
            <div style="color:#666;">Locked</div>
        <?php endif; ?>

    </div>

    <?php endforeach; ?>

    </div>

<?php endif; ?>

</div>

</body>
</html>