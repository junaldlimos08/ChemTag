<?php
include 'config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ChemTag - Word Puzzle Game</title>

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

/* Floating Chemistry Icons */
.floating-icon {
    position:absolute;
    font-size:60px;
    opacity:0.35;
    animation: float linear infinite;
    z-index:1;
}

@keyframes float {
    0% { transform: translateY(100vh) rotate(0deg); }
    100% { transform: translateY(-100vh) rotate(360deg); }
}

/* Logo */
.logo { margin-top:20px; position:relative; z-index:10; }

.flask {
    font-size:75px;
    animation:bounce 2s infinite;
}

@keyframes bounce {
    0%,100% { transform:translateY(0); }
    50% { transform:translateY(-12px); }
}

.logo h1 { margin-top:10px; position:relative; z-index:10; }

.organic {
    font-size:3.2rem;
    color:#ec4899;
    text-shadow:3px 3px 0 #7c2d12;
}

.chemistry {
    font-size:2.8rem;
    color:#22c55e;
    text-shadow:3px 3px 0 #14532d;
}

/* Buttons */
.buttons {
    margin:30px 0;
    display:flex;
    justify-content:center;
    flex-wrap:wrap;
    gap:15px;
    position:relative;
    z-index:10;
}

a {
    padding:16px 30px;
    border-radius:50px;
    font-weight:bold;
    text-decoration:none;
    color:white;
    font-size:1.1rem;
    transition:0.3s;
    min-width:160px;
}

.register { background:#22c55e; }
.login { background:#3b82f6; }

a:hover {
    transform:scale(1.08);
    box-shadow:0 8px 20px rgba(0,0,0,0.2);
}

/* Leaderboard */
.leaderboard {
    max-width:950px;
    margin:40px auto;
    background:white;
    border-radius:20px;
    overflow:hidden;
    box-shadow:0 15px 35px rgba(0,0,0,0.25);
    position:relative;
    z-index:10;
}

.leaderboard h2 {
    background:#22c55e;
    color:white;
    padding:18px;
    font-size:1.6rem;
    margin:0;
}

table {
    width:100%;
    border-collapse:collapse;
}

th, td {
    padding:14px 12px;
}

th {
    background:#f1f5f9;
    color:#166534;
    font-weight:bold;
}

tr:hover {
    background:#fefce8;
}

.gold   { background:linear-gradient(145deg,#fef08c,#fde047) !important; }
.silver { background:linear-gradient(145deg,#e2e8f0,#cbd5e1) !important; }
.bronze { background:linear-gradient(145deg,#fed7aa,#fb923c) !important; }

.rank { font-weight:bold; font-size:1.1rem; }
.score { font-weight:bold; color:#16a34a; font-size:1.2rem; }

/* Mobile */
@media (max-width:600px) {
    thead { display:none; }
    table, tbody, tr, td { display:block; width:100%; }
    tr { margin:12px; border-radius:15px; padding:10px; box-shadow:0 5px 15px rgba(0,0,0,0.15); }
    td { padding:12px 10px; border-bottom:1px solid #eee; }
    td::before {
        content: attr(data-label);
        font-weight:bold;
        display:block;
        color:#166534;
        margin-bottom:6px;
    }
}
</style>
</head>
<body>

<!-- Floating Icons -->
<?php
$icons = ['🧪','⚗️','🔬','🧬','💊','🧫','🧴','🔥'];
for ($i = 0; $i < 45; $i++) {
    $icon = $icons[array_rand($icons)];
    $left = rand(0, 100);
    $duration = rand(12, 30);
    $size = rand(45, 85);
    $delay = rand(0, 15);
    echo "<div class='floating-icon' style='left:{$left}%; font-size:{$size}px; animation-duration:{$duration}s; animation-delay:-{$delay}s;'>{$icon}</div>";
}
?>

<div class="logo">
    <div class="flask">🧪</div>
    <h1>
        <div class="organic">CHEMTAG</div>
        <div class="chemistry">PUZZLE</div>
    </h1>
</div>

<div class="buttons">
    <a href="register.php" class="register">Register</a>
    <a href="login.php" class="login">Login</a>
</div>

<!-- LEADERBOARD -->
<div class="leaderboard">
    <h2>🏆 Global Leaderboard - Most Stars</h2>

    <?php
    // Updated query using firstname + lastname (common in student systems)
    $query = "
        SELECT 
            u.firstname, 
            u.lastname, 
            SUM(up.stars) AS total_stars 
        FROM users u 
        JOIN user_progress up ON u.id = up.user_id 
        WHERE up.completed = 1 
        GROUP BY u.id 
        ORDER BY total_stars DESC 
        LIMIT 10";

    $result = $conn->query($query);
    ?>

    <table>
    <thead>
        <tr>
            <th>Rank</th>
            <th>Player</th>
            <th>Total Stars</th>
        </tr>
    </thead>
    <tbody>
    <?php 
    if ($result && $result->num_rows > 0): 
        $rank = 1;
        while ($row = $result->fetch_assoc()):

            $class = "";
            $medal = "";

            if ($rank == 1) { $class = "gold";   $medal = "🥇"; }
            elseif ($rank == 2) { $class = "silver"; $medal = "🥈"; }
            elseif ($rank == 3) { $class = "bronze"; $medal = "🥉"; }
    ?>
        <tr class="<?= $class ?>">
            <td class="rank" data-label="Rank"><?= $medal ?> #<?= $rank ?></td>
            <td data-label="Player">
                <?= htmlspecialchars($row['firstname'] . ' ' . $row['lastname']) ?>
            </td>
            <td class="score" data-label="Stars"><?= (int)$row['total_stars'] ?> ⭐</td>
        </tr>
    <?php 
        $rank++;
        endwhile;
    else: 
    ?>
        <tr>
            <td colspan="3" style="padding:40px; color:#666;">
                No players yet. Be the first to play! 🎮
            </td>
        </tr>
    <?php endif; ?>
    </tbody>
    </table>
</div>

</body>
</html>