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
        .auth-wrapper { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 120px 5% 60px 5%; }
        .auth-card { max-width: 850px; width: 100%; padding: 50px 50px; }
        
        .section-title-small { font-size: 14px; color: var(--neon-blue); text-transform: uppercase; letter-spacing: 1px; font-weight: 600; margin-bottom: 15px; margin-top: 25px; border-bottom: 1px solid rgba(14, 165, 233, 0.2); padding-bottom: 8px; text-align: left; }
        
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
            padding: 8px 16px; border-radius: 4px; cursor: pointer; margin-right: 15px; transition: 0.3s; font-family: 'Poppins', sans-serif; font-size: 13px;
        }
        input[type="file"]::file-selector-button:hover { background: var(--neon-blue); border-color: var(--neon-blue); }
        
        .verification-box { background: rgba(255,255,255,0.02); border: 1px dashed rgba(255,255,255,0.15); padding: 20px; border-radius: 12px; margin-bottom: 20px; transition: 0.3s; }
        .verification-box:hover { border-color: var(--neon-red); background: rgba(239, 68, 68, 0.02); }

        .checkbox-group { display: flex; align-items: flex-start; gap: 10px; text-align: left; margin-top: 25px; margin-bottom: 20px; }
        .checkbox-group input[type="checkbox"] { margin-top: 4px; cursor: pointer; width: 16px; height: 16px; accent-color: var(--neon-red); }
        .checkbox-group label { font-size: 13px; color: var(--text-muted); cursor: pointer; line-height: 1.5; }
        .checkbox-group label a { color: var(--neon-blue); text-decoration: none; }
        .checkbox-group label a:hover { text-decoration: underline; }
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
            <p style="color: var(--text-muted); margin-bottom: 20px;">Register your agency to access the command grid and telemetry networks.</p>
            
            <?php echo $status_msg; ?>

            <form action="signup_db.php" method="POST" enctype="multipart/form-data">
                
                <div class="section-title-small"><i class="fas fa-building" style="margin-right: 8px;"></i> Agency Parameters</div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label class="form-label">Agency / Authority Name</label>
                        <input type="text" name="agency_name" class="form-control form-input" required placeholder="e.g., NYPD 12th Precinct">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Service Category</label>
                        <select name="service_type" class="form-input" required style="appearance: none; cursor: pointer; background-color: #0b1320;">
                            <option value="" disabled selected style="color: #94a3b8;">Select Service Type...</option>
                            <option value="Emergency Medical Services (EMS)">🚑 Emergency Medical (EMS)</option>
                            <option value="Law Enforcement">🚓 Law Enforcement (Police)</option>
                            <option value="Fire Department">🚒 Fire Department</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Operating Region / HQ City</label>
                        <input type="text" name="hq_address" class="form-input" required placeholder="e.g., Kalyani, West Bengal">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Official Agency Logo</label>
                        <input type="file" name="agency_logo" class="form-input" accept="image/jpeg, image/png" style="padding: 10px;">
                    </div>
                </div>

                <div class="section-title-small"><i class="fas fa-user-tie" style="margin-right: 8px;"></i> Administrator Profile</div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label class="form-label">Primary Administrator Name</label>
                        <input type="text" name="admin_name" class="form-input" required placeholder="e.g., Captain John Doe">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Contact Number (+91)</label>
                        <input type="tel" name="admin_phone" class="form-input" required placeholder="10-digit mobile number" pattern="[0-9]{10}">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Official Command Email</label>
                        <input type="email" name="email" class="form-input" required placeholder="admin@agency.gov">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Estimated Fleet Size</label>
                        <select name="fleet_size" class="form-input" required style="appearance: none; cursor: pointer; background-color: #0b1320;">
                            <option value="1-5 Vehicles">1 - 5 Vehicles</option>
                            <option value="6-20 Vehicles">6 - 20 Vehicles</option>
                            <option value="21+ Vehicles">21+ Vehicles</option>
                        </select>
                    </div>
                </div>

                <div class="section-title-small" style="color: var(--neon-red); border-color: rgba(239, 68, 68, 0.2);"><i class="fas fa-id-card" style="margin-right: 8px;"></i> Identity Verification</div>
                <div class="verification-box">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Official Govt. ID / Badge Number</label>
                            <input type="text" name="official_id" class="form-input" required placeholder="Enter ID Number">
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Upload Scanned ID (PDF/IMG)</label>
                            <input type="file" name="id_document" class="form-input" accept="image/*,.pdf" required style="padding: 10px;">
                        </div>
                    </div>
                </div>

                <div class="section-title-small"><i class="fas fa-lock" style="margin-right: 8px;"></i> Access Credentials</div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div class="form-group">
                        <label class="form-label">Secure Password</label>
                        <input type="password" name="password" class="form-input" required placeholder="Minimum 8 characters">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" class="form-input" required placeholder="Retype password">
                    </div>
                </div>

                <div class="checkbox-group">
                    <input type="checkbox" id="terms" name="terms" required>
                    <label for="terms">I certify that the information provided is accurate and I agree to the <a href="#">AETMS Network Terms of Service</a> and <a href="#">Data Privacy Policy</a> regarding live telemetry tracking.</label>
                </div>

                <button type="submit" class="btn btn-danger" style="width: 100%; justify-content: center; margin-top: 10px; font-size: 16px; padding: 16px;">
                    Establish Secure Link <i class="fas fa-satellite-dish" style="margin-left: 8px;"></i>
                </button>
            </form>
            
            <p style="margin-top: 30px; color: var(--text-muted); font-size: 14px;">
                Already integrated? <a href="signin.php" style="color: var(--neon-red); font-weight: 600; text-decoration: none;">System Login &rarr;</a>
            </p>
        </div>
    </div>

</body>
</html>