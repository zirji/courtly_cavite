<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user_id']) && $_SESSION['role'] === 'player') {
    $session_id = (int)$_POST['session_id'];
    $action = $_POST['action'];
    $uid = $_SESSION['user_id'];

    if ($action === 'leave') {
        $res = sqlsrv_query($connect, "DELETE FROM open_play_participants WHERE session_id = ? AND player_id = ?", array($session_id, $uid));
        if ($res === false) { die(print_r(sqlsrv_errors(), true)); }
    } elseif ($action === 'join') {
        $slots = max(1, (int)$_POST['slots_reserved']);
        $chk = sqlsrv_query($connect, "SELECT registration_id FROM open_play_participants WHERE session_id = ? AND player_id = ?", array($session_id, $uid));
        if (sqlsrv_fetch_array($chk, SQLSRV_FETCH_ASSOC)) {
            $upd = sqlsrv_query($connect, "UPDATE open_play_participants SET slots_reserved = ? WHERE session_id = ? AND player_id = ?", array($slots, $session_id, $uid));
            if ($upd === false) { die(print_r(sqlsrv_errors(), true)); }
        } else {
            $ref = generateRef('OP');
            $ins = sqlsrv_query($connect, "INSERT INTO open_play_participants (session_id, player_id, slots_reserved, reference_code) VALUES (?, ?, ?, ?)", array($session_id, $uid, $slots, $ref));
            if ($ins === false) { die(print_r(sqlsrv_errors(), true)); }
        }
    }
    header("Location: open_plays.php");
    exit();
}

$venueFilter = (int)($_GET['venue_id'] ?? 0);
$dateFilter = $_GET['date'] ?? '';

$venuesRes = sqlsrv_query($connect, "SELECT * FROM venues");
$venues = array();
while ($v = sqlsrv_fetch_array($venuesRes, SQLSRV_FETCH_ASSOC)) { $venues[] = $v; }

$sql = "SELECT o.*, c.court_name, c.surface_type, v.venue_name, v.city,
        ISNULL((SELECT SUM(slots_reserved) FROM open_play_participants WHERE session_id = o.session_id), 0) AS taken_slots
        FROM open_play_sessions o
        JOIN courts c ON o.court_id = c.court_id
        JOIN venues v ON c.venue_id = v.venue_id
        WHERE o.session_date >= CAST(GETDATE() AS DATE)";
$params = array();

if ($venueFilter > 0) {
    $sql .= " AND v.venue_id = ?";
    $params[] = $venueFilter;
}
if ($dateFilter !== '') {
    $sql .= " AND o.session_date = ?";
    $params[] = $dateFilter;
}
$sql .= " ORDER BY o.session_date ASC, o.start_time ASC";

