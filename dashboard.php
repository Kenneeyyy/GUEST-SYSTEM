<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

require 'db_connection.php'; 

function esc($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$totalGuests = 0;
$upcomingCheckins = 0;
$recentCheckouts = 0;
$occupancyRate = '0%';
$upcomingReservations = [];

if (isset($conn) && $conn instanceof mysqli) {
    $q = $conn->prepare("SELECT COUNT(*) as cnt FROM guests WHERE status = 'Checked-in'");
    $q->execute();
    $res = $q->get_result()->fetch_assoc();
    $totalGuests = (int) ($res['cnt'] ?? 0);
    $q->close();
    $q = $conn->prepare("SELECT COUNT(*) as cnt FROM reservations WHERE status IN ('Reserved','Confirmed')");
    $q->execute();
    $res = $q->get_result()->fetch_assoc();
    $upcomingCheckins = (int) ($res['cnt'] ?? 0);
    $q->close();

    $q = $conn->prepare(query: "
        SELECT COUNT(*) as cnt
        FROM guest_history
        WHERE 'checked_out_at' >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    if ($q) {
        $q->execute();
        $res = $q->get_result()->fetch_assoc();
        $recentCheckouts = (int) ($res['cnt'] ?? 0);
        $q->close();
    } else {
        $q2 = $conn->prepare("SELECT COUNT(*) as cnt FROM guest_history");
        if ($q2) {
            $q2->execute();
            $res2 = $q2->get_result()->fetch_assoc();
            $recentCheckouts = (int) ($res2['cnt'] ?? 0);
            $q2->close();
        }
    }

    $capacity = 10;
    $occupancyRate = $totalGuests === 0 ? '0%' : round(($totalGuests / $capacity) * 100) . '%';
    $q = $conn->prepare("SELECT id,name,email,room_type,room_no,status FROM reservations WHERE status IN ('Reserved','Confirmed') ORDER BY id DESC LIMIT 6");
    if ($q) {
        $q->execute();
        $res = $q->get_result();
        while ($r = $res->fetch_assoc()) $upcomingReservations[] = $r;
        $q->close();
    }
} else {
    $totalGuests = 1;
    $upcomingCheckins = 1;
    $recentCheckouts = 0;
    $occupancyRate = '10%';
    $upcomingReservations = [
        ['id'=>1,'name'=>'Kenneth De Vera','email'=>'ken@gmail.com','room_type'=>'Deluxe','room_no'=>'201','status'=>'Reserved']
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Lunera — Dashboard</title>
<style>
:root {
  --bg: #fbf1ec;
  --panel: #f7f4f3ff;
  --muted: #b19b90;
  --accent: #d9c7be;
  --text: #2d221f;
  --card-shadow: 0 8px 18px rgba(45,34,31,0.08);
  --success: #34a853;
  --danger: #d93025;
  --primary: #2a6fa6;

  --base-font: 18px;
  --sidebar-width: 320px;
  --gutter: 28px;
  --card-padding: 26px;
  --card-radius: 14px;
  --btn-font-size: 16px;
  --table-font-size: 16px;
  --heading-xxl: 48px;
  --heading-l: 28px;
  --muted-size: 15px;
}
html { font-size: var(--base-font); }
*{box-sizing:border-box}
html,body{height:100%}
body{
  margin:0;
  font-family: 'Times New Roman', serif;
  background:var(--bg);
  color:var(--text);
  -webkit-font-smoothing:antialiased;
  line-height:1.4;
}
.app{display:flex;min-height:100vh;}
.sidebar{
  width:var(--sidebar-width);
  padding:calc(var(--gutter) * 1.1) 22px;
  background:linear-gradient(180deg, rgba(255,255,255,0.15), transparent);
  border-right:1px solid rgba(45,34,31,0.04);
  display:flex;
  flex-direction:column;
  justify-content:space-between;
}
.brand{
  display:flex;
  align-items:center;
  gap:14px;
  margin-bottom:32px;
}
.brand-icon img{
  width:56px;
  height:56px;
  border-radius:12px;
  object-fit:cover;
}
.brand-text{font-weight:800;font-size:22px;letter-spacing:0.2px}
.menu{display:flex;flex-direction:column;gap:10px}
.menu-item{
  display:flex;align-items:center;gap:14px;padding:14px;border-radius:10px;border:none;background:transparent;
  cursor:pointer;font-size:18px;color:var(--text);
  transition:background .12s, box-shadow .12s;
  text-decoration:none;
}
.menu-item:hover{background:rgba(0,0,0,0.04)}
.menu-item.active{background:rgba(255,255,255,0.6);box-shadow:var(--card-shadow)}
.menu-icon{font-size:20px}
.menu-label{flex:1;text-align:left}
.sidebar-footer{margin-top:20px;color:var(--muted);font-size:16px;text-align:center;}
.sidebar-footer a{display:block;width:100%;padding:10px;border-radius:10px;background:#d93025;color:#fff;font-size:16px;text-align:center;text-decoration:none;}
.sidebar-footer a:hover{background:#b1271b;}
.content{flex:1;padding:40px}
.content-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:26px}
.content-header h1{font-size:var(--heading-xxl);margin:0}
.mobile-menu-btn{display:none;border:none;background:none;font-size:24px;cursor:pointer;padding:6px}
.card {
  background:var(--panel);
  padding:var(--card-padding);
  border-radius:var(--card-radius);
  box-shadow:var(--card-shadow);
  position:relative;
  min-height:130px;
  display:flex;
  flex-direction:column;
  justify-content:center;
}
.card .card-title { color:var(--muted); font-size:var(--muted-size); margin:0; font-weight:600; }
.card .card-value { font-size:36px; font-weight:800; margin-top:10px; }
.card .card-icon { position:absolute; right:18px; top:18px; font-size:26px; color:var(--muted); opacity:0.95; }
.cards-grid {
  display:grid;
  grid-template-columns: repeat(2, minmax(0,1fr));
  gap:22px;
  margin-bottom:18px;
}
.table-card { background:var(--panel); padding:22px;border-radius:12px;box-shadow:var(--card-shadow); overflow-x:auto; }
table.res-table { width:100%; border-collapse:collapse; font-size:var(--table-font-size); }
table.res-table thead th {
  text-align:left; padding:14px 16px; color:var(--muted); font-weight:700; font-size:15px;
  border-bottom:1px solid rgba(45,34,31,0.06);
}
table.res-table tbody td { padding:12px 14px; vertical-align:middle; border-bottom:1px dashed rgba(45,34,31,0.03); }
@media (max-width:700px){
  .app{flex-direction:column}
  .sidebar{order:2;width:100%;display:none}
  .sidebar.open{display:block}
  .mobile-menu-btn{display:block}
  .cards-grid{grid-template-columns:1fr;}
  .content{padding:16px}
}
</style>
</head>
<body>
<div class="app">
  <aside class="sidebar" id="sidebar">
    <div>
      <div class="brand">
        <div class="brand-icon"><img src="lg1.jpg" alt="Logo"></div>
        <div class="brand-text">Admin</div>
      </div>    
      <a href="dashboard.php" class="menu-item active"><span class="menu-icon">📊</span><span class="menu-label">Dashboard</span></a>
      <a href="reservations.php" class="menu-item"><span class="menu-icon">📅</span><span class="menu-label">Reservations</span></a>
      <a href="current_guests.php" class="menu-item"><span class="menu-icon">🧑‍🤝‍🧑</span><span class="menu-label">Current Guests</span></a>
      <a href="guest_history.php" class="menu-item"><span class="menu-icon">📜</span><span class="menu-label">Guest History</span></a>
    </div>

    <div class="sidebar-footer">
      <a href="logout.php">Logout</a>
    </div>
  </aside>

  <main class="content">
    <header class="content-header">
      <button id="mobileMenuBtn" class="mobile-menu-btn">☰</button>
      <h1 id="pageTitle">Dashboard</h1>
    </header>

    <section class="cards-grid" aria-hidden="false">
      <div class="card">
        <div class="card-title">Total Guests</div>
        <div class="card-value"><?php echo esc($totalGuests); ?></div>
        <div class="card-icon">👥</div>
      </div>

      <div class="card">
        <div class="card-title">Upcoming Check-ins</div>
        <div class="card-value"><?php echo esc($upcomingCheckins); ?></div>
        <div class="card-icon">🕘</div>
      </div>

      <div class="card">
        <div class="card-title">Recent Check-outs (7d)</div>
        <div class="card-value"><?php echo esc($recentCheckouts); ?></div>
        <div class="card-icon">🚪</div>
      </div>

      <div class="card">
        <div class="card-title">Occupancy Rate</div>
        <div class="card-value"><?php echo esc($occupancyRate); ?></div>
        <div class="card-icon">🛏️</div>
      </div>
    </section>

  </main>
</div>

<script>
document.getElementById('mobileMenuBtn').addEventListener('click', ()=> {
  document.getElementById('sidebar').classList.toggle('open');
});
</script>
</body>
</html>
