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

// Prepare a statement to fetch all images from AdminDetails table
$query = "SELECT admin_image, aadhaar_image, office_bill_image FROM AdminDetails";
$result = $mysqli->query($query);

// Check if there are results
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Output the images
        if (!empty($row['admin_image'])) {
            echo '<img src="data:image/jpeg;base64,' . $row['admin_image'] . '" alt="Admin Image" style="max-width: 200px; max-height: 200px;"><br>';
        }
        if (!empty($row['aadhaar_image'])) {
            echo '<img src="data:image/jpeg;base64,' . $row['aadhaar_image'] . '" alt="Aadhaar Image" style="max-width: 200px; max-height: 200px;"><br>';
        }
        if (!empty($row['office_bill_image'])) {
            echo '<img src="data:image/jpeg;base64,' . $row['office_bill_image'] . '" alt="Office Bill Image" style="max-width: 200px; max-height: 200px;"><br>';
        }
    }
} else {
    echo "No images found in the AdminDetails table.";
}

// Free result set and close the connection
$result->free();
$mysqli->close();
?>
