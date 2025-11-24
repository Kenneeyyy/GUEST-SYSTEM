<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

require 'db_connection.php'; 

function esc($s){ return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }

$messages = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'checkin' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $existsStmt = $conn->prepare("SELECT id FROM reservations WHERE id = ?");
        if ($existsStmt) {
            $existsStmt->bind_param('i', $id);
            $existsStmt->execute();
            $existsRes = $existsStmt->get_result();
            $existsRow = $existsRes ? $existsRes->fetch_assoc() : null;
            $existsStmt->close();

            if (!$existsRow) $messages[] = "Reservation #$id not found.";
            else {
                $conn->begin_transaction();
                try {
                    $stmt = $conn->prepare("SELECT id, name, email, room_type, room_no, street, barangay, city, province, postal_code FROM reservations WHERE id = ? FOR UPDATE");
                    $stmt->bind_param('i', $id);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    $resRow = $res ? $res->fetch_assoc() : null;
                    $stmt->close();

                    if (!$resRow) throw new Exception("Reservation not found while locking.");

                    $g_name = $resRow['name'];
                    $g_email = $resRow['email'];
                    $g_room_type = $resRow['room_type'];
                    $g_room_no = $resRow['room_no'];
                    $g_street = $resRow['street'];
                    $g_barangay = $resRow['barangay'];
                    $g_city = $resRow['city'];
                    $g_province = $resRow['province'];
                    $g_postal_code = $resRow['postal_code'];
                    $g_status = 'Checked-in';

                    $ins = $conn->prepare("INSERT INTO guests (name,email,room_type,room_no,street,barangay,city,province,postal_code,status,checked_in_at) VALUES (?,?,?,?,?,?,?,?,?,?,NOW())");
                    $ins->bind_param('ssssssssss', $g_name,$g_email,$g_room_type,$g_room_no,$g_street,$g_barangay,$g_city,$g_province,$g_postal_code,$g_status);
                    $ins->execute();
                    $ins->close();

                    $del = $conn->prepare("DELETE FROM reservations WHERE id=?");
                    $del->bind_param('i', $id);
                    $del->execute();
                    $del->close();

                    $conn->commit();
                    header("Location: reservations.php?message=" . urlencode("Reservation #$id checked in successfully."));
                    exit;
                } catch (Exception $e) {
                    $conn->rollback();
                    $messages[] = "Check-in failed: " . $e->getMessage();
                }
            }
        } else $messages[] = "DB prepare failed (existence check): " . $conn->error;
    }

    if ($action === 'edit' && !empty($_POST['id'])) {
        $id = (int)$_POST['id'];
        $name = $_POST['name'] ?? '';
        $email = $_POST['email'] ?? '';
        $room_type = $_POST['room_type'] ?? '';
        $room_no = $_POST['room_no'] ?? '';
        $street = $_POST['street'] ?? '';
        $barangay = $_POST['barangay'] ?? '';
        $city = $_POST['city'] ?? '';
        $province = $_POST['province'] ?? '';
        $postal_code = $_POST['postal_code'] ?? '';
        $status = $_POST['status'] ?? '';

        $stmt = $conn->prepare("UPDATE reservations SET name=?, email=?, room_type=?, room_no=?, street=?, barangay=?, city=?, province=?, postal_code=?, status=? WHERE id=?");
        if ($stmt) {
            $stmt->bind_param('ssssssssssi', $name, $email, $room_type, $room_no, $street, $barangay, $city, $province, $postal_code, $status, $id);
            if ($stmt->execute()) $messages[] = "Reservation #$id updated successfully.";
            else $messages[] = "Failed to update reservation: " . $stmt->error;
            $stmt->close();
        } else $messages[] = "Failed to prepare update statement: " . $conn->error;
    }
}

