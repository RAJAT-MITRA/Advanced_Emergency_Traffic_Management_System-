<?php
session_start();
$status_msg = "";
if (isset($_SESSION['status_msg'])) {
    $status_msg = $_SESSION['status_msg'];
    unset($_SESSION['status_msg']); 
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | Register Node</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="index.css">
    <style>
        .auth-wrapper { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 100px 5%; }
        .auth-card { max-width: 700px; width: 100%; padding: 50px 40px; }
        .form-group { margin-bottom: 20px; text-align: left; }
        .form-label { display: block; font-size: 13px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; margin-bottom: 8px; letter-spacing: 0.5px; }
        .form-input { width: 100%; padding: 14px 16px; background: rgba(0, 0, 0, 0.3); border: 1px solid var(--glass-border); border-radius: 8px; color: var(--text-light); font-size: 15px; outline: none; transition: all 0.3s; }
        .form-input:focus { border-color: var(--neon-red); box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.15); }
        .alert { padding: 16px; border-radius: 8px; margin-bottom: 25px; font-size: 14px; text-align: left; }
        .alert.success { background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; color: #10b981; }
        .alert.error { background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #ef4444; }
        
        /* Custom File Upload Styling */
        input[type="file"]::file-selector-button {
            background: rgba(255, 255, 255, 0.1); border: 1px solid var(--glass-border); color: white;
            padding: 8px 16px; border-radius: 4px; cursor: pointer; margin-right: 15px; transition: 0.3s;
        }
        input[type="file"]::file-selector-button:hover { background: var(--neon-red); border-color: var(--neon-red); }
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
            <i class="fas fa-shield-alt" style="font-size: 40px; color: var(--neon-red); margin-bottom: 15px;"></i>
            <h2 style="font-size: 32px; margin-bottom: 10px;">Initialize Node Setup</h2>
            <p style="color: var(--text-muted); margin-bottom: 30px;">Register your agency to access the command grid.</p>
            
            <?php echo $status_msg; ?>

            <form action="signup_db.php" method="POST" enctype="multipart/form-data">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label class="form-label">Agency Name</label>
                        <input type="text" name="agency_name" class="form-input" required placeholder="e.g., NYPD 12th Precinct">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Service Category</label>
                        <select name="service_type" class="form-input" required style="appearance: none; cursor: pointer; background-color: rgba(0,0,0,0.5);">
                            <option value="" disabled selected style="color: #94a3b8;">Select Service Type...</option>
                            <option value="Emergency Medical Services (EMS)" style="color: black;">🚑 Emergency Medical (EMS)</option>
                            <option value="Law Enforcement" style="color: black;">🚓 Law Enforcement (Police)</option>
                            <option value="Fire Department" style="color: black;">🚒 Fire Department</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Primary Administrator Name</label>
                    <input type="text" name="admin_name" class="form-input" required placeholder="e.g., Captain John Doe">
                </div>

                <div class="form-group">
                    <label class="form-label">Official Command Email</label>
                    <input type="email" name="email" class="form-input" required placeholder="admin@agency.gov">
                </div>

                <div style="background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.1); padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Official Govt. ID Number</label>
                            <input type="text" name="official_id" class="form-input" required placeholder="Badge / ID Number">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Upload ID Picture (Verification)</label>
                            <input type="file" name="id_document" class="form-input" accept="image/*,.pdf" required style="padding: 10px;">
                        </div>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label class="form-label">Secure Password</label>
                        <input type="password" name="password" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-input" required>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Estimated Fleet Size</label>
                    <select name="fleet_size" class="form-input" required style="appearance: none; cursor: pointer; background-color: rgba(0,0,0,0.5);">
                        <option value="1-5 Vehicles" style="color: black;">1 - 5 Vehicles</option>
                        <option value="6-20 Vehicles" style="color: black;">6 - 20 Vehicles</option>
                        <option value="21+ Vehicles" style="color: black;">21+ Vehicles</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-danger" style="width: 100%; justify-content: center; margin-top: 10px; font-size: 16px;">
                    Establish Secure Link <i class="fas fa-lock"></i>
                </button>
            </form>
            
            <p style="margin-top: 25px; color: var(--text-muted); font-size: 14px;">
                Already integrated? <a href="signin.php" style="color: var(--neon-red); font-weight: 600;">System Login</a>
            </p>
        </div>
    </div>

</body>
</html>