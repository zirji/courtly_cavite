<?php
require_once 'db.php';

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = ($_POST['role'] === 'manager') ? 'manager' : 'player';
    $dupr = $_POST['dupr_rating'];
    $city = $_POST['home_city'];
    $status = ($role === 'manager') ? 'pending' : 'active';

    $chk = sqlsrv_query($connect, "SELECT user_id FROM users WHERE email = ?", array($email));
    if (sqlsrv_fetch_array($chk, SQLSRV_FETCH_ASSOC)) {
        $error = "That email address is already registered.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (full_name, email, password_hash, role, account_status, dupr_rating, home_city)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $res = sqlsrv_query($connect, $sql, array($name, $email, $hash, $role, $status, $dupr, $city));
        if ($res === false) {
            die(print_r(sqlsrv_errors(), true));
        }
        header("Location: login.php?registered=" . urlencode($role));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register — Courtly Cavite</title>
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
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link text-dark" href="index.php">Courts</a></li>
                <li class="nav-item"><a class="nav-link text-dark" href="login.php">Login</a></li>
            </ul>
        </div>
    </div>
</nav>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card p-4">
                <h4 class="mb-1 fw-bold">Join Courtly Cavite</h4>
                <p class="text-muted small mb-3">Register as a Pickleball Player or Facility Owner.</p>
                <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Account Type</label>
                        <select name="role" id="roleSelect" class="form-select" onchange="toggleRoleNote()">
                            <option value="player">Player (Reserve courts & join Open Play)</option>
                            <option value="manager">Facility Manager / Club Owner (List courts & host Open Play)</option>
                        </select>
                        <div id="managerNote" class="form-text text-warning d-none">
                            Facility Manager accounts require quick Admin approval before listing courts.
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password</label>
                        <input type="password" name="password" class="form-control" minlength="6" required>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Cavite City</label>
                            <select name="home_city" class="form-select">
                                <option value="Bacoor">Bacoor</option>
                                <option value="Imus">Imus</option>
                                <option value="Dasmariñas">Dasmariñas</option>
                                <option value="General Trias">General Trias</option>
                                <option value="Tagaytay">Tagaytay</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">DUPR / Skill Level</label>
                            <select name="dupr_rating" class="form-select">
                                <option value="2.5 (Beginner)">2.5 (Beginner)</option>
                                <option value="3.0 - 3.5 (Intermediate)" selected>3.0 - 3.5 (Intermediate)</option>
                                <option value="4.0+ (Advanced)">4.0+ (Advanced)</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-emerald w-100">Create Account</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script>
function toggleRoleNote() {
    const isMgr = document.getElementById('roleSelect').value === 'manager';
    document.getElementById('managerNote').classList.toggle('d-none', !isMgr);
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>