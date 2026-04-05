<?php
include 'config.php';

if(session_status() === PHP_SESSION_NONE){
    session_start();
}

if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin'){
    die("No access");
}

/* DELETE USER */
if(isset($_GET['delete_user'])){
    $id = $_GET['delete_user'];
    $conn->query("DELETE FROM users WHERE id=$id");
    header("Location: admin.php");
    exit();
}

/* DELETE LEVEL */
if(isset($_GET['delete_level'])){
    $id = $_GET['delete_level'];
    $conn->query("DELETE FROM levels WHERE id=$id");
    header("Location: admin.php");
    exit();
}

/* ADD LEVEL */
if(isset($_POST['save'])){

    $answer = $_POST['answer'];
    $time_limit = $_POST['time_limit'];
    $star_min = $_POST['star_min'];
    $star_max = $_POST['star_max'];

    $img = $_FILES['img']['name'];

    if($img != ""){
        move_uploaded_file($_FILES['img']['tmp_name'], "uploads/".$img);
    }

    $conn->query("
        INSERT INTO levels
        (image, answer, time_limit, star_min, star_max)
        VALUES
        ('$img','$answer','$time_limit','$star_min','$star_max')
    ");
}

/* LEADERBOARD */
$leaderboard = $conn->query("
    SELECT u.firstname, u.lastname, SUM(p.stars) AS total_stars
    FROM users u
    JOIN user_progress p ON u.id = p.user_id
    GROUP BY u.id
    ORDER BY total_stars DESC
    LIMIT 10
");
?>

<!DOCTYPE html>
<html>
<head>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard - ChemTag</title>

<style>
*{margin:0;padding:0;box-sizing:border-box;}

body{
    font-family:'Comic Sans MS','Segoe UI',sans-serif;
    background:radial-gradient(circle,#facc15,#f97316);
    min-height:100vh;
    overflow-x:hidden;
}

/* FLOATING ICONS */
.floating-icon{
    position:fixed;
    bottom:-100px;
    font-size:45px;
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
    max-width:1100px;
    margin:auto;
    padding:20px;
    position:relative;
    z-index:10;
}

/* HEADER */
.header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    background:white;
    padding:15px 18px;
    border-radius:12px;
    margin-bottom:20px;
    box-shadow:0 5px 15px rgba(0,0,0,0.1);
}

/* BUTTON */
.btn{
    padding:8px 12px;
    border:none;
    border-radius:8px;
    cursor:pointer;
    text-decoration:none;
    font-weight:bold;
    color:white;
    background:#ef4444;
}

.green{background:#22c55e;}

/* TABS */
.tabs{
    display:flex;
    gap:10px;
    margin-bottom:15px;
}

.tab{
    flex:1;
    padding:10px;
    border:none;
    border-radius:10px;
    background:#ddd;
    font-weight:bold;
    cursor:pointer;
    transition:0.3s;
}

.tab.active{
    background:#22c55e;
    color:white;
}

/* SECTIONS */
.section{display:none;}
.section.active{display:block;}

/* TABLE */
table{
    width:100%;
    border-collapse:collapse;
    background:white;
    border-radius:12px;
    overflow:hidden;
    box-shadow:0 10px 25px rgba(0,0,0,0.1);
    margin-top:10px;
}

th,td{
    padding:10px;
    text-align:center;
    border-bottom:1px solid #eee;
}

th{
    background:#f1f5f9;
    color:#166534;
}

/* CARD */
.card{
    background:white;
    padding:15px;
    border-radius:12px;
    margin-top:15px;
    box-shadow:0 10px 25px rgba(0,0,0,0.1);
}

/* MODAL */
.modal{
    display:none;
    position:fixed;
    top:0;left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.6);
    justify-content:center;
    align-items:center;
    z-index:999;
}

.modal-content{
    background:white;
    padding:25px;
    border-radius:15px;
    width:340px;
}

/* INPUTS */
input{
    width:100%;
    padding:8px;
    margin:5px 0;
    border-radius:8px;
    border:1px solid #ccc;
}
</style>
</head>

<body>

<!-- FLOATING ICONS -->
<?php
$icons=['🧪','⚗️','🔬','🧬','💊','🧫','🧴','🔥'];

for($i=0;$i<45;$i++){
    $icon=$icons[array_rand($icons)];
    $left=rand(0,100);
    $size=rand(25,60);
    $dur=rand(15,35);
    $delay=rand(0,20);

    echo "<div class='floating-icon' style='left:{$left}%;font-size:{$size}px;animation-duration:{$dur}s;animation-delay:-{$delay}s;'>{$icon}</div>";
}
?>

<div class="container">

<div class="header">
    <h2>🧪 Admin Dashboard</h2>
    <a href="logout.php" class="btn">Logout</a>
</div>

<!-- TABS -->
<div class="tabs">
    <button class="tab active" onclick="showTab('levels')">Levels</button>
    <button class="tab" onclick="showTab('users')">Users</button>
    <button class="tab" onclick="showTab('leaderboard')">Leaderboard</button>
</div>

<!-- LEVELS -->
<div id="levels" class="section active">

<button class="green btn" onclick="openModal()">+ Create Level</button>

<table>
<tr>
<th>ID</th>
<th>Image</th>
<th>Answer</th>
<th>Time</th>
<th>Stars</th>
<th>Action</th>
</tr>

<?php
$levels=$conn->query("SELECT * FROM levels ORDER BY id DESC");
while($l=$levels->fetch_assoc()):
?>
<tr>
<td><?=$l['id']?></td>
<td><?php if($l['image']) echo "<img src='uploads/".$l['image']."' width='50'>"; ?></td>
<td><?=$l['answer']?></td>
<td><?=$l['time_limit']?>s</td>
<td><?=$l['star_min']?> - <?=$l['star_max']?></td>
<td><a class="btn" href="?delete_level=<?=$l['id']?>">Delete</a></td>
</tr>
<?php endwhile; ?>
</table>

</div>

<!-- USERS -->
<div id="users" class="section">

<table>
<tr>
<th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Action</th>
</tr>

<?php
$users=$conn->query("SELECT * FROM users ORDER BY id DESC");
while($u=$users->fetch_assoc()):
?>
<tr>
<td><?=$u['id']?></td>
<td><?=$u['firstname']?> <?=$u['lastname']?></td>
<td><?=$u['email']?></td>
<td><?=$u['role']?></td>
<td>
<?php if($u['role']!='admin'): ?>
<a class="btn" href="?delete_user=<?=$u['id']?>">Delete</a>
<?php endif; ?>
</td>
</tr>
<?php endwhile; ?>
</table>

</div>

<!-- LEADERBOARD -->
<div id="leaderboard" class="section">

<div class="card">
<h3>🏆 Top Players</h3>

<table>
<tr>
<th>Rank</th>
<th>Name</th>
<th>Stars</th>
</tr>

<?php $rank=1; while($lb=$leaderboard->fetch_assoc()): ?>
<tr>
<td>#<?=$rank++?></td>
<td><?=$lb['firstname']?> <?=$lb['lastname']?></td>
<td>⭐ <?=$lb['total_stars']?></td>
</tr>
<?php endwhile; ?>

</table>

</div>
</div>

</div>

<!-- MODAL -->
<div class="modal" id="modal">
<div class="modal-content">

<h3>Create Level</h3>

<form method="POST" enctype="multipart/form-data">

<input type="file" name="img">
<input name="answer" placeholder="Answer" required>
<input type="number" name="time_limit" placeholder="Time Limit (seconds)" required>
<input type="number" name="star_min" placeholder="Star Min Score" required>
<input type="number" name="star_max" placeholder="Star Max Score" required>

<button class="green btn" name="save">Save Level</button>

</form>

</div>
</div>

<script>
function showTab(tab){
document.querySelectorAll('.section').forEach(s=>s.classList.remove('active'));
document.getElementById(tab).classList.add('active');

document.querySelectorAll('.tab').forEach(t=>t.classList.remove('active'));
event.target.classList.add('active');
}

function openModal(){
document.getElementById('modal').style.display='flex';
}

window.onclick=function(e){
if(e.target==document.getElementById('modal')){
document.getElementById('modal').style.display='none';
}
}
</script>

</body>
</html>