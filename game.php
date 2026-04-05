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

/* ================= LEVELS & PROGRESS ================= */
$result = $conn->query("SELECT * FROM levels ORDER BY id ASC");
$levels = [];
while ($row = $result->fetch_assoc()) {
    $levels[] = $row;
}

$progress = [];
$res = $conn->query("SELECT * FROM user_progress WHERE user_id = $user_id");
while ($p = $res->fetch_assoc()) {
    $progress[$p['level_id']] = $p;
}

/* Check if all levels completed */
$all_levels_completed = true;
if (count($levels) > 0) {
    foreach ($levels as $l) {
        if (!isset($progress[$l['id']]) || $progress[$l['id']]['completed'] != 1) {
            $all_levels_completed = false;
            break;
        }
    }
} else {
    $all_levels_completed = false;
}

if ($all_levels_completed) {
    header("Location: user.php");
    exit();
}

/* ================= LOAD CURRENT LEVEL ================= */
$lvl = null;
$letters = [];
$remaining_time = 0;
$time_up = false;

if (isset($_GET['level'])) {

    $level_id = (int)$_GET['level'];

    $res = $conn->query("SELECT * FROM levels WHERE id = $level_id");
    $lvl = $res->fetch_assoc();

    if (!$lvl) {
        header("Location: user.php");
        exit();
    }

    if (!isset($_SESSION['level_id']) || $_SESSION['level_id'] != $level_id) {
        $_SESSION['level_id'] = $level_id;
        $_SESSION['start_time'] = time();
    }

    $elapsed = time() - $_SESSION['start_time'];
    $remaining_time = $lvl['time_limit'] - $elapsed;

    if ($remaining_time <= 0) {
        $remaining_time = 0;
        $time_up = true;
    }

    $answer = strtoupper($lvl['answer']);
    $letters = str_split($answer);

    while (count($letters) < 12) {
        $letters[] = chr(rand(65, 90));
    }
    shuffle($letters);

    if (isset($_POST['final_answer'])) {

        $userAns = strtoupper(trim($_POST['final_answer']));

        if ($userAns === $answer) {

            $stars = 0;

            if (!$time_up && $remaining_time > 0) {
                $time_taken = time() - $_SESSION['start_time'];
                $limit = $lvl['time_limit'];
                $minStars = $lvl['star_min'];
                $maxStars = $lvl['star_max'];

                $percentage = $time_taken / $limit;
                $score = 1 - $percentage;
                $stars = round($minStars + ($score * ($maxStars - $minStars)));

                if ($stars < $minStars) $stars = $minStars;
                if ($stars > $maxStars) $stars = $maxStars;
            }

            $conn->query("
                INSERT INTO user_progress(user_id, level_id, completed, stars)
                VALUES ($user_id, $level_id, 1, $stars)
                ON DUPLICATE KEY UPDATE completed=1, stars=$stars
            ");

            unset($_SESSION['start_time']);
            unset($_SESSION['level_id']);

            echo "<script>
            window.starsEarned = $stars;
            window.addEventListener('DOMContentLoaded', function(){
                document.getElementById('successModal').style.display='flex';
            });
            </script>";

        } else {
            echo "<script>
            window.addEventListener('DOMContentLoaded', function(){
                document.getElementById('wrongModal').style.display='flex';
            });
            </script>";
        }
    }
} else {
    header("Location: user.php");
    exit();
}
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ChemTag - Level</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}

body{
    font-family:'Comic Sans MS','Segoe UI',sans-serif;
    background:radial-gradient(circle,#facc15,#f97316);
    min-height:100vh;
    overflow-x:hidden;
    position:relative;
}

/* FLOATING ICONS */
.floating-icon{
    position:fixed;
    bottom:-100px;
    font-size:50px;
    opacity:0.15;
    animation:floatUp linear infinite;
    pointer-events:none;
    z-index:0;
}

@keyframes floatUp{
    0%{transform:translateY(0) rotate(0deg);}
    100%{transform:translateY(-120vh) rotate(360deg);}
}

/* CONTAINER */
.container{
    max-width:520px;
    margin:auto;
    padding:20px;
    position:relative;
    z-index:10;
}

/* TOPBAR */
.topbar{
    display:flex;
    justify-content:space-between;
    align-items:center;
    background:white;
    padding:14px 18px;
    border-radius:12px;
    margin-bottom:20px;
    box-shadow:0 4px 15px rgba(0,0,0,0.1);
}

/* GAME CARD */
.game{
    background:white;
    padding:20px;
    border-radius:16px;
    text-align:center;
    box-shadow:0 10px 25px rgba(0,0,0,0.12);
}

/* TIMER */
#timer{
    font-weight:bold;
    font-size:18px;
}

/* ANSWER BOX */
.answer-box{
    display:flex;
    justify-content:center;
    flex-wrap:wrap;
    gap:6px;
    margin:15px 0;
}

.answer-box span{
    width:38px;
    height:42px;
    background:#f1f5f9;
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius:10px;
    cursor:pointer;
    font-size:20px;
    transition:0.2s;
}

.answer-box span:hover{
    background:#e2e8f0;
}

