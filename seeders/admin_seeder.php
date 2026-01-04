<?php
$conn = require_once('../config/database.php');

$name = 'admin';
$email    = 'admin@gmail.com';
$password_hash = password_hash('admin123', PASSWORD_DEFAULT);

/**
 * Check if admin already exists
 */
$check_sql = "SELECT COUNT(*) CNT FROM users WHERE email = :email";
$check_stmt = oci_parse($conn, $check_sql);
oci_bind_by_name($check_stmt, ":email", $email);
oci_execute($check_stmt);

$row = oci_fetch_assoc($check_stmt);
oci_free_statement($check_stmt);

if ($row && $row['CNT'] > 0) {
    echo "Admin user already exists.";
    oci_close($conn);
    exit;
}

/**
 * Insert admin user
 */

$insert_sql = "
    INSERT INTO users (name, email, password_hash, role)
    VALUES (:name, :email, :password_hash, 'admin')
";

$stmt = oci_parse($conn, $insert_sql);

oci_bind_by_name($stmt, ":name", $name);
oci_bind_by_name($stmt, ":email", $email);
oci_bind_by_name($stmt, ":password_hash", $password_hash);

if (oci_execute($stmt, OCI_NO_AUTO_COMMIT)) {
    oci_commit($conn);
    echo "Admin user created successfully.";
} else {
    $e = oci_error($stmt);
    oci_rollback($conn);
    echo "Error creating admin user: " . $e['message'];
}

oci_free_statement($stmt);
oci_close($conn);
