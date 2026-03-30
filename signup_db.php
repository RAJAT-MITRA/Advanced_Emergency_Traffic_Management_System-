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

// Function to handle file uploads
function getFileContents($fileKey) {
    if (isset($_FILES[$fileKey]) && $_FILES[$fileKey]['error'] === UPLOAD_ERR_OK) {
        return file_get_contents($_FILES[$fileKey]['tmp_name']);
    }
    return null;
}

// Function to check file upload errors
function checkFileUploadError($fileKey) {
    if (isset($_FILES[$fileKey]['error']) && $_FILES[$fileKey]['error'] !== UPLOAD_ERR_OK) {
        echo "File upload error for $fileKey: " . $_FILES[$fileKey]['error'] . "<br>";
    }
}

// Check if files are uploaded
$files = ['adminImage', 'aadhaarImage', 'officeBillImage', 'driverImage', 'addressProofImage', 'vehiclePicture'];
foreach ($files as $file) {
    checkFileUploadError($file);
}

// Check if POST data is set
$adminName = $_POST['adminName'] ?? '';
$serviceRequired = $_POST['serviceRequired'] ?? '';
$position = $_POST['position'] ?? '';
$aadhaarNumber = $_POST['aadhaarNumber'] ?? '';
$officeName = $_POST['officeName'] ?? '';
$address = $_POST['address'] ?? '';
$officeNumber = $_POST['officeNumber'] ?? '';
$officeEmail = $_POST['officeEmail'] ?? '';

$adminImage = base64_encode(getFileContents('adminImage'));
$aadhaarImage = base64_encode(getFileContents('aadhaarImage'));
$officeBillImage = base64_encode(getFileContents('officeBillImage'));

// Generate a unique ID
$uniqueId = 'UID' . strtoupper(bin2hex(random_bytes(4))); // e.g., UID1A2B3C4D

// Begin transaction
$transaction_active = false;
try {
    $mysqli->begin_transaction();
    $transaction_active = true;

    // Admin details insertion
    $stmt = $mysqli->prepare("INSERT INTO AdminDetails (vuid, admin_name, service_required, position, aadhaar_number, office_company_ngo_name, address, office_number, office_email, admin_image, aadhaar_image, office_bill_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $mysqli->error);
    }
    $stmt->bind_param("ssssssssssss", $uniqueId, $adminName, $serviceRequired, $position, $aadhaarNumber, $officeName, $address, $officeNumber, $officeEmail, $adminImage, $aadhaarImage, $officeBillImage);
    if (!$stmt->execute()) {
        throw new Exception("AdminDetails insertion failed: " . $stmt->error);
    }
    $stmt->close();

    // Driver details insertion
    $driverName = $_POST['driverName'] ?? '';
    $driverAadhaarNumber = $_POST['driverAadhaarNumber'] ?? '';
    $driverAddress = $_POST['driverAddress'] ?? '';
    $addressProof = $_POST['addressProof'] ?? '';
    $addressProofId = $_POST['addressProofNumber'] ?? '';
    $drivingLicenseNumber = $_POST['drivingLicenseNumber'] ?? '';
    $driverImage = base64_encode(getFileContents('driverImage'));
    $addressProofImage = base64_encode(getFileContents('addressProofImage'));

    $stmt = $mysqli->prepare("INSERT INTO DriverDetails (vuid, driver_name, driver_aadhaar_number, address, address_proof, address_proof_id, driving_license_number, driver_image, address_proof_image) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $mysqli->error);
    }
    $stmt->bind_param("sssssssss", $uniqueId, $driverName, $driverAadhaarNumber, $driverAddress, $addressProof, $addressProofId, $drivingLicenseNumber, $driverImage, $addressProofImage);
    if (!$stmt->execute()) {
        throw new Exception("DriverDetails insertion failed: " . $stmt->error);
    }
    $stmt->close();

    // Vehicle details insertion
    $brandName = $_POST['brandName'] ?? '';
    $modelNameNumber = $_POST['modelNameNumber'] ?? '';
    $vehicleRegisteredNo = $_POST['vehicleRegisteredNo'] ?? '';
    $vehiclePicture = base64_encode(getFileContents('vehiclePicture'));

    $stmt = $mysqli->prepare("INSERT INTO VehicleDetails (vuid, brand_name, model_name_number, vehicle_registered_no, vehicle_picture) VALUES (?, ?, ?, ?, ?)");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $mysqli->error);
    }
    $stmt->bind_param("sssss", $uniqueId, $brandName, $modelNameNumber, $vehicleRegisteredNo, $vehiclePicture);
    if (!$stmt->execute()) {
        throw new Exception("VehicleDetails insertion failed: " . $stmt->error);
    }
    $stmt->close();

    // Form submission insertion
    $stmt = $mysqli->prepare("INSERT INTO FormSubmission (vuid) VALUES (?)");
    if (!$stmt) {
        throw new Exception("Prepare failed: " . $mysqli->error);
    }
    $stmt->bind_param("s", $uniqueId);
    if (!$stmt->execute()) {
        throw new Exception("FormSubmission insertion failed: " . $stmt->error);
    }
    $stmt->close();

    // Store unique ID and password in Login table
    $password = bin2hex(random_bytes(4)); // Generate a random 8-character password

    $stmt = $mysqli->prepare("INSERT INTO Login (vuid, password) VALUES (?, ?)");
    if (!$stmt) {
        throw new Exception("Prepare failed for Login table: " . $mysqli->error);
    }
    $stmt->bind_param("ss", $uniqueId, $password);
    if (!$stmt->execute()) {
        throw new Exception("Login insertion failed: " . $stmt->error);
    }
    $stmt->close();

    // Commit transaction
    $mysqli->commit();
    $transaction_active = false;

    echo "<h2>Registration Successful!</h2>";
    echo "<p>Your unique ID: <strong>$uniqueId</strong></p>";
    echo "<p>Your password: <strong>$password</strong></p>";
    echo "<p>Please take a screenshot of this information. You will need it to log in.</p>";
    echo "<a href='account.php?vuid=$uniqueId'>View Admin Details</a>";

} catch (Exception $e) {
    // Handle rollback
    if ($transaction_active) {
        try {
            $mysqli->rollback();
        } catch (Exception $rollbackException) {
            // Log the rollback error or handle it as needed
            error_log("Failed to rollback transaction: " . $rollbackException->getMessage());
        }
    }
    echo "Failed: " . $e->getMessage();
}

// Close connection
$mysqli->close();
?>
