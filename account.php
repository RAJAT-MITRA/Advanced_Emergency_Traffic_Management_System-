<?php
session_start(); // Start session

// Check if user is logged in
if (!isset($_SESSION['vuid'])) {
    echo "You are not logged in.";
    exit;
}

$vuid = $_SESSION['vuid']; // Retrieve the vuid from session

// Database connection
$mysqli = new mysqli("localhost", "root", "", "aenamts");

if ($mysqli->connect_error) {
    die("Connection failed: " . $mysqli->connect_error);
}

// If a new image is being uploaded
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['new_image'])) {
    // Check if file was uploaded without errors
    if ($_FILES['new_image']['error'] == 0) {
        $imageType = $_FILES['new_image']['type'];
        $imageSize = $_FILES['new_image']['size'];
        $imageTmpName = $_FILES['new_image']['tmp_name'];
        
        // Limit to certain image types (JPEG, PNG, etc.) and size (e.g., 5MB)
        $allowedTypes = ['image/jpeg', 'image/png'];
        if (in_array($imageType, $allowedTypes) && $imageSize <= 5 * 1024 * 1024) {
            // Read the image file as a base64-encoded string
            $imageData = base64_encode(file_get_contents($imageTmpName));

            // Update the admin image in the database
            $stmt = $mysqli->prepare("UPDATE AdminDetails SET admin_image = ? WHERE vuid = ?");
            $stmt->bind_param("ss", $imageData, $vuid);

            if ($stmt->execute()) {
                echo "Image updated successfully!<br>";
            } else {
                echo "Failed to update the image: " . $stmt->error;
            }

            $stmt->close();
        } else {
            echo "Invalid file type or size. Please upload a JPEG or PNG image under 5MB.";
        }
    } else {
        echo "Error uploading image.";
    }
}

// Fetch admin details using vuid from session
$stmt = $mysqli->prepare("SELECT admin_name, admin_image FROM AdminDetails WHERE vuid = ?");
$stmt->bind_param("s", $vuid);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $adminName = $row['admin_name'];
    $adminImage = $row['admin_image'];

    // Display admin details (with properly sized image)
    echo '
    <div class="profile-container">
        <div class="profile-header">
            <img class="profile-image" src="data:image/jpeg;base64,' . $adminImage . '" alt="Admin Image" />
            <h1 class="profile-name">' . htmlspecialchars($adminName) . '</h1>
        </div>
    ';
} else {
    echo "No admin found with the provided ID.";
}

// Form to upload new image
echo '
    <div class="upload-form">
        <form action="" method="POST" enctype="multipart/form-data">
            <label for="new_image">Upload new image:</label>
            <input type="file" name="new_image" id="new_image" accept="image/jpeg, image/png" required>
            <button type="submit">Update Image</button>
        </form>
    </div>
    </div>
';

// Close connections
$stmt->close();
$mysqli->close();
?>

<!-- CSS to style the page like a Facebook profile -->
<style>
    .profile-container {
        width: 50%;
        margin: 0 auto;
        text-align: center;
        font-family: Arial, sans-serif;
        background-color: #f0f2f5;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
    }

    .profile-header {
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .profile-image {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        object-fit: cover;
        border: 3px solid #1877f2;
    }

    .profile-name {
        margin-top: 15px;
        font-size: 24px;
        color: #1877f2;
    }

    .upload-form {
        margin-top: 20px;
    }

    .upload-form form {
        display: flex;
        flex-direction: column;
        align-items: center;
    }

    .upload-form input[type="file"] {
        margin-bottom: 10px;
    }

    .upload-form button {
        background-color: #1877f2;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 5px;
        cursor: pointer;
    }

    .upload-form button:hover {
        background-color: #145dbf;
    }
</style>