$reservations = [];
$q = $conn->query("SELECT * FROM reservations ORDER BY id DESC");
if ($q && $q->num_rows > 0) {
    while ($r = $q->fetch_assoc()) $reservations[] = $r;
    $q->free();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reservations — Lunera Admin</title>
<style>
:root { --bg:#fbf1ec;--panel:#fff7f3;--muted:#b19b90;--accent:#d9c7be;--text:#2d221f;--card-shadow:0 8px 18px rgba(45,34,31,0.08);--success:#34a853;--primary:#2a6fa6;--base-font:18px;--sidebar-width:320px;--gutter:28px;--card-radius:14px;--btn-font-size:16px;--table-font-size:16px;--heading-l:28px;}
html { font-size: var(--base-font); } *{box-sizing:border-box} html,body{height:100%} body{margin:0;font-family:'Times New Roman', serif;background:var(--bg);color:var(--text);line-height:1.4}
.app{display:flex;min-height:100vh;flex-direction:row}
.sidebar{width:var(--sidebar-width);padding:calc(var(--gutter)*1.1) 22px;background:linear-gradient(180deg,rgba(255,255,255,0.15),transparent);border-right:1px solid rgba(45,34,31,0.04);display:flex;flex-direction:column;justify-content:space-between}
.brand{display:flex;align-items:center;gap:14px;margin-bottom:32px}
.brand-icon img{width:56px;height:56px;border-radius:12px;object-fit:cover}
.brand-text{font-weight:800;font-size:22px;letter-spacing:0.2px}
.menu{display:flex;flex-direction:column;gap:10px}
.menu-item{display:flex;align-items:center;gap:14px;padding:14px;border-radius:10px;border:none;background:transparent;cursor:pointer;font-size:18px;color:var(--text);text-decoration:none;transition:background .12s}
.menu-item:hover{background:rgba(0,0,0,0.04)}
.menu-item.active{background:rgba(255,255,255,0.6);box-shadow:var(--card-shadow)}
.sidebar-footer{margin-top:20px;color:var(--muted);font-size:16px;text-align:center;}
.sidebar-footer a{display:block;width:100%;padding:10px;border-radius:10px;background:#d93025;color:#fff;font-size:16px;text-align:center;text-decoration:none;}
.sidebar-footer a:hover{background:#b1271b}
.main{flex:1;padding:20px}
.header{display:flex;align-items:center;justify-content:space-between;margin-bottom:26px;flex-wrap:wrap}
.title{font-size:var(--heading-l);margin:0}
.table-card{background:var(--panel);padding:22px;border-radius:12px;box-shadow:var(--card-shadow);overflow-x:auto}
table.res-table{width:100%;border-collapse:collapse;font-size:var(--table-font-size)}
table.res-table thead th{text-align:left;padding:14px 16px;color:var(--muted);font-weight:700;font-size:15px;border-bottom:1px solid rgba(45,34,31,0.06)}
table.res-table thead th.actions-header{text-align:right}
table.res-table tbody td{padding:14px 16px;vertical-align:middle;border-bottom:1px dashed rgba(45,34,31,0.03)}
table.res-table tbody td.actions-cell{text-align:right;display:flex;gap:5px;flex-wrap:wrap;justify-content:flex-end}
.actions form{display:inline-block;margin:0}
.btn{padding:8px 10px;border-radius:8px;border:none;cursor:pointer;font-size:14px}
.btn-view{color:#2a6fa6;background:transparent;border:0;cursor:pointer}
.btn-edit{color:#d9a83e;background:transparent;border:0;cursor:pointer}
.btn-checkin{background:var(--success);color:#fff;border:0;padding:6px 8px;border-radius:8px;cursor:pointer}
.message{background:#e9f7ef;border:1px solid #cfead9;padding:10px;margin-bottom:12px;border-radius:8px}
.modal { display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);justify-content:center;align-items:center;z-index:1000;padding:15px}
.modal-content {background:#fff;padding:20px;border-radius:12px;width:100%;max-width:500px;max-height:90vh;overflow:auto;position:relative}
.modal-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:12px}
.modal-close{cursor:pointer;font-weight:bold;font-size:22px;border:none;background:none}
.modal-body{display:flex;flex-direction:column;gap:10px}
.modal-body label{font-weight:600;font-size:14px}
.modal-body input, .modal-body select{padding:6px 8px;border-radius:6px;border:1px solid #ccc;font-size:14px;width:100%}
.modal-footer{text-align:right;margin-top:12px}
.modal-footer button{padding:6px 10px;border-radius:6px;border:none;cursor:pointer}
@media(max-width:600px){
  .sidebar{width:200px}
  .main{padding: 10px}
  table.res-table thead{display:none}
  table.res-table tbody td{display:block;width:100%;border-bottom:1px solid #eee;position:relative;padding-left:50%}
  table.res-table tbody td:before{position:absolute;left:10px;top:14px;font-weight:bold;content:attr(data-label)}
  .actions form, .btn-view, .btn-edit, .btn-checkin{width:100%;margin-bottom:5px;text-align:center}
}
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
      <a href="reservations.php" class="menu-item active"><span>📅</span> Reservations</a>
      <a href="current_guests.php" class="menu-item"><span>🧑‍🤝‍🧑</span> Current Guests</a>
      <a href="guest_history.php" class="menu-item"><span>📜</span> Guest History</a>
    </div>
    <div class="sidebar-footer">
      <a href="logout.php">Logout</a>
    </div>
  </aside>

  <main class="main">
    <div class="header">
      <h2 class="title">Reservations</h2>
    </div>

    <?php foreach ($messages as $m): ?>
      <div class="message"><?php echo esc($m); ?></div>
    <?php endforeach; ?>

    <div class="table-card">
      <table class="res-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Room Type</th>
            <th>Room No.</th>
            <th>Status</th>
            <th class="actions-header">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($reservations as $r): ?>
            <tr>
              <td data-label="Name"><?php echo esc($r['name']); ?></td>
              <td data-label="Email"><?php echo esc($r['email']); ?></td>
              <td data-label="Room Type"><?php echo esc($r['room_type']); ?></td>
              <td data-label="Room No."><?php echo esc($r['room_no']); ?></td>
              <td data-label="Status"><?php echo esc($r['status']); ?></td>
              <td class="actions-cell">
                <button class="btn-view" type="button" onclick='viewModal(<?php echo json_encode($r, JSON_HEX_APOS|JSON_HEX_QUOT); ?>)'>View</button>
                <button class="btn-edit" type="button" onclick='editModal(<?php echo json_encode($r, JSON_HEX_APOS|JSON_HEX_QUOT); ?>)'>Edit</button>
                <form method="POST" onsubmit="return confirm('Check-in this reservation?')">
                  <input type="hidden" name="id" value="<?php echo (int)$r['id']; ?>" />
                  <input type="hidden" name="action" value="checkin" />
                  <button class="btn-checkin" type="submit">Check-in</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<div id="viewModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>View Reservation</h3>
      <button class="modal-close" onclick="closeModal('viewModal')">&times;</button>
    </div>
    <div class="modal-body" id="viewBody"></div>
    <div class="modal-footer">
      <button onclick="closeModal('viewModal')">Close</button>
    </div>
  </div>
</div>

<div id="editModal" class="modal">
  <div class="modal-content">
    <div class="modal-header">
      <h3>Edit Reservation</h3>
      <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
    </div>
    <form method="POST">
      <div class="modal-body">
        <input type="hidden" name="id" id="editId">
        <label>Name</label><input type="text" name="name" id="editName" required>
        <label>Email</label><input type="email" name="email" id="editEmail" required>
        <label>Room Type</label><input type="text" name="room_type" id="editRoomType" required>
        <label>Room No.</label><input type="text" name="room_no" id="editRoomNo" required>
        <label>Street</label><input type="text" name="street" id="editStreet">
        <label>Barangay</label><input type="text" name="barangay" id="editBarangay">
        <label>City</label><input type="text" name="city" id="editCity">
        <label>Province</label><input type="text" name="province" id="editProvince">
        <label>Postal Code</label><input type="text" name="postal_code" id="editPostal">
        <label>Status</label>
        <select name="status" id="editStatus">
          <option value="Reserved">Reserved</option>
          <option value="Checked-in">Checked-in</option>
        </select>
      </div>
      <div class="modal-footer">
        <button type="button" onclick="closeModal('editModal')">Cancel</button>
        <button type="submit" name="action" value="edit">Save</button>
      </div>
    </form>
  </div>
</div>

<script>
function viewModal(data){
  const body = document.getElementById('viewBody');
  body.innerHTML = `
    <strong>Name:</strong> ${data.name}<br>
    <strong>Email:</strong> ${data.email}<br>
    <strong>Room Type:</strong> ${data.room_type}<br>
    <strong>Room No.:</strong> ${data.room_no}<br>
    <strong>Street:</strong> ${data.street}<br>
    <strong>Barangay:</strong> ${data.barangay}<br>
    <strong>City:</strong> ${data.city}<br>
    <strong>Province:</strong> ${data.province}<br>
    <strong>Postal Code:</strong> ${data.postal_code}<br>
    <strong>Status:</strong> ${data.status}
  `;
  document.getElementById('viewModal').style.display='flex';
}

function editModal(data){
  document.getElementById('editId').value = data.id;
  document.getElementById('editName').value = data.name;
  document.getElementById('editEmail').value = data.email;
  document.getElementById('editRoomType').value = data.room_type;
  document.getElementById('editRoomNo').value = data.room_no;
  document.getElementById('editStreet').value = data.street;
  document.getElementById('editBarangay').value = data.barangay;
  document.getElementById('editCity').value = data.city;
  document.getElementById('editProvince').value = data.province;
  document.getElementById('editPostal').value = data.postal_code;
  document.getElementById('editStatus').value = data.status;
  document.getElementById('editModal').style.display='flex';
}

function closeModal(id){
  document.getElementById(id).style.display='none';
}

window.onclick = function(e){
  if(e.target.classList.contains('modal')) e.target.style.display='none';
}
</script>

</body>
</html>
