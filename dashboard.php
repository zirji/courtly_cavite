<?php
require_once 'db.php';

if (!isset($_SESSION['user_id']) or $_SESSION['role'] !== 'player') {
    header("Location: login.php");
    exit();
}

$uid = $_SESSION['user_id'];
$today = date('Y-m-d');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancel_booking_id'])) {
    $booking_id = (int)$_POST['cancel_booking_id'];
    $sqlCancel = "UPDATE court_bookings SET status = 'cancelled' WHERE booking_id = ? AND player_id = ?";
    $resCancel = sqlsrv_query($connect, $sqlCancel, array($booking_id, $uid));
    if ($resCancel === false) {
        die(print_r(sqlsrv_errors(), true));
    }
    header("Location: dashboard.php?cancelled=1");
    exit();
}

$cRes = sqlsrv_query($connect, "SELECT b.*, c.court_name, v.venue_name FROM court_bookings b JOIN courts c ON b.court_id = c.court_id JOIN venues v ON c.venue_id = v.venue_id WHERE b.player_id = ? ORDER BY b.booking_date DESC", array($uid));
$allCourts = array();
while ($row = sqlsrv_fetch_array($cRes, SQLSRV_FETCH_ASSOC)) { $allCourts[] = $row; }

$oRes = sqlsrv_query($connect, "SELECT p.*, o.title, o.session_date, o.start_time, o.end_time, o.fee_per_slot, v.venue_name FROM open_play_participants p JOIN open_play_sessions o ON p.session_id = o.session_id JOIN courts c ON o.court_id = c.court_id JOIN venues v ON c.venue_id = v.venue_id WHERE p.player_id = ? ORDER BY o.session_date DESC", array($uid));
$allOpens = array();
while ($row = sqlsrv_fetch_array($oRes, SQLSRV_FETCH_ASSOC)) { $allOpens[] = $row; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings — Courtly Cavite</title>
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
        .table {color: #f0fdf4;--bs-table-color: #f0fdf4;--bs-table-bg: transparent;--bs-table-border-color: #1f4d38;}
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
                <li class="nav-item"><a class="nav-link active fw-semibold text-success" href="dashboard.php">My Bookings</a></li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link text-dark" href="profile.php"><?= htmlspecialchars($_SESSION['full_name']) ?></a></li>
                <li class="nav-item ms-2"><a class="btn btn-outline-secondary btn-sm" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <h3 class="mb-4 fw-bold">My Pickleball Bookings</h3>
    <?php if (isset($_GET['cancelled'])): ?>
        <div class="alert alert-warning">Court reservation cancelled. The time slot is now open again.</div>
    <?php endif; ?>

    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card p-3 h-100">
                <h5 class="fw-bold">Upcoming Court Rentals</h5>
                <?php foreach ($allCourts as $c): if ($c['booking_date'] >= $today && $c['status'] === 'confirmed'): ?>
                    <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold"><?= htmlspecialchars($c['court_name']) ?> — <?= htmlspecialchars($c['venue_name']) ?></div>
                            <div class="small text-muted"><?= $c['booking_date'] ?> | <?= date("g:i A", strtotime($c['start_time'])) ?> - <?= date("g:i A", strtotime($c['end_time'])) ?></div>
                            <span class="badge bg-success"><?= $c['reference_code'] ?></span>
                        </div>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-outline-success btn-sm" onclick="showPass('<?= $c['reference_code'] ?>','Court Reservation','<?= htmlspecialchars($c['venue_name'].' - '.$c['court_name'], ENT_QUOTES) ?>','<?= $c['booking_date'] ?>','₱<?= number_format($c['total_price'],2) ?>')">Pass</button>
                            <form method="POST" class="d-inline">
                                <input type="hidden" name="cancel_booking_id" value="<?= $c['booking_id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('Cancel this court reservation?')">Cancel</button>
                            </form>
                        </div>
                    </div>
                <?php endif; endforeach; ?>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card p-3 h-100">
                <h5 class="fw-bold">Upcoming Open Play Sessions</h5>
                <?php foreach ($allOpens as $o): if ($o['session_date'] >= $today): ?>
                    <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-center">
                        <div>
                            <div class="fw-bold"><?= htmlspecialchars($o['title']) ?> (<?= $o['slots_reserved'] ?> slot/s)</div>
                            <div class="small text-muted"><?= htmlspecialchars($o['venue_name']) ?> • <?= $o['session_date'] ?></div>
                            <span class="badge bg-success"><?= $o['reference_code'] ?></span>
                        </div>
                        <button type="button" class="btn btn-outline-success btn-sm" onclick="showPass('<?= $o['reference_code'] ?>','Open Play (<?= $o['slots_reserved'] ?> slots)','<?= htmlspecialchars($o['title'], ENT_QUOTES) ?>','<?= $o['session_date'] ?>','₱<?= number_format($o['fee_per_slot']*$o['slots_reserved'],2) ?>')">Pass</button>
                    </div>
                <?php endif; endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card p-4">
        <h5 class="fw-bold">Past & Cancelled Reservations</h5>
        <table class="table table-sm align-middle">
            <thead><tr><th>Ref</th><th>Type</th><th>Details</th><th>Date</th><th>Venue Fee</th><th>Status</th><th></th></tr></thead>
            <tbody>
                <?php foreach ($allCourts as $c): if ($c['booking_date'] < $today or $c['status'] === 'cancelled'): ?>
                    <tr>
                        <td><code><?= $c['reference_code'] ?></code></td>
                        <td>Court Rental</td>
                        <td><?= htmlspecialchars($c['venue_name'].' - '.$c['court_name']) ?></td>
                        <td><?= $c['booking_date'] ?></td>
                        <td>₱<?= number_format($c['total_price'],2) ?></td>
                        <td>
                            <span class="badge <?= $c['status'] === 'cancelled' ? 'bg-danger' : 'bg-secondary' ?>">
                                <?= ucfirst($c['status']) ?>
                            </span>
                        </td>
                        <td><button type="button" class="btn btn-outline-secondary btn-sm" onclick="showPass('<?= $c['reference_code'] ?>','Court Rental (<?= ucfirst($c['status']) ?>)','<?= htmlspecialchars($c['venue_name'].' - '.$c['court_name'], ENT_QUOTES) ?>','<?= $c['booking_date'] ?>','₱<?= number_format($c['total_price'],2) ?>')">Pass</button></td>
                    </tr>
                <?php endif; endforeach; ?>
                <?php foreach ($allOpens as $o): if ($o['session_date'] < $today): ?>
                    <tr>
                        <td><code><?= $o['reference_code'] ?></code></td>
                        <td>Open Play</td>
                        <td><?= htmlspecialchars($o['title']) ?></td>
                        <td><?= $o['session_date'] ?></td>
                        <td>₱<?= number_format($o['fee_per_slot']*$o['slots_reserved'],2) ?></td>
                        <td><span class="badge bg-secondary">Completed</span></td>
                        <td><button type="button" class="btn btn-outline-secondary btn-sm" onclick="showPass('<?= $o['reference_code'] ?>','Open Play (<?= $o['slots_reserved'] ?> slots)','<?= htmlspecialchars($o['title'], ENT_QUOTES) ?>','<?= $o['session_date'] ?>','₱<?= number_format($o['fee_per_slot']*$o['slots_reserved'],2) ?>')">Pass</button></td>
                    </tr>
                <?php endif; endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="passModal" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title fw-bold">Courtly Reservation Pass</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <p class="mb-1"><strong>Pass Reference:</strong> <span id="rRef"></span></p>
            <p class="mb-1"><strong>Player:</strong> <?= htmlspecialchars($_SESSION['full_name']) ?></p>
            <p class="mb-1"><strong>Type:</strong> <span id="rType"></span></p>
            <p class="mb-1"><strong>Details:</strong> <span id="rDetails"></span></p>
            <p class="mb-1"><strong>Date:</strong> <span id="rDate"></span></p><hr>
            <h5 class="text-end text-success mb-0">Pay at Venue: <span id="rAmount"></span></h5>
        </div>
    </div></div>
</div>

<script>
function showPass(ref, type, details, date, amount) {
    document.getElementById('rRef').textContent = ref;
    document.getElementById('rType').textContent = type;
    document.getElementById('rDetails').textContent = details;
    document.getElementById('rDate').textContent = date;
    document.getElementById('rAmount').textContent = amount;
    new bootstrap.Modal(document.getElementById('passModal')).show();
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>