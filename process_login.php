<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database connection
$mysqli = new mysqli("localhost", "root", "", "aenamts");

// Check connection
if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

// Start session
session_start();

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get POST data
    $vuid = $_POST['vuid'] ?? '';
    $password = $_POST['password'] ?? '';

    // Prepare and execute query to check credentials
    $stmt = $mysqli->prepare("SELECT password FROM Login WHERE vuid = ?");
    if (!$stmt) {
        die("Prepare failed: " . $mysqli->error);
    }
    $stmt->bind_param("s", $vuid);
    $stmt->execute();
    $stmt->store_result();
    
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($storedPassword);
        $stmt->fetch();

        // Verify password
        if (hash_equals($storedPassword, $password)) {
            // Store vuid in session
            $_SESSION['vuid'] = $vuid;

            // Redirect to home.php
            header("Location: account.php");
            exit();
        } else {
            $error = "Invalid password.";
        }
    } else {
        $error = "Invalid VUID.";
    }
    $stmt->close();
}

// Close connection
$mysqli->close();

// Redirect back to signin page with error message
header("Location: signin.php?error=" . urlencode($error));
exit();
?>
