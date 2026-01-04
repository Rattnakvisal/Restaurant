<?php
session_start();
$conn = require_once('config/database.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: login.php");
    exit;
}

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if ($email === '' || $password === '') {
    header("Location: login.php?error=Please fill in all fields");
    exit;
}

/**
 * Fetch user by email
 */
$sql = "
    SELECT id, name, email, password_hash, role
    FROM users
    WHERE email = :email
";

$stmt = oci_parse($conn, $sql);
oci_bind_by_name($stmt, ":email", $email);
oci_execute($stmt);

$user = oci_fetch_assoc($stmt);
oci_free_statement($stmt);

if (!$user || !password_verify($password, $user['PASSWORD_HASH'])) {
    oci_close($conn);
    header("Location: login.php?error=Invalid email or password");
    exit;
}

/**
 * Login success → create session
 */
$_SESSION['user_id']    = $user['ID'];
$_SESSION['user_name']   = $user['NAME'];
$_SESSION['user_email'] = $user['EMAIL'];
$_SESSION['user_role']  = $user['ROLE'];

/**
 * Optional cookie (safe data only)
 */
setcookie(
    'user_name',
    $user['NAME'],
    time() + (86400 * 30),
    "/",
    "",
    false,
    true
);

oci_close($conn);

/**
 * Role-based redirect
 */
if (isset($user['ROLE']) && $user['ROLE'] === 'admin') {
    header("Location: admin/dashboard.php");
} else {
    header("Location: welcome.php");
}
exit;
