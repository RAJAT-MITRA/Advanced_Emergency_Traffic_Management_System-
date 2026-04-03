<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Grab all form data
    $agency_name = htmlspecialchars($_POST['agency_name'] ?? '');
    $admin_name = htmlspecialchars($_POST['admin_name'] ?? '');
    $service_type = htmlspecialchars($_POST['service_type'] ?? '');
    $official_id = htmlspecialchars($_POST['official_id'] ?? '');
    $email = htmlspecialchars($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $fleet_size = htmlspecialchars($_POST['fleet_size'] ?? '');

    // 1. Check Passwords
    if ($password !== $confirm_password) {
        $_SESSION['status_msg'] = "<div class='alert error'><i class='fas fa-exclamation-triangle'></i> Passwords do not match.</div>";
        header("Location: signup.php");
        exit();
    } 
    
    // 2. Handle File Uploads
    $upload_dir = 'uploads/';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }

    // A. Handle Official ID Document
    $file_name = $_FILES['id_document']['name'];
    $file_tmp = $_FILES['id_document']['tmp_name'];
    $unique_file_name = time() . "_" . basename($file_name);
    $target_file = $upload_dir . $unique_file_name;

    if (!move_uploaded_file($file_tmp, $target_file)) {
        $_SESSION['status_msg'] = "<div class='alert error'><i class='fas fa-file-excel'></i> Failed to upload Official ID document.</div>";
        header("Location: signup.php");
        exit();
    }

    // B. Handle Agency Logo Upload
    $logo_path = NULL;
    if (isset($_FILES['agency_logo']) && $_FILES['agency_logo']['error'] == 0) {
        $logo_name = time() . "_logo_" . basename($_FILES['agency_logo']['name']);
        $logo_target = $upload_dir . $logo_name;
        if (move_uploaded_file($_FILES['agency_logo']['tmp_name'], $logo_target)) {
            $logo_path = $logo_target;
        }
    }

    // 3. Connect to Database
    $mysqli = new mysqli("localhost", "root", "", "aenamts");
    
    if ($mysqli->connect_error) {
        $_SESSION['status_msg'] = "<div class='alert error'><i class='fas fa-times-circle'></i> Database Connection Failed: " . $mysqli->connect_error . "</div>";
        header("Location: signup.php");
        exit();
    }

    // 4. Check if email exists
    $check_stmt = $mysqli->prepare("SELECT id FROM Users WHERE email = ?");
    if ($check_stmt === false) {
        $_SESSION['status_msg'] = "<div class='alert error'><i class='fas fa-database'></i> Database Error: Did you run the updated SQL code?</div>";
        header("Location: signup.php");
        exit();
    }

    $check_stmt->bind_param("s", $email);
    $check_stmt->execute();
    $check_stmt->store_result();
    
    if ($check_stmt->num_rows > 0) {
        $_SESSION['status_msg'] = "<div class='alert error'><i class='fas fa-exclamation-triangle'></i> Email is already registered. Please login.</div>";
    } else {
        // Securely hash the password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // 5. Insert new user WITH the new logo field
        $stmt = $mysqli->prepare("INSERT INTO Users (agency_name, admin_name, service_type, email, password_hash, fleet_size, official_id, id_document_path, agency_logo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt) {
            $stmt->bind_param("sssssssss", $agency_name, $admin_name, $service_type, $email, $hashed_password, $fleet_size, $official_id, $target_file, $logo_path);
            if ($stmt->execute()) {
                $_SESSION['status_msg'] = "<div class='alert success'><i class='fas fa-check-circle'></i> <strong>Node Registered Successfully.</strong> You can now proceed to login.</div>";
            } else {
                $_SESSION['status_msg'] = "<div class='alert error'><i class='fas fa-times-circle'></i> Registration failed: " . $stmt->error . "</div>";
            }
            $stmt->close();
        } else {
            $_SESSION['status_msg'] = "<div class='alert error'><i class='fas fa-database'></i> Insert Error: " . $mysqli->error . "</div>";
        }
    }
    
    $check_stmt->close();
    $mysqli->close();
    
    header("Location: signup.php");
    exit();

} else {
    echo "This file only accepts POST requests.";
    exit();
}
?>