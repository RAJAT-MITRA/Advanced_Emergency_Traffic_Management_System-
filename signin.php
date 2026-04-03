<?php
session_start();
$status_msg = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = htmlspecialchars($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $mysqli = new mysqli("localhost", "root", "", "aenamts");
    
    if (!$mysqli->connect_error) {
        // UPDATED: Now selecting service_type AND agency_logo_path
        $stmt = $mysqli->prepare("SELECT id, agency_name, service_type, agency_logo_path, password_hash FROM Users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            // UPDATED: Binding the new logo variable
            $stmt->bind_result($id, $agency_name, $service_type, $agency_logo_path, $password_hash);
            $stmt->fetch();
            
            if (password_verify($password, $password_hash)) {
                // Storing all necessary data in the session
                $_SESSION['user_id'] = $id;
                $_SESSION['agency_name'] = $agency_name;
                $_SESSION['service_type'] = $service_type;
                
                // Restore the logo from the database into the session!
                if (!empty($agency_logo_path)) {
                    $_SESSION['agency_logo'] = $agency_logo_path;
                }
                
                header("Location: dashboard.php");
                exit();
            } else {
                $status_msg = "<div class='alert error'><i class='fas fa-shield-alt'></i> Invalid credentials. Access denied.</div>";
            }
        } else {
            $status_msg = "<div class='alert error'><i class='fas fa-user-times'></i> No registered node found with this email.</div>";
        }
        $stmt->close();
        $mysqli->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | System Login</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="index.css">
    <style>
        .auth-wrapper { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 40px 5%; }
        .auth-card { max-width: 480px; width: 100%; padding: 50px 40px; }
        .form-group { margin-bottom: 24px; text-align: left; }
        .form-label { display: block; font-size: 13px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; margin-bottom: 8px; letter-spacing: 0.5px; }
        .form-input { width: 100%; padding: 14px 16px; background: rgba(0, 0, 0, 0.3); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--text-light); font-size: 15px; outline: none; transition: all 0.3s; }
        .form-input:focus { border-color: var(--neon-blue); box-shadow: 0 0 0 3px rgba(14, 165, 233, 0.15); }
        .alert { padding: 16px; border-radius: 8px; margin-bottom: 25px; font-size: 14px; text-align: left; }
        .alert.error { background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #ef4444; }
    </style>
</head>
<body>

    <div class="ambient-bg">
        <div class="orb orb-1"></div>
        <div class="orb orb-2"></div>
        <div class="orb orb-3"></div>
    </div>

    <nav class="navbar" style="position: absolute; width: 100%; background: transparent; border: none; box-shadow: none; backdrop-filter: none;">
        <div class="logo">
            <img src="images/Aetms.png" alt="AETMS Logo" style="height: 45px; width: auto; object-fit: contain;"> 
            AETMS
        </div>
        <a href="gateway.php" class="btn btn-outline" style="border-radius: 50px;"><i class="fas fa-arrow-left"></i> Back to Gateway</a>
    </nav>

    <div class="auth-wrapper">
        <div class="glass-card auth-card reveal active" style="text-align: center;">
            <i class="fas fa-fingerprint" style="font-size: 45px; color: var(--neon-blue); margin-bottom: 15px; text-shadow: 0 0 20px var(--blue-glow);"></i>
            <h2 style="font-size: 32px; margin-bottom: 10px;">System Authorization</h2>
            <p style="color: var(--text-muted); margin-bottom: 35px;">Enter your credentials to access the command dashboard.</p>
            
            <?php echo $status_msg; ?>

            <form action="signin.php" method="POST">
                <div class="form-group">
                    <label class="form-label">Command Email</label>
                    <input type="email" name="email" class="form-input" required placeholder="admin@hospital.org">
                </div>
                
                <div class="form-group">
                    <label class="form-label" style="display: flex; justify-content: space-between;">
                        <span>Clearance Password</span>
                        <a href="#" style="color: var(--neon-blue); text-transform: none; font-weight: 400;">Forgot Password?</a>
                    </label>
                    <input type="password" name="password" class="form-input" required>
                </div>

                <button type="submit" class="btn btn-outline" style="width: 100%; justify-content: center; margin-top: 10px; font-size: 16px; border-color: var(--neon-blue); color: var(--neon-blue);">
                    Authenticate Identity <i class="fas fa-sign-in-alt"></i>
                </button>
            </form>
            
            <p style="margin-top: 25px; color: var(--text-muted); font-size: 14px;">
                Fleet not registered? <a href="signup.php" style="color: var(--neon-blue); font-weight: 600;">Initialize Setup</a>
            </p>
        </div>
    </div>

</body>
</html>