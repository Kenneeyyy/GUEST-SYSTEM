<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

require 'db_connection.php'; 

function esc($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
$history = [];
$q = $conn->query("SELECT * FROM guest_history ORDER BY checked_out_at DESC");
if ($q && $q->num_rows > 0) {
    while ($r = $q->fetch_assoc()) $history[] = $r;
    $q->free();
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title>Guest History — Lunera Admin</title>
<style>

:root {
  --bg: #fbf1ec; --panel: #fff7f3; --muted: #b19b90; --accent: #d9c7be;
  --text: #2d221f; --card-shadow: 0 8px 18px rgba(45,34,31,0.08);
  --success: #34a853; --danger: #d93025; --primary: #2a6fa6;
  --base-font: 18px; --sidebar-width: 320px; --gutter: 28px; --card-padding: 26px;
  --card-radius: 14px; --btn-font-size: 16px; --table-font-size: 16px; --heading-l: 28px;
}
html { font-size: var(--base-font); } *{box-sizing:border-box} html,body{height:100%}
body{margin:0; font-family:'Times New Roman', serif; background:var(--bg); color:var(--text);}
.app{display:flex;min-height:100vh;}
.sidebar{width:var(--sidebar-width);padding:calc(var(--gutter)*1.1) 22px;
background:linear-gradient(180deg, rgba(255,255,255,0.15), transparent);
border-right:1px solid rgba(45,34,31,0.04);display:flex;flex-direction:column;justify-content:space-between;}
.brand{display:flex;align-items:center;gap:14px;margin-bottom:32px;}
.brand-icon img{width:56px;height:56px;border-radius:12px;object-fit:cover;}
.brand-text{font-weight:800;font-size:22px;letter-spacing:0.2px;}
.menu{display:flex;flex-direction:column;gap:10px;}
.menu-item{display:flex;align-items:center;gap:14px;padding:14px;border-radius:10px;border:none;background:transparent;cursor:pointer;font-size:18px;color:var(--text);text-decoration:none;transition:background .12s, box-shadow .12s;}
.menu-item:hover{background:rgba(0,0,0,0.04);}
.menu-item.active{background:rgba(255,255,255,0.6);box-shadow:var(--card-shadow);}
.menu-icon{font-size:20px;}
.menu-label{flex:1;text-align:left;}
.sidebar-footer{margin-top:20px;color:var(--muted);font-size:16px;text-align:center;}
.sidebar-footer a{display:block;width:100%;padding:10px;border-radius:10px;background:#d93025;color:#fff;font-size:16px;text-align:center;text-decoration:none;}
.sidebar-footer a:hover{background:#b1271b;}
.main{flex:1;padding:40px;}
.header{display:flex;align-items:center;justify-content:space-between;margin-bottom:26px;}
.title{font-size:var(--heading-l);margin:0;}
.table-card{background:var(--panel); padding:22px;border-radius:12px;box-shadow:var(--card-shadow); overflow-x:auto; }
table.res-table { width:100%; border-collapse:collapse; font-size:var(--table-font-size); }
table.res-table thead th { text-align:left; padding:14px 16px; color:var(--muted); font-weight:700; font-size:15px; border-bottom:1px solid rgba(45,34,31,0.06);}
table.res-table thead th.actions-header { text-align:right; }
table.res-table tbody td { padding:14px 16px; vertical-align:middle; border-bottom:1px dashed rgba(45,34,31,0.03); }
table.res-table tbody td.actions-cell { text-align:right; }
@media (max-width:700px){ .app{flex-direction:column} .sidebar{order:2;width:100%;display:none} .sidebar.open{display:block} .mobile-menu-btn{display:block} .main{padding:16px;} table.res-table thead{display:none;} table.res-table tbody td{display:block;padding:8px 0;} table.res-table tbody tr{margin-bottom:12px;background:var(--panel);padding:12px;border-radius:10px;} }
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
      <a href="dashboard.php" class="menu-item"><span class="menu-icon">📊</span><span class="menu-label">Dashboard</span></a>
        <a href="reservations.php" class="menu-item"><span class="menu-icon">📅</span><span class="menu-label">Reservations</span></a>
      <a href="current_guests.php" class="menu-item"><span class="menu-icon">🧑‍🤝‍🧑</span><span class="menu-label">Current Guests</span></a>
      <a href="guest_history.php" class="menu-item active"><span class="menu-icon">📜</span><span class="menu-label">Guest History</span></a>
    </div>
    <div class="sidebar-footer">
      <a href="logout.php">Logout</a>
    </div>
  </aside>

  <main class="main">
    <header class="header">
      <h1 class="title">Guest History</h1>
    </header>

    <div class="table-card">
      <table class="res-table">
        <thead>
          <tr>
            <th>Name</th><th>Email</th><th>Room</th><th>Room No.</th><th>Checked-in</th><th>Checked-out</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($history as $h): ?>
          <tr>
            <td><?php echo esc($h['name']); ?></td>
            <td><?php echo esc($h['email']); ?></td>
            <td><?php echo esc($h['room_type']); ?></td>
            <td><?php echo esc($h['room_no']); ?></td>
            <td><?php echo esc($h['checked_in_at']); ?></td>
            <td><?php echo esc($h['checked_out_at']); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  </main>
</div>

<script>
document.getElementById('mobileMenuBtn')?.addEventListener('click',()=> {
  document.getElementById('sidebar').classList.toggle('open');
});
</script>
</body>
</html>
