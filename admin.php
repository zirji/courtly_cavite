<?php
require_once 'db.php';

if (!isset($_SESSION['user_id']) or $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = (int)$_POST['user_id'];
    $newStatus = $_POST['new_status'];
    if (in_array($newStatus, ['active', 'suspended']) && $uid !== (int)$_SESSION['user_id']) {
        $res = sqlsrv_query($connect, "UPDATE users SET account_status = ? WHERE user_id = ?", array($newStatus, $uid));
        if ($res === false) { die(print_r(sqlsrv_errors(), true)); }
    }
    header("Location: admin.php");
    exit();
}

$uRes = sqlsrv_query($connect, "SELECT * FROM users ORDER BY CASE account_status WHEN 'pending' THEN 1 WHEN 'active' THEN 2 ELSE 3 END, created_at DESC");
$totalVenues = sqlsrv_fetch_array(sqlsrv_query($connect, "SELECT COUNT(*) AS cnt FROM venues"), SQLSRV_FETCH_ASSOC)['cnt'];
$totalCourts = sqlsrv_fetch_array(sqlsrv_query($connect, "SELECT COUNT(*) AS cnt FROM courts"), SQLSRV_FETCH_ASSOC)['cnt'];
$totalBookings = sqlsrv_fetch_array(sqlsrv_query($connect, "SELECT COUNT(*) AS cnt FROM court_bookings WHERE status = 'confirmed'"), SQLSRV_FETCH_ASSOC)['cnt'];
$totalRevenue = sqlsrv_fetch_array(sqlsrv_query($connect, "SELECT ISNULL(SUM(total_price), 0) AS rev FROM court_bookings WHERE status = 'confirmed'"), SQLSRV_FETCH_ASSOC)['rev'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Console — Courtly Cavite</title>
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
                <li class="nav-item"><a class="nav-link active text-danger fw-semibold" href="admin.php">Admin Console</a></li>
            </ul>
            <ul class="navbar-nav ms-auto align-items-center">
                <li class="nav-item"><a class="nav-link text-dark" href="profile.php"><?= htmlspecialchars($_SESSION['full_name']) ?></a></li>
                <li class="nav-item ms-2"><a class="btn btn-outline-secondary btn-sm" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <h3 class="mb-4 fw-bold">Platform Admin Console</h3>
    <div class="row g-3 mb-4">
        <div class="col-md-3"><div class="card p-3"><span class="text-muted small">Cavite Venues</span><h4 class="mb-0 fw-bold"><?= $totalVenues ?></h4></div></div>
        <div class="col-md-3"><div class="card p-3"><span class="text-muted small">Active Courts</span><h4 class="mb-0 fw-bold"><?= $totalCourts ?></h4></div></div>
        <div class="col-md-3"><div class="card p-3"><span class="text-muted small">Active Reservations</span><h4 class="mb-0 fw-bold"><?= $totalBookings ?></h4></div></div>
        <div class="col-md-3"><div class="card p-3"><span class="text-muted small">Est. Venue Fees</span><h4 class="mb-0 text-success fw-bold">₱<?= number_format($totalRevenue, 2) ?></h4></div></div>
    </div>

    <div class="card p-4">
        <h5 class="mb-3 fw-bold">User Accounts & Facility Manager Approvals</h5>
        <div class="table-responsive">
            <table class="table table-sm align-middle">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>City / DUPR</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($u = sqlsrv_fetch_array($uRes, SQLSRV_FETCH_ASSOC)): ?>
                        <tr>
                            <td class="fw-semibold"><?= htmlspecialchars($u['full_name']) ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><span class="badge bg-success"><?= ucfirst($u['role']) ?></span></td>
                            <td class="small"><?= htmlspecialchars($u['home_city']) ?> • <?= htmlspecialchars($u['dupr_rating']) ?></td>
                            <td>
                                <span class="badge <?= $u['account_status'] === 'active' ? 'bg-success' : ($u['account_status'] === 'pending' ? 'bg-warning text-dark' : 'bg-danger') ?>">
                                    <?= ucfirst($u['account_status']) ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($u['role'] !== 'admin'): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="user_id" value="<?= $u['user_id'] ?>">
                                        <?php if ($u['account_status'] !== 'active'): ?>
                                            <button type="submit" name="new_status" value="active" class="btn btn-success btn-sm">Approve / Activate</button>
                                        <?php else: ?>
                                            <button type="submit" name="new_status" value="suspended" class="btn btn-outline-danger btn-sm">Suspend</button>
                                        <?php endif; ?>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">Protected</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>