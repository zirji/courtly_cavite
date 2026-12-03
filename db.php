<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$serverName = "DESKTOP-1UE8CLT\SQLEXPRESS";
$connectionOptions = array(
    "Database" => "courtly_cavite",
    "ReturnDatesAsStrings" => true,
    "CharacterSet" => "UTF-8"
);

$connect = sqlsrv_connect($serverName, $connectionOptions);

if ($connect === false) {
    die(print_r(sqlsrv_errors(), true));
}

function generateRef($prefix) {
    return $prefix . '-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}
?>