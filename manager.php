<?php
require_once 'db.php';

if (!isset($_SESSION['user_id']) or $_SESSION['role'] !== 'manager') {
    header("Location: login.php");
    exit();
}

$mid = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    if ($action === 'add_venue') {
        $res = sqlsrv_query($connect, "INSERT INTO venues (manager_id, venue_name, city, address) VALUES (?, ?, ?, ?)",
            array($mid, trim($_POST['venue_name']), $_POST['city'], trim($_POST['address'])));
        if ($res === false) { die(print_r(sqlsrv_errors(), true)); }
    } elseif ($action === 'add_court') {
        $res = sqlsrv_query($connect, "INSERT INTO courts (venue_id, court_name, surface_type, hourly_rate) VALUES (?, ?, ?, ?)",
            array((int)$_POST['venue_id'], trim($_POST['court_name']), $_POST['surface_type'], (float)$_POST['hourly_rate']));
        if ($res === false) { die(print_r(sqlsrv_errors(), true)); }
    } elseif ($action === 'block_hours') {
        $res = sqlsrv_query($connect, "INSERT INTO court_blocks (court_id, block_date, start_time, end_time, reason) VALUES (?, ?, ?, ?, ?)",
            array((int)$_POST['court_id'], $_POST['block_date'], $_POST['start_time'], $_POST['end_time'], trim($_POST['reason'])));
        if ($res === false) { die(print_r(sqlsrv_errors(), true)); }
    } elseif ($action === 'create_open_play') {
        $res = sqlsrv_query($connect, "INSERT INTO open_play_sessions (court_id, manager_id, title, session_date, start_time, end_time, max_slots, fee_per_slot, dupr_tier) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)",
            array((int)$_POST['court_id'], $mid, trim($_POST['title']), $_POST['session_date'], $_POST['start_time'], $_POST['end_time'], (int)$_POST['max_slots'], (float)$_POST['fee_per_slot'], $_POST['dupr_tier']));
        if ($res === false) { die(print_r(sqlsrv_errors(), true)); }
    } elseif ($action === 'delete_open_play') {
        $res = sqlsrv_query($connect, "DELETE FROM open_play_sessions WHERE session_id = ? AND manager_id = ?",
            array((int)$_POST['session_id'], $mid));
        if ($res === false) { die(print_r(sqlsrv_errors(), true)); }
    }
    header("Location: manager.php");
    exit();
}

$vRes = sqlsrv_query($connect, "SELECT * FROM venues WHERE manager_id = ?", array($mid));
$myVenues = array();
while ($row = sqlsrv_fetch_array($vRes, SQLSRV_FETCH_ASSOC)) { $myVenues[] = $row; }

$cRes = sqlsrv_query($connect, "SELECT c.*, v.venue_name FROM courts c JOIN venues v ON c.venue_id = v.venue_id WHERE v.manager_id = ?", array($mid));
$myCourts = array();
while ($row = sqlsrv_fetch_array($cRes, SQLSRV_FETCH_ASSOC)) { $myCourts[] = $row; }

