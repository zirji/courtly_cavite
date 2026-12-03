<?php
require_once 'db.php';

$q = trim($_GET['q'] ?? '');
$city = trim($_GET['city'] ?? '');

$sql = "SELECT c.*, v.venue_name, v.city, v.address, v.image_url
        FROM courts c
        JOIN venues v ON c.venue_id = v.venue_id
        WHERE 1=1";
$params = array();

if ($q !== '') {
    $sql .= " AND (c.court_name LIKE ? OR v.venue_name LIKE ? OR c.surface_type LIKE ?)";
    $like = "%$q%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
if ($city !== '') {
    $sql .= " AND v.city = ?";
    $params[] = $city;
}

$result = sqlsrv_query($connect, $sql, $params);
if ($result === false) {
    die(print_r(sqlsrv_errors(), true));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courtly Cavite — Pickleball Courts</title>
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
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link active fw-semibold text-success" href="index.php">Pickleball Courts</a></li>
                <li class="nav-item"><a class="nav-link" href="open_plays.php">Open Play Queue</a></li>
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
                    <li class="nav-item">
                        <a class="nav-link text-dark" href="profile.php">
                            <?= htmlspecialchars($_SESSION['full_name']) ?>
                            <span class="badge bg-success ms-1"><?= ucfirst($_SESSION['role']) ?></span>
                        </a>
                    </li>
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
    <div class="hero-banner p-4 mb-4">
        <h3 class="mb-1 fw-bold">Reserve a Pickleball Court in Cavite</h3>
        <p class="mb-3 opacity-75">Instant schedule reservations across Bacoor, Imus, and Dasmariñas — pay directly at the venue.</p>
        <form method="GET" class="row g-2">
            <div class="col-md-5">
                <input type="text" name="q" class="form-control" placeholder="Search NOMO, SOMO, Lancaster, surface..." value="<?= htmlspecialchars($q) ?>">
            </div>
            <div class="col-md-5">
                <select name="city" class="form-select">
                    <option value="">All Cavite Cities</option>
                    <?php foreach (['Bacoor', 'Imus', 'Dasmariñas', 'General Trias', 'Tagaytay'] as $c): ?>
                        <option value="<?= $c ?>" <?= $city === $c ? 'selected' : '' ?>><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-light text-success fw-bold w-100">Search</button>
            </div>
        </form>
    </div>

    <div class="row g-3">
        <?php
        $count = 0;
        while ($court = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC)):
            $count++;
        ?>
            <div class="col-md-6">
                <div class="card h-100 overflow-hidden">
                    <div class="row g-0 h-100">
                        <div class="col-sm-5">
                            <img src="<?= htmlspecialchars($court['image_url']) ?>"
                                 onerror="this.src='https://placehold.co/400x300/006633/ffffff?text=Pickleball'"
                                 class="court-thumb w-100" alt="Court Photo">
                        </div>
                        <div class="col-sm-7">
                            <div class="p-3 d-flex flex-column h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle"><?= htmlspecialchars($court['city']) ?></span>
                                    <span class="fw-bold text-success">₱<?= number_format($court['hourly_rate'], 2) ?>/hr</span>
                                </div>
                                <h6 class="fw-bold mb-1"><?= htmlspecialchars($court['court_name']) ?></h6>
                                <p class="text-muted small mb-1 fw-semibold"><?= htmlspecialchars($court['venue_name']) ?></p>
                                <p class="text-muted small mb-3"><?= htmlspecialchars($court['surface_type']) ?> • <?= htmlspecialchars($court['address']) ?></p>
                                <div class="mt-auto">
                                    <a href="book_court.php?court_id=<?= $court['court_id'] ?>" class="btn btn-emerald btn-sm w-100">Check Schedule & Reserve</a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
        <?php if ($count === 0): ?>
            <div class="col-12"><div class="alert alert-info">No pickleball courts matched your search.</div></div>
        <?php endif; ?>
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