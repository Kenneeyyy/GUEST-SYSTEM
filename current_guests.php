<?php
session_start();
require 'db_connection.php'; 

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

function esc($s){
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

$messages = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'checkout' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $conn->begin_transaction();

        try {
            $stmt = $conn->prepare("
                SELECT id, name, email, room_type, room_no, street, barangay, city, province, postal_code, checked_in_at, status
                FROM guests WHERE id = ? FOR UPDATE
            ");
            if (!$stmt) throw new Exception("Prepare failed (select guest): " . $conn->error);
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $res = $stmt->get_result();
            $guestRow = $res ? $res->fetch_assoc() : null;
            $stmt->close();

            if (!$guestRow) {
                throw new Exception("Guest not found (maybe already checked-out).");
            }

            $h_name = $guestRow['name'] ?? '';
            $h_email = $guestRow['email'] ?? '';
            $h_room_type = $guestRow['room_type'] ?? '';
            $h_room_no = $guestRow['room_no'] ?? '';
            $h_street = $guestRow['street'] ?? '';
            $h_barangay = $guestRow['barangay'] ?? '';
            $h_city = $guestRow['city'] ?? '';
            $h_province = $guestRow['province'] ?? '';
            $h_postal_code = $guestRow['postal_code'] ?? '';
            $h_checked_in_at = $guestRow['checked_in_at'] ?? null;

            $ins = $conn->prepare("
                INSERT INTO guest_history
                (name, email, room_type, room_no, street, barangay, city, province, postal_code, checked_in_at, checked_out_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            if (!$ins) throw new Exception("Prepare failed (insert history): " . $conn->error);
            $ins->bind_param(
                'ssssssssss',
                $h_name,
                $h_email,
                $h_room_type,
                $h_room_no,
                $h_street,
                $h_barangay,
                $h_city,
                $h_province,
                $h_postal_code,
                $h_checked_in_at
            );

            if (!$ins->execute()) {
                $ins->close();
                throw new Exception("Failed to insert into guest_history: " . $ins->error);
            }
            $ins->close();
            $del = $conn->prepare("DELETE FROM guests WHERE id = ?");
            if (!$del) throw new Exception("Prepare failed (delete guest): " . $conn->error);
            $del->bind_param('i', $id);
            if (!$del->execute()) {
                $del->close();
                throw new Exception("Failed to delete guest: " . $del->error);
            }
            $del->close();
            $conn->commit();
            header("Location: current_guests.php?message=" . urlencode("Guest checked out successfully."));
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $messages[] = "Checkout failed: " . $e->getMessage();
        }
    }
}

if (!empty($_GET['message'])) {
    $messages[] = (string)$_GET['message'];
}

$guests = [];
$q = $conn->query("SELECT * FROM guests WHERE status='Checked-in' ORDER BY id DESC");
if ($q && $q->num_rows > 0) {
    while ($r = $q->fetch_assoc()) $guests[] = $r;
    $q->free();
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Current Guests — Lunera Admin</title>
<style>
:root { --bg:#fbf1ec; --panel:#fff7f3; --muted:#b19b90; --accent:#d9c7be; --text:#2d221f; --card-shadow:0 8px 18px rgba(45,34,31,0.08); --success:#34a853; --primary:#2a6fa6; --base-font:18px; --sidebar-width:320px; --gutter:28px; --heading-l:28px; }
html{font-size:var(--base-font);}*{box-sizing:border-box}body{margin:0;font-family:'Times New Roman',serif;background:var(--bg);color:var(--text);-webkit-font-smoothing:antialiased;line-height:1.4;}
.app{display:flex;min-height:100vh;}
.sidebar{width:var(--sidebar-width);padding:calc(var(--gutter)*1.1) 22px;background:linear-gradient(180deg,rgba(255,255,255,0.15),transparent);border-right:1px solid rgba(45,34,31,0.04);display:flex;flex-direction:column;justify-content:space-between;}
.brand{display:flex;align-items:center;gap:14px;margin-bottom:32px}.brand-icon img{width:56px;height:56px;border-radius:12px;object-fit:cover}.brand-text{font-weight:800;font-size:22px;letter-spacing:0.2px}.menu{display:flex;flex-direction:column;gap:10px}.menu-item{display:flex;align-items:center;gap:14px;padding:14px;border-radius:10px;border:none;background:transparent;cursor:pointer;font-size:18px;color:var(--text);transition:background .12s, box-shadow .12s;text-decoration:none}.menu-item:hover{background:rgba(0,0,0,0.04)}.menu-item.active{background:rgba(255,255,255,0.6);box-shadow:var(--card-shadow)}.sidebar-footer{margin-top:20px;color:var(--muted);font-size:16px;text-align:center}.sidebar-footer a{display:block;width:100%;padding:10px;border-radius:10px;background:#d93025;color:#fff;font-size:16px;text-align:center;text-decoration:none}.sidebar-footer a:hover{background:#b1271b}.main{flex:1;padding:40px}.title{font-size:var(--heading-l);margin-bottom:26px}.table-card{background:var(--panel);padding:22px;border-radius:12px;box-shadow:var(--card-shadow);overflow-x:auto;}
table{width:100%;border-collapse:collapse;font-size:16px}thead th{text-align:left;padding:14px 16px;color:var(--muted);font-weight:700;border-bottom:1px solid rgba(45,34,31,0.06)}tbody td{padding:14px 16px;border-bottom:1px dashed rgba(45,34,31,0.03)}.actions-cell{text-align:right}.btn-checkout{background:var(--success);color:#fff;border:0;padding:6px 8px;border-radius:8px;cursor:pointer}.message{background:#e9f7ef;border:1px solid #cfead9;padding:10px;margin-bottom:12px;border-radius:8px}
</style>
</head>
<body>
<div class="app">
<aside class="sidebar">
<div>
<div class="brand">
<div class="brand-icon"><img src="lg1.jpg" alt="Logo"></div>
<div class="brand-text">Admin</div>
</div>
<a href="dashboard.php" class="menu-item"><span>📊</span> Dashboard</a>
<a href="reservations.php" class="menu-item"><span>📅</span> Reservations</a>
<a href="current_guests.php" class="menu-item active"><span>🧑‍🤝‍🧑</span> Current Guests</a>
<a href="guest_history.php" class="menu-item"><span>📜</span> Guest History</a>
</div>
<div class="sidebar-footer"><a href="logout.php">Logout</a></div>
</aside>

<main class="main">
<h2 class="title">Current Guests</h2>

<?php foreach ($messages as $m): ?>
<div class="message"><?php echo esc($m); ?></div>
<?php endforeach; ?>

<div class="table-card">
<table>
<thead>
<tr>
<th>Name</th>
<th>Email</th>
<th>Room Type</th>
<th>Room No.</th>
<th>Checked-in At</th>
<th>Action</th>
</tr>
</thead>
<tbody>
<?php if (empty($guests)): ?>
<?php else: ?>
<?php foreach ($guests as $g): ?>
<tr>
<td><?php echo esc($g['name']); ?></td>
<td><?php echo esc($g['email']); ?></td>
<td><?php echo esc($g['room_type']); ?></td>
<td><?php echo esc($g['room_no']); ?></td>
<td><?php echo esc($g['checked_in_at']); ?></td>
<td class="actions-cell">
<form method="POST" onsubmit="return confirm('Check-out this guest?')">
<input type="hidden" name="id" value="<?php echo (int)$g['id']; ?>" />
<input type="hidden" name="action" value="checkout" />
<button class="btn-checkout" type="submit">Check-out</button>
</form>
</td>
</tr>
<?php endforeach; ?>
<?php endif; ?>
</tbody>
</table>
</div>
</main>
</div>
</body>
</html>