$sRes = sqlsrv_query($connect, "SELECT o.*, c.court_name FROM open_play_sessions o JOIN courts c ON o.court_id = c.court_id WHERE o.manager_id = ? ORDER BY o.session_date DESC", array($mid));
$mySessions = array();
while ($row = sqlsrv_fetch_array($sRes, SQLSRV_FETCH_ASSOC)) { $mySessions[] = $row; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Facility Manager — Courtly Cavite</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #071710; color: #f0fdf4; }
        .navbar-lasalle { background-color: #040f0a; border-bottom: 1px solid #1a402f; }
        .navbar-lasalle .nav-link, .navbar-lasalle .navbar-brand span { color: #e2f5ea !important; }
        .navbar-lasalle .nav-link:hover, .navbar-lasalle .nav-link.active { color: #2bb673 !important; }
        .brand-pill { background-color: #2bb673; color: #040f0a; font-weight: 800; padding: 4px 10px; border-radius: 4px; letter-spacing: 0.5px; }
        .hero-banner {
            background: linear-gradient(135deg, rgba(6, 36, 23, 0.92) 0%, rgba(13, 59, 39, 0.88) 100%),
                        url('https://cdn.pickleboard.co/og/courts/the-pickleball-club-nomo-3b0c34c6.jpg') center/cover no-repeat;
            border: 1px solid #1f4d38;
            color: #ffffff;
            border-radius: 6px;
        }
        .card { background-color: #0d261b; border: 1px solid #1f4d38; color: #f0fdf4; border-radius: 6px; box-shadow: 0 6px 18px rgba(0, 0, 0, 0.35); }
        .text-muted { color: #94b8a6 !important; }
        .text-success { color: #2bb673 !important; }
        .bg-success-subtle { background-color: #133827 !important; color: #2bb673 !important; border-color: #266347 !important; }
        .btn-emerald { background-color: #2bb673; border-color: #2bb673; color: #040f0a; font-weight: 700; }
        .btn-emerald:hover { background-color: #229960; border-color: #229960; color: #040f0a; }
        .btn-outline-emerald { border-color: #2bb673; color: #2bb673; }
        .btn-outline-emerald:hover { background-color: #2bb673; color: #040f0a; }
        .form-control, .form-select { background-color: #071710; border-color: #245740; color: #ffffff; }
        .form-control:focus, .form-select:focus { background-color: #071710; border-color: #2bb673; color: #ffffff; box-shadow: none; }
        .form-control::placeholder { color: #6e9482; }
        .table { color: #f0fdf4; --bs-table-bg: transparent; --bs-table-border-color: #1f4d38; }
        .list-group-item { background-color: #071710; border-color: #1f4d38; color: #f0fdf4; }
        .modal-content { background-color: #0d261b; border: 1px solid #1f4d38; color: #f0fdf4; }
        .btn-close { filter: invert(1); }
        .court-thumb { height: 100%; min-height: 195px; object-fit: cover; border-top-left-radius: 5px; border-bottom-left-radius: 5px; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light navbar-lasalle mb-4">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2" href="index.php">
            <span class="brand-pill">COURTLY</span>
            <span class="fw-bold fs-6 text-dark">Cavite Pickleball</span>
        </a>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="index.php">Pickleball Courts</a></li>
                <li class="nav-item"><a class="nav-link" href="open_plays.php">Open Play Queue</a></li>
                <li class="nav-item"><a class="nav-link active fw-semibold text-success" href="manager.php">Facility Manager</a></li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link text-dark" href="profile.php"><?= htmlspecialchars($_SESSION['full_name']) ?></a></li>
                <li class="nav-item ms-2"><a class="btn btn-outline-secondary btn-sm" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <h3 class="mb-4 fw-bold">Facility Manager Panel</h3>
    <div class="row g-4">
        <div class="col-md-6">
            <div class="card p-3 mb-3">
                <h5 class="fw-bold">1. Register Cavite Pickleball Venue</h5>
                <form method="POST" class="row g-2">
                    <input type="hidden" name="action" value="add_venue">
                    <div class="col-md-6"><input type="text" name="venue_name" class="form-control form-control-sm" placeholder="Club Name" required></div>
                    <div class="col-md-6">
                        <select name="city" class="form-select form-select-sm">
                            <option>Bacoor</option><option>Imus</option><option>Dasmariñas</option><option>General Trias</option><option>Tagaytay</option>
                        </select>
                    </div>
                    <div class="col-md-9"><input type="text" name="address" class="form-control form-control-sm" placeholder="Street / Barangay Address" required></div>
                    <div class="col-md-3"><button class="btn btn-emerald btn-sm w-100">Add Venue</button></div>
                </form>
            </div>

            <div class="card p-3 mb-3">
                <h5 class="fw-bold">2. Add Court to Venue</h5>
                <form method="POST" class="row g-2">
                    <input type="hidden" name="action" value="add_court">
                    <div class="col-md-6">
                        <select name="venue_id" class="form-select form-select-sm" required>
                            <?php foreach ($myVenues as $v): ?><option value="<?= $v['venue_id'] ?>"><?= htmlspecialchars($v['venue_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><input type="text" name="court_name" class="form-control form-control-sm" placeholder="Court Name" required></div>
                    <div class="col-md-6">
                        <select name="surface_type" class="form-select form-select-sm">
                            <option>Indoor Acrylic</option><option>Indoor Pro Cushion</option><option>Covered Court</option><option>Outdoor Night-Lit</option>
                        </select>
                    </div>
                    <div class="col-md-3"><input type="number" step="0.01" name="hourly_rate" class="form-control form-control-sm" placeholder="₱/hr" required></div>
                    <div class="col-md-3"><button class="btn btn-emerald btn-sm w-100">Save Court</button></div>
                </form>
            </div>

            <div class="card p-3">
                <h5 class="fw-bold">3. Block Maintenance / Holiday Hours</h5>
                <form method="POST" class="row g-2">
                    <input type="hidden" name="action" value="block_hours">
                    <div class="col-md-6">
                        <select name="court_id" class="form-select form-select-sm" required>
                            <?php foreach ($myCourts as $c): ?><option value="<?= $c['court_id'] ?>"><?= htmlspecialchars($c['venue_name'].' - '.$c['court_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><input type="date" name="block_date" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><input type="time" name="start_time" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><input type="time" name="end_time" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><input type="text" name="reason" class="form-control form-control-sm" placeholder="Reason" required></div>
                    <div class="col-12"><button class="btn btn-warning btn-sm">Block Hours</button></div>
                </form>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card p-3 mb-3">
                <h5 class="fw-bold">4. Host Open Play Session</h5>
                <form method="POST" class="row g-2">
                    <input type="hidden" name="action" value="create_open_play">
                    <div class="col-md-6">
                        <select name="court_id" class="form-select form-select-sm" required>
                            <?php foreach ($myCourts as $c): ?><option value="<?= $c['court_id'] ?>"><?= htmlspecialchars($c['court_name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><input type="text" name="title" class="form-control form-control-sm" placeholder="Session Title" required></div>
                    <div class="col-md-4"><input type="date" name="session_date" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><input type="time" name="start_time" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><input type="time" name="end_time" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><input type="number" name="max_slots" class="form-control form-control-sm" placeholder="Max Slots" required></div>
                    <div class="col-md-4"><input type="number" step="0.01" name="fee_per_slot" class="form-control form-control-sm" placeholder="Fee/Slot" required></div>
                    <div class="col-md-4">
                        <select name="dupr_tier" class="form-select form-select-sm">
                            <option>All Levels (2.5 - 4.0+)</option><option>2.5 (Beginner)</option><option>3.0 - 3.5 (Intermediate)</option><option>4.0+ (Advanced)</option>
                        </select>
                    </div>
                    <div class="col-12"><button class="btn btn-emerald btn-sm">Publish Session</button></div>
                </form>
            </div>

            <div class="card p-3">
                <h5 class="fw-bold">Active Open Play Sessions</h5>
                <ul class="list-group list-group-flush small">
                    <?php foreach ($mySessions as $s): ?>
                        <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                            <div><strong><?= htmlspecialchars($s['title']) ?></strong> • <?= $s['session_date'] ?> (<?= $s['max_slots'] ?> slots)</div>
                            <form method="POST">
                                <input type="hidden" name="action" value="delete_open_play">
                                <input type="hidden" name="session_id" value="<?= $s['session_id'] ?>">
                                <button class="btn btn-outline-danger btn-sm">Delete</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>