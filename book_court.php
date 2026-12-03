<?php
require_once 'db.php';

if (!isset($_SESSION['user_id']) or $_SESSION['role'] !== 'player') {
    header("Location: login.php");
    exit();
}

$court_id = (int)($_GET['court_id'] ?? 0);
$selected_date = $_GET['date'] ?? date('Y-m-d');

$sqlCourt = "SELECT c.*, v.venue_name, v.city, v.address
             FROM courts c
             JOIN venues v ON c.venue_id = v.venue_id
             WHERE c.court_id = ?";
$resCourt = sqlsrv_query($connect, $sqlCourt, array($court_id));
$court = sqlsrv_fetch_array($resCourt, SQLSRV_FETCH_ASSOC);

if (!$court) {
    header("Location: index.php");
    exit();
}

$confirmation = null;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['booking_date'];
    $start = $_POST['start_time'];
    $end = $_POST['end_time'];
    $uid = $_SESSION['user_id'];

    $sqlCheck = "SELECT booking_id FROM court_bookings
                 WHERE court_id = ? AND booking_date = ? AND status = 'confirmed'
                 AND start_time < ? AND end_time > ?";
    $resCheck = sqlsrv_query($connect, $sqlCheck, array($court_id, $date, $end, $start));

    if (sqlsrv_fetch_array($resCheck, SQLSRV_FETCH_ASSOC)) {
        $error = "That slot is no longer available. Please pick another hour.";
    } else {
        $ref = generateRef('PB');
        $price = $court['hourly_rate'];
        $sqlIns = "INSERT INTO court_bookings (court_id, player_id, booking_date, start_time, end_time, total_price, reference_code)
                   VALUES (?, ?, ?, ?, ?, ?, ?)";
        $resIns = sqlsrv_query($connect, $sqlIns, array($court_id, $uid, $date, $start, $end, $price, $ref));
        if ($resIns === false) {
            die(print_r(sqlsrv_errors(), true));
        }
        $confirmation = array('ref' => $ref, 'date' => $date, 'start' => $start, 'end' => $end, 'price' => $price);
    }
}

$takenRanges = array();

$r1 = sqlsrv_query($connect, "SELECT start_time, end_time FROM court_bookings WHERE court_id = ? AND booking_date = ? AND status = 'confirmed'", array($court_id, $selected_date));
while ($row = sqlsrv_fetch_array($r1, SQLSRV_FETCH_ASSOC)) { $takenRanges[] = $row; }

$r2 = sqlsrv_query($connect, "SELECT start_time, end_time FROM open_play_sessions WHERE court_id = ? AND session_date = ?", array($court_id, $selected_date));
while ($row = sqlsrv_fetch_array($r2, SQLSRV_FETCH_ASSOC)) { $takenRanges[] = $row; }

$r3 = sqlsrv_query($connect, "SELECT start_time, end_time FROM court_blocks WHERE court_id = ? AND block_date = ?", array($court_id, $selected_date));
while ($row = sqlsrv_fetch_array($r3, SQLSRV_FETCH_ASSOC)) { $takenRanges[] = $row; }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserve Court — Courtly Cavite</title>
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
        .form-control, .form-select { background-color: #071710; border-color: #245740; color: #ffffff; color-scheme: dark; color-scheme: dark; }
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
                <li class="nav-item"><a class="nav-link" href="dashboard.php">My Bookings</a></li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link text-dark" href="profile.php"><?= htmlspecialchars($_SESSION['full_name']) ?></a></li>
                <li class="nav-item ms-2"><a class="btn btn-outline-secondary btn-sm" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <?php if ($confirmation): ?>
                <div class="card p-4 border-success">
                    <h4 class="text-success fw-bold">Court Schedule Reserved!</h4>
                    <p class="mb-1"><strong>Reservation Pass Code:</strong> <code><?= $confirmation['ref'] ?></code></p>
                    <p class="mb-1"><strong>Court:</strong> <?= htmlspecialchars($court['court_name']) ?> (<?= htmlspecialchars($court['venue_name']) ?>)</p>
                    <p class="mb-1"><strong>Date & Time:</strong> <?= $confirmation['date'] ?> | <?= date("g:i A", strtotime($confirmation['start'])) ?> - <?= date("g:i A", strtotime($confirmation['end'])) ?></p>
                    <p class="mb-3"><strong>Court Fee (Pay at Venue):</strong> ₱<?= number_format($confirmation['price'], 2) ?></p>
                    <a href="dashboard.php" class="btn btn-emerald">Go to My Bookings</a>
                </div>
            <?php else: ?>
                <div class="card p-4">
                    <h4 class="fw-bold">Reserve <?= htmlspecialchars($court['court_name']) ?></h4>
                    <p class="text-muted"><?= htmlspecialchars($court['venue_name']) ?> (<?= htmlspecialchars($court['city']) ?>) • ₱<?= number_format($court['hourly_rate'], 2) ?>/hr (Pay at Venue)</p>
                    <?php if ($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>

                    <form method="GET" class="row g-2 align-items-end mb-4">
                        <input type="hidden" name="court_id" value="<?= $court_id ?>">
                        <div class="col-md-8">
                            <label class="form-label fw-bold">Select Play Date</label>
                            <input type="date" name="date" class="form-control" min="<?= date('Y-m-d') ?>" value="<?= htmlspecialchars($selected_date) ?>" required>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-emerald w-100">Check Date</button>
                        </div>
                    </form>

                    <label class="form-label fw-bold">Available 1-Hour Slots for <?= date("M d, Y", strtotime($selected_date)) ?></label>
                    <div class="row g-2">
                        <?php for ($hour = 7; $hour < 22; $hour++):
                            $start = sprintf("%02d:00:00", $hour);
                            $end = sprintf("%02d:00:00", $hour + 1);
                            $label = date("g:i A", strtotime($start)) . " - " . date("g:i A", strtotime($end));
                            $isTaken = false;

                            foreach ($takenRanges as $r) {
                                $rStart = substr($r['start_time'], 0, 8);
                                $rEnd = substr($r['end_time'], 0, 8);
                                if ($start < $rEnd && $end > $rStart) {
                                    $isTaken = true;
                                    break;
                                }
                            }
                        ?>
                            <div class="col-md-4">
                                <?php if ($isTaken): ?>
                                    <button type="button" class="btn btn-secondary w-100" disabled><?= $label ?> (Reserved)</button>
                                <?php else: ?>
                                    <form method="POST">
                                        <input type="hidden" name="booking_date" value="<?= htmlspecialchars($selected_date) ?>">
                                        <input type="hidden" name="start_time" value="<?= $start ?>">
                                        <input type="hidden" name="end_time" value="<?= $end ?>">
                                        <button type="submit" class="btn btn-outline-emerald w-100"
                                                onclick="return confirm('Reserve <?= $label ?>? Venue fee: ₱<?= number_format($court['hourly_rate'], 2) ?> (Pay at Venue)')">
                                            <?= $label ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>