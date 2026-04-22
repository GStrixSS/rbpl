<?php
require_once 'includes/config.php';

$username = 'admin';
$password = password_hash('admin123', PASSWORD_DEFAULT);

$query = "UPDATE users SET password = '$password' WHERE username = '$username'";

if (mysqli_query($conn, $query)) {
    echo "Password berhasil diupdate! Silakan login.";
} else {
    echo "Error: " . mysqli_error($conn);
}
?>