$resSessions = sqlsrv_query($connect, $sql, $params);
if ($resSessions === false) { die(print_r(sqlsrv_errors(), true)); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Open Play Queue — Courtly Cavite</title>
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
        .form-control, .form-select { background-color: #071710; border-color: #245740; color: #ffffff; color-scheme: dark; }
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
                <li class="nav-item"><a class="nav-link active fw-semibold text-success" href="open_plays.php">Open Play Queue</a></li>
                <?php if (isset($_SESSION['role']) && $_SESSION['role'] === 'player'): ?>
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">My Bookings</a></li>
                <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'manager'): ?>
                    <li class="nav-item"><a class="nav-link" href="manager.php">Facility Manager</a></li>
                <?php elseif (isset($_SESSION['role']) && $_SESSION['role'] === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link text-danger fw-semibold" href="admin.php">Admin Console</a></li>
                <?php endif; ?>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                <?php if (isset($_SESSION['user_id'])): ?>
                    <li class="nav-item"><a class="nav-link text-dark" href="profile.php"><?= htmlspecialchars($_SESSION['full_name']) ?> <span class="badge bg-success ms-1"><?= ucfirst($_SESSION['role']) ?></span></a></li>
                    <li class="nav-item ms-2"><a class="btn btn-outline-secondary btn-sm" href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link text-dark" href="login.php">Login</a></li>
                    <li class="nav-item ms-2"><a class="btn btn-emerald btn-sm fw-semibold" href="register.php">Create Account</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h3 class="mb-0 fw-bold">Cavite Open Play Paddle Queue</h3>
            <span class="text-muted small">Reserve paddle slots online and settle court fees at the venue.</span>
        </div>
        <form method="GET" class="d-flex gap-2">
            <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($dateFilter) ?>" onchange="this.form.submit()">
            <select name="venue_id" class="form-select" onchange="this.form.submit()">
                <option value="0">All Cavite Clubs</option>
                <?php foreach ($venues as $v): ?>
                    <option value="<?= $v['venue_id'] ?>" <?= $venueFilter === (int)$v['venue_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($v['venue_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="row g-4">
        <?php while ($s = sqlsrv_fetch_array($resSessions, SQLSRV_FETCH_ASSOC)):
            $remaining = $s['max_slots'] - $s['taken_slots'];
            $rRes = sqlsrv_query($connect, "SELECT p.slots_reserved, p.player_id, u.full_name, u.dupr_rating
                                            FROM open_play_participants p JOIN users u ON p.player_id = u.user_id
                                            WHERE p.session_id = ?", array($s['session_id']));
            $roster = array();
            $mySlots = 0;
            while ($r = sqlsrv_fetch_array($rRes, SQLSRV_FETCH_ASSOC)) {
                $roster[] = $r;
                if (isset($_SESSION['user_id']) && (int)$r['player_id'] === (int)$_SESSION['user_id']) {
                    $mySlots = (int)$r['slots_reserved'];
                }
            }
        ?>
        <div class="col-md-6">
            <div class="card p-4 h-100">
                <div class="d-flex justify-content-between mb-2">
                    <span class="badge bg-success"><?= htmlspecialchars($s['dupr_tier']) ?></span>
                    <span class="fw-bold text-success">₱<?= number_format($s['fee_per_slot'], 2) ?> / paddle (Venue)</span>
                </div>
                <h5 class="fw-bold"><?= htmlspecialchars($s['title']) ?></h5>
                <p class="text-muted small mb-2">
                    <?= htmlspecialchars($s['venue_name']) ?> (<?= htmlspecialchars($s['court_name']) ?>)<br>
                    <strong><?= date("M d, Y", strtotime($s['session_date'])) ?></strong> •
                    <?= date("g:i A", strtotime($s['start_time'])) ?> - <?= date("g:i A", strtotime($s['end_time'])) ?>
                </p>

                <div class="mb-3">
                    <span class="badge <?= $remaining > 0 ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger' ?>">
                        <?= $remaining ?> of <?= $s['max_slots'] ?> slots open
                    </span>
                    <ul class="list-group list-group-flush small border rounded mt-2">
                        <?php foreach ($roster as $r): ?>
                            <li class="list-group-item d-flex justify-content-between">
                                <span><?= htmlspecialchars($r['full_name']) ?> (<?= htmlspecialchars($r['dupr_rating']) ?>)</span>
                                <span class="badge bg-secondary"><?= $r['slots_reserved'] ?> slot(s)</span>
                            </li>
                        <?php endforeach; ?>
                        <?php if (empty($roster)): ?><li class="list-group-item text-muted">No players queued yet.</li><?php endif; ?>
                    </ul>
                </div>

                <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'player'): ?>
                    <form method="POST" class="d-flex gap-2 align-items-center mt-auto pt-2 border-top">
                        <input type="hidden" name="session_id" value="<?= $s['session_id'] ?>">
                        <label class="small text-muted mb-0">Slots:</label>
                        <input type="number" name="slots_reserved" class="form-control form-control-sm" style="width:75px"
                               min="1" max="<?= max(1, $remaining + $mySlots) ?>" value="<?= $mySlots > 0 ? $mySlots : 1 ?>">
                        <button type="submit" name="action" value="join" class="btn btn-emerald btn-sm" <?= ($remaining === 0 && $mySlots === 0) ? 'disabled' : '' ?>>
                            <?= $mySlots > 0 ? 'Update Slots' : 'Join Queue' ?>
                        </button>
                        <?php if ($mySlots > 0): ?>
                            <button type="submit" name="action" value="leave" class="btn btn-outline-danger btn-sm">Leave</button>
                        <?php endif; ?>
                    </form>
                <?php elseif (!isset($_SESSION['user_id'])): ?>
                    <a href="login.php" class="btn btn-outline-success btn-sm mt-auto">Sign In to Join Queue</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
</div>

<footer class="mt-5 pt-4 pb-4 border-top" style="background-color: #040f0a; border-color: #1a402f !important;">
    <div class="container">
        <div class="row g-3 align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="brand-pill">COURTLY</span>
                    <span class="fw-bold text-white">Cavite Pickleball</span>
                </div>
                <p class="text-muted small mb-0">Court reservations and open play paddle queues across Bacoor, Imus, and Dasmariñas.</p>
            </div>
            <div class="col-md-6 text-md-end small">
                <a href="index.php" class="text-muted text-decoration-none me-3">Pickleball Courts</a>
                <a href="open_plays.php" class="text-muted text-decoration-none me-3">Open Play Queue</a>
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="login.php" class="text-muted text-decoration-none me-3">Sign In</a>
                    <a href="register.php" class="text-success text-decoration-none fw-semibold">Register</a>
                <?php endif; ?>
                <div class="text-muted mt-2">© 2026 Courtly Cavite. All rights reserved.</div>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>