/* LETTERS */
.letters{
    display:grid;
    grid-template-columns:repeat(6,1fr);
    gap:8px;
    margin-top:10px;
}

.letter-btn{
    padding:12px;
    border:none;
    border-radius:10px;
    background:#e5e7eb;
    font-size:18px;
    cursor:pointer;
    transition:0.2s;
}

.letter-btn:hover{
    background:#d1d5db;
}

/* BUTTONS */
button{
    width:100%;
    padding:14px;
    margin-top:10px;
    border:none;
    border-radius:10px;
    font-size:16px;
    cursor:pointer;
    transition:0.3s;
}

button:hover{
    transform:scale(1.02);
}

.submit{
    background:#22c55e;
    color:white;
}

.clear{
    background:#3b82f6;
    color:white;
}

/* MODAL */
.modal{
    display:none;
    position:fixed;
    top:0;left:0;
    width:100%;height:100%;
    background:rgba(0,0,0,0.7);
    justify-content:center;
    align-items:center;
    z-index:999;
}

.modal-content{
    background:white;
    padding:30px;
    border-radius:15px;
    text-align:center;
    width:320px;
}

</style>
</head>

<body>

<!-- FLOATING ICONS -->
<?php
$icons = ['🧪','⚗️','🔬','🧬','💊','🧫','🧴','🔥'];

for ($i = 0; $i < 45; $i++) {
    $icon = $icons[array_rand($icons)];
    $left = rand(0,100);
    $duration = rand(15,35);
    $size = rand(30,65);
    $delay = rand(0,20);

    echo "<div class='floating-icon' style='left:{$left}%;font-size:{$size}px;animation-duration:{$duration}s;animation-delay:-{$delay}s;'>{$icon}</div>";
}
?>

<div class="container">

<div class="topbar">
    <h3>Level <?= $lvl['id'] ?></h3>
    <a href="user.php" style="color:#e11d48;font-weight:bold;text-decoration:none;">Dashboard</a>
</div>

<div class="game">

    <p>⏱ Time Left: <span id="timer"><?= $remaining_time ?></span>s</p>

    <?php if (!empty($lvl['image'])): ?>
        <img src="uploads/<?= $lvl['image'] ?>" style="width:100%;border-radius:12px;margin:10px 0;">
    <?php endif; ?>

    <div class="answer-box">
        <?php for ($i=0;$i<strlen($lvl['answer']);$i++): ?>
            <span onclick="removeLetter(this)"></span>
        <?php endfor; ?>
    </div>

    <div class="letters">
        <?php foreach ($letters as $l): ?>
            <button type="button" class="letter-btn" data-letter="<?= $l ?>" onclick="pick(this)"><?= $l ?></button>
        <?php endforeach; ?>
    </div>

    <form method="POST" id="form">
        <input type="hidden" name="final_answer" id="final_answer">
    </form>

    <button class="submit" onclick="submitAnswer()">Submit Answer</button>
    <button class="clear" onclick="clearAll()">Clear</button>

</div>

</div>

<!-- SUCCESS -->
<div class="modal" id="successModal">
    <div class="modal-content">
        <h2>🎉 Correct!</h2>
        <p id="starText"></p>
        <button onclick="nextLevel()">Next Level</button>
        <button onclick="goDashboard()">Dashboard</button>
    </div>
</div>

<!-- WRONG -->
<div class="modal" id="wrongModal">
    <div class="modal-content">
        <h2>❌ Wrong Answer</h2>
        <button onclick="this.parentElement.parentElement.style.display='none'">Try Again</button>
    </div>
</div>

<script>
function pick(btn){
    let boxes=document.querySelectorAll(".answer-box span");
    for(let b of boxes){
        if(b.innerText===""){
            b.innerText=btn.dataset.letter;
            btn.disabled=true;
            break;
        }
    }
}

function removeLetter(box){
    let letter=box.innerText;
    if(!letter) return;
    box.innerText="";
    document.querySelectorAll(".letter-btn").forEach(b=>{
        if(b.dataset.letter===letter) b.disabled=false;
    });
}

function clearAll(){
    document.querySelectorAll(".answer-box span").forEach(b=>b.innerText="");
    document.querySelectorAll(".letter-btn").forEach(b=>b.disabled=false);
}

function submitAnswer(){
    let res="";
    document.querySelectorAll(".answer-box span").forEach(b=>res+=b.innerText);
    document.getElementById("final_answer").value=res;
    document.getElementById("form").submit();
}

function goDashboard(){ window.location="user.php"; }

function nextLevel(){
    let current=<?= (int)($_GET['level'] ?? 0) ?>;
    window.location="game.php?level="+(current+1);
}

/* TIMER */
let remaining=<?= $remaining_time ?>;
setInterval(()=>{
    if(remaining>0){
        remaining--;
        document.getElementById("timer").innerText=remaining;
    }else{
        document.getElementById("timer").style.color="red";
    }
},1000);

/* STARS */
window.addEventListener("DOMContentLoaded",()=>{
    if(window.starsEarned!==undefined){
        let t=document.getElementById("starText");
        t.innerHTML="⭐".repeat(window.starsEarned)+"<br>You earned "+window.starsEarned+" star(s)";
    }
});
</script>

</body>
</html>