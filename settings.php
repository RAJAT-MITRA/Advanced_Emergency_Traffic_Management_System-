<?php
// Prevent caching for instant updates
ob_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

session_start();
if (!isset($_SESSION['user_id'])) { header("Location: gateway.php"); exit(); }

// ---------------------------------------------------------
// CLEAR CACHE LOGIC
// ---------------------------------------------------------
if (isset($_GET['action']) && $_GET['action'] === 'clear_cache') {
    $saved_user = $_SESSION['user_id'];
    $saved_agency = $_SESSION['agency_name'] ?? 'Unknown Agency';
    $saved_service = $_SESSION['service_type'] ?? 'Emergency Medical Services (EMS)';
    $saved_logo = $_SESSION['agency_logo'] ?? null;

    // Nuke the session
    session_unset(); 
    
    // Restore login state
    $_SESSION['user_id'] = $saved_user;
    $_SESSION['agency_name'] = $saved_agency;
    $_SESSION['service_type'] = $saved_service;
    if ($saved_logo) $_SESSION['agency_logo'] = $saved_logo;
    
    $_SESSION['flash_msg'] = "System Cache Cleared. History Reset to Default.";
    header("Location: settings.php");
    exit();
}

// ---------------------------------------------------------
// IMAGE FOLDER LOGIC & DATABASE PERSISTENCE
// ---------------------------------------------------------
$upload_dir = 'uploads/';
if (!is_dir($upload_dir)) { mkdir($upload_dir, 0755, true); }

// Handle Form Submissions & Updates
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        
        // 1. UPDATE PROFILE & LOGO
        if ($_POST['action'] === 'update_profile') {
            if (!empty($_POST['agency_name'])) $_SESSION['agency_name'] = htmlspecialchars($_POST['agency_name']);
            $_SESSION['admin_email'] = htmlspecialchars($_POST['admin_email'] ?? '');
            $_SESSION['admin_phone'] = htmlspecialchars($_POST['admin_phone'] ?? '');
            $_SESSION['hq_address'] = htmlspecialchars($_POST['hq_address'] ?? '');

            // Handle Profile/Logo Upload safely to a folder
            $new_logo_path = $_SESSION['agency_logo'] ?? null; // Keep old logo if no new one is uploaded
            
            if (isset($_FILES['org_logo']) && $_FILES['org_logo']['error'] == 0) {
                $filename = 'saved_logo_' . time() . '.' . pathinfo($_FILES['org_logo']['name'], PATHINFO_EXTENSION);
                $target_path = $upload_dir . $filename;
                
                if (move_uploaded_file($_FILES['org_logo']['tmp_name'], $target_path)) {
                    $new_logo_path = $target_path;
                    $_SESSION['agency_logo'] = $target_path; // Update Session
                }
            }

            // === PERMANENT DATABASE SAVE ===
            $mysqli = new mysqli("localhost", "root", "", "aenamts");
            if (!$mysqli->connect_error && isset($_SESSION['user_id'])) {
                $stmt = $mysqli->prepare("UPDATE Users SET agency_name = ?, agency_logo_path = ? WHERE id = ?");
                if ($stmt) {
                    $stmt->bind_param("ssi", $_SESSION['agency_name'], $new_logo_path, $_SESSION['user_id']);
                    $stmt->execute();
                    $stmt->close();
                }
            }

            $_SESSION['flash_msg'] = "Organization Profile & Logo saved permanently.";
        }
        
        // 2. OTHER SETTINGS
        elseif ($_POST['action'] === 'update_security') {
            $_SESSION['flash_msg'] = "Security settings updated successfully.";
        }
        elseif ($_POST['action'] === 'update_prefs') {
            $_SESSION['flash_msg'] = "System preferences saved.";
        }
        elseif ($_POST['action'] === 'update_api') {
            $_SESSION['flash_msg'] = "API Integrations synchronized.";
        }
        
        header("Location: settings.php");
        exit();
    }
}

// Variables for display
$agency_name = $_SESSION['agency_name'] ?? 'Unknown Agency';
$service_type = $_SESSION['service_type'] ?? 'Emergency Medical Services (EMS)';
$admin_email = $_SESSION['admin_email'] ?? 'admin@aetms.gov.in';
$admin_phone = $_SESSION['admin_phone'] ?? '+91 98765 43210';
$hq_address = $_SESSION['hq_address'] ?? 'Kalyani Command Center, Block A, West Bengal';

$flash_msg = $_SESSION['flash_msg'] ?? '';
unset($_SESSION['flash_msg']); // Clear after reading

// Dynamic UI Logic
if (strpos($service_type, 'Law Enforcement') !== false) {
    $ui_icon_main = 'fa-shield-halved';
    $ui_icon_fleet = 'fa-car-side';
    $ui_color = 'var(--neon-blue)';
    $ui_hex = '#0ea5e9'; 
} elseif (strpos($service_type, 'Fire') !== false) {
    $ui_icon_main = 'fa-fire-extinguisher';
    $ui_icon_fleet = 'fa-truck-fast';
    $ui_color = '#f59e0b'; 
    $ui_hex = '#f59e0b'; 
} else {
    $ui_icon_main = 'fa-truck-medical';
    $ui_icon_fleet = 'fa-ambulance';
    $ui_color = 'var(--neon-red)';
    $ui_hex = '#ef4444'; 
}

// Determine Avatar Display
$ui_avatar_text = substr($agency_name, 0, 2);
$has_custom_logo = isset($_SESSION['agency_logo']) && file_exists($_SESSION['agency_logo']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | System Settings</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        :root {
            --bg-base: #03060a;
            --bg-surface: #0b1320;
            --bg-panel: rgba(15, 23, 42, 0.7);
            --neon-red: #ef4444;       
            --neon-blue: #0ea5e9;      
            --warning-yellow: #f59e0b; 
            --success-green: #10b981; 
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-color: rgba(255, 255, 255, 0.08);
            --agency-color: <?php echo $ui_hex; ?>;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }

        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: var(--bg-base); }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--agency-color); }

        body {
            background-color: var(--bg-base);
            color: var(--text-main);
            display: flex;
            height: 100vh;
            overflow: hidden;
            background-image: 
                radial-gradient(circle at 15% 30%, rgba(14, 165, 233, 0.03), transparent 30%),
                radial-gradient(circle at 85% 30%, rgba(239, 68, 68, 0.03), transparent 30%);
        }

        .sidebar { width: 280px; background-color: var(--bg-surface); border-right: 1px solid var(--border-color); display: flex; flex-direction: column; padding: 24px; z-index: 10; }
        .brand { font-size: 24px; font-weight: 700; display: flex; align-items: center; gap: 12px; color: var(--text-main); margin-bottom: 40px; text-decoration: none; }
        .nav-menu { list-style: none; flex: 1; }
        .nav-item { margin-bottom: 8px; }
        .nav-link { display: flex; align-items: center; gap: 15px; padding: 14px 20px; color: var(--text-muted); text-decoration: none; border-radius: 8px; transition: 0.3s; border-left: 3px solid transparent; }
        .nav-link.active { background-color: rgba(<?php echo hexdec(substr($ui_hex, 1, 2)); ?>, <?php echo hexdec(substr($ui_hex, 3, 2)); ?>, <?php echo hexdec(substr($ui_hex, 5, 2)); ?>, 0.1); color: var(--agency-color); border-left: 3px solid var(--agency-color); }
        .nav-link:hover:not(.active) { background-color: rgba(255,255,255,0.05); color: var(--text-main); border-left: 3px solid var(--success-green); }
        .logout-btn { color: var(--neon-red); background: rgba(239, 68, 68, 0.05); }
        .logout-btn:hover { background: rgba(239, 68, 68, 0.1); color: var(--neon-red); border-left: 3px solid var(--neon-red); }

        .main-content { flex: 1; display: flex; flex-direction: column; overflow-y: auto; position: relative; }
        .top-header { height: 80px; padding: 0 40px; display: flex; justify-content: space-between; align-items: center; background: rgba(11, 19, 32, 0.8); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.05); position: sticky; top: 0; z-index: 50; }
        .org-profile { display: flex; align-items: center; gap: 15px; }
        .org-avatar { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 16px; color: #fff; background: var(--agency-color); object-fit: cover; }

        .flash-alert { background: rgba(16, 185, 129, 0.15); border: 1px solid var(--success-green); color: var(--success-green); padding: 12px 20px; border-radius: 8px; margin: 20px 40px 0 40px; display: flex; align-items: center; gap: 10px; font-weight: 500; font-size: 14px; animation: fadeOut 5s forwards; }
        @keyframes fadeOut { 0% { opacity: 1; } 80% { opacity: 1; } 100% { opacity: 0; display: none; } }

        .dashboard-container { padding: 30px 40px; display: flex; flex-direction: column; gap: 24px; }
        .section-header h2 { font-size: 28px; font-weight: 600; margin-bottom: 5px; }
        .section-header p { color: var(--text-muted); font-size: 14px; }

        .settings-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; align-items: start; }
        .panel { background: var(--bg-panel); border: 1px solid var(--border-color); border-radius: 16px; padding: 24px; backdrop-filter: blur(10px); }
        .panel-title { font-size: 16px; font-weight: 600; text-transform: uppercase; color: #fff; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;}

        .form-group { display: flex; flex-direction: column; gap: 8px; margin-bottom: 15px; }
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .form-label { font-size: 12px; color: var(--text-muted); font-weight: 500; text-transform: uppercase; }
        .form-control { background: rgba(0,0,0,0.3); border: 1px solid var(--border-color); padding: 12px 15px; border-radius: 8px; color: #fff; font-size: 14px; outline: none; transition: 0.3s; width: 100%; }
        .form-control:focus { border-color: var(--agency-color); box-shadow: 0 0 0 3px rgba(<?php echo hexdec(substr($ui_hex, 1, 2)); ?>, <?php echo hexdec(substr($ui_hex, 3, 2)); ?>, <?php echo hexdec(substr($ui_hex, 5, 2)); ?>, 0.1); }
        .form-control:disabled, .form-control[readonly] { background: rgba(255,255,255,0.02); color: var(--text-muted); cursor: not-allowed; }

        .btn-submit { background: var(--agency-color); color: #fff; border: none; padding: 12px 20px; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; transition: 0.3s; display: inline-flex; align-items: center; justify-content: center; gap: 8px; text-decoration: none;}
        .btn-submit:hover { filter: brightness(1.2); transform: translateY(-2px); }

        .profile-upload-wrapper { display: flex; align-items: center; gap: 20px; margin-bottom: 20px; }
        .profile-img-preview { width: 80px; height: 80px; border-radius: 50%; background: var(--agency-color); display: flex; align-items: center; justify-content: center; font-size: 28px; font-weight: bold; color: #fff; border: 2px solid var(--border-color); object-fit: cover; position: relative; overflow: hidden; }
        .upload-btn-wrapper { position: relative; overflow: hidden; display: inline-block; cursor: pointer; }
        .upload-btn-wrapper input[type=file] { font-size: 100px; position: absolute; left: 0; top: 0; opacity: 0; cursor: pointer; height: 100%; }
        .upload-btn-ui { background: rgba(255,255,255,0.05); border: 1px solid var(--border-color); color: var(--text-main); padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 500; transition: 0.3s; }
        .upload-btn-wrapper:hover .upload-btn-ui { background: rgba(255,255,255,0.1); border-color: var(--agency-color); }

        .switch-group { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-bottom: 1px solid rgba(255,255,255,0.03); }
        .switch-label { font-size: 14px; color: var(--text-main); display: flex; flex-direction: column; }
        .switch-sub { font-size: 11px; color: var(--text-muted); margin-top: 3px; }
        
        .switch { position: relative; display: inline-block; width: 44px; height: 24px; }
        .switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: rgba(255,255,255,0.1); transition: .4s; border-radius: 34px; }
        .slider:before { position: absolute; content: ""; height: 18px; width: 18px; left: 3px; bottom: 3px; background-color: #94a3b8; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: var(--success-green); }
        input:checked + .slider:before { transform: translateX(20px); background-color: #fff; }

        .maintenance-box { background: rgba(239, 68, 68, 0.05); border: 1px solid rgba(239, 68, 68, 0.2); padding: 20px; border-radius: 12px; margin-top: 15px; }

    </style>
</head>
<body>

    <aside class="sidebar">
        <a href="dashboard.php" class="brand"><i class="logo"><img src="images/Aetms.png" alt="AETMS Logo" style="height: 45px; width: auto; object-fit: contain;"></i> AETMS</a>
        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="fas fa-border-all"></i> Command Center</a></li>
            <li class="nav-item"><a href="dispatch.php" class="nav-link"><i class="fas fa-headset"></i> Dispatch Console</a></li>
            <li class="nav-item"><a href="fleet_management.php" class="nav-link"><i class="fas <?php echo $ui_icon_fleet; ?>"></i> Fleet Management</a></li>
            <li class="nav-item"><a href="live_tracking.php" class="nav-link"><i class="fas fa-map-location-dot"></i> Live Tracking</a></li>
            <li class="nav-item"><a href="analytics.php" class="nav-link"><i class="fas fa-chart-line"></i> Analytics & Logs</a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link active"><i class="fas fa-cog"></i> System Settings</a></li>
            <li class="nav-item" style="margin-top: auto; padding-top: 40px;"><a href="logout.php" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Terminate Session</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div style="color: var(--text-muted); font-size: 14px;"><i class="fas fa-cog" style="margin-right: 10px;"></i> Configuration Menu</div>
            <div class="org-profile">
                <div class="org-info" style="text-align: right;">
                    <h4 style="color: #fff;"><?php echo htmlspecialchars($agency_name); ?></h4>
                    <span style="color: <?php echo $ui_color; ?>;"><?php echo htmlspecialchars($service_type); ?></span>
                </div>
                <?php if ($has_custom_logo): ?>
                    <img src="<?php echo $_SESSION['agency_logo']; ?>" class="org-avatar" alt="Agency Logo">
                <?php else: ?>
                    <div class="org-avatar" style="text-transform: uppercase;"><?php echo htmlspecialchars($ui_avatar_text); ?></div>
                <?php endif; ?>
            </div>
        </header>

        <?php if($flash_msg): ?>
        <div class="flash-alert"><i class="fas fa-check-circle"></i> <?php echo $flash_msg; ?></div>
        <?php endif; ?>

        <div class="dashboard-container">
            <div class="section-header">
                <h2>System Preferences</h2>
                <p>Configure organizational details, operational parameters, and integrations.</p>
            </div>

            <div class="settings-grid">
                
                <div style="display: flex; flex-direction: column; gap: 24px;">
                    
                    <div class="panel">
                        <div class="panel-title" style="color: <?php echo $ui_color; ?>;"><i class="fas fa-building"></i> Organization Profile</div>
                        
                        <form action="settings.php" method="POST" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="update_profile">
                            
                            <div class="profile-upload-wrapper">
                                <?php if ($has_custom_logo): ?>
                                    <img src="<?php echo $_SESSION['agency_logo']; ?>" class="profile-img-preview" id="imgPreview">
                                <?php else: ?>
                                    <div class="profile-img-preview" id="imgPreview" style="text-transform: uppercase;"><?php echo htmlspecialchars($ui_avatar_text); ?></div>
                                <?php endif; ?>
                                
                                <div>
                                    <div class="upload-btn-wrapper">
                                        <div class="upload-btn-ui"><i class="fas fa-camera"></i> Change Logo</div>
                                        <input type="file" name="org_logo" accept="image/jpeg, image/png" onchange="previewImage(this)">
                                    </div>
                                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 5px;">Recommended: 256x256px JPG/PNG.</div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Agency / Authority Name</label>
                                <input type="text" name="agency_name" class="form-control" value="<?php echo htmlspecialchars($agency_name); ?>" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Service Type (Uneditable)</label>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($service_type); ?>" readonly>
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">Primary Admin Email</label>
                                    <input type="email" name="admin_email" class="form-control" value="<?php echo htmlspecialchars($admin_email); ?>" required>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Contact Number (+91)</label>
                                    <input type="tel" name="admin_phone" class="form-control" value="<?php echo htmlspecialchars($admin_phone); ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Headquarters Address</label>
                                <input type="text" name="hq_address" class="form-control" value="<?php echo htmlspecialchars($hq_address); ?>">
                            </div>

                            <button type="submit" class="btn-submit" style="margin-top: 10px;"><i class="fas fa-save"></i> Save Profile</button>
                        </form>
                    </div>

                    <div class="panel">
                        <div class="panel-title" style="color: var(--success-green);"><i class="fas fa-sliders-h"></i> Operational Preferences</div>
                        
                        <form action="settings.php" method="POST">
                            <input type="hidden" name="action" value="update_prefs">
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">System Timezone</label>
                                    <select class="form-control">
                                        <option value="IST" selected>Asia/Kolkata (IST)</option>
                                        <option value="UTC">Universal Time (UTC)</option>
                                        <option value="EST">Eastern Time (EST)</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Distance Metric</label>
                                    <select class="form-control">
                                        <option value="km" selected>Kilometers (km)</option>
                                        <option value="mi">Miles (mi)</option>
                                    </select>
                                </div>
                            </div>

                            <div style="margin-top: 10px;">
                                <label class="form-label" style="margin-bottom: 10px; display: block;">Notification Routing</label>
                                
                                <div class="switch-group" style="border-top: 1px solid rgba(255,255,255,0.03);">
                                    <div class="switch-label">
                                        <span>SMS Alerts</span>
                                        <span class="switch-sub">Dispatch alerts directly to personnel phones.</span>
                                    </div>
                                    <label class="switch"><input type="checkbox" checked><span class="slider"></span></label>
                                </div>
                                <div class="switch-group">
                                    <div class="switch-label">
                                        <span>Push Notifications</span>
                                        <span class="switch-sub">Browser notifications for incoming Priority 1 calls.</span>
                                    </div>
                                    <label class="switch"><input type="checkbox" checked><span class="slider"></span></label>
                                </div>
                                <div class="switch-group">
                                    <div class="switch-label">
                                        <span>Daily Summary Emails</span>
                                        <span class="switch-sub">Send End-of-Day PDF reports to Admin Email.</span>
                                    </div>
                                    <label class="switch"><input type="checkbox"><span class="slider"></span></label>
                                </div>
                            </div>

                            <button type="submit" class="btn-submit" style="margin-top: 20px; background: var(--success-green);"><i class="fas fa-check"></i> Save Preferences</button>
                        </form>
                    </div>

                </div>

                <div style="display: flex; flex-direction: column; gap: 24px;">
                    
                    <div class="panel">
                        <div class="panel-title" style="color: var(--neon-red);"><i class="fas fa-shield-alt"></i> Security & Access</div>
                        
                        <form action="settings.php" method="POST">
                            <input type="hidden" name="action" value="update_security">
                            
                            <div class="form-group">
                                <label class="form-label">Current Password</label>
                                <input type="password" class="form-control" placeholder="••••••••">
                            </div>
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">New Password</label>
                                    <input type="password" class="form-control" placeholder="••••••••">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Confirm New Password</label>
                                    <input type="password" class="form-control" placeholder="••••••••">
                                </div>
                            </div>

                            <div style="margin-top: 15px; background: rgba(0,0,0,0.2); padding: 0 15px; border-radius: 8px; border: 1px solid var(--border-color);">
                                <div class="switch-group">
                                    <div class="switch-label">
                                        <span>Two-Factor Authentication (2FA)</span>
                                        <span class="switch-sub">Require OTP on login from new devices.</span>
                                    </div>
                                    <label class="switch"><input type="checkbox" checked><span class="slider"></span></label>
                                </div>
                                <div class="switch-group" style="border: none;">
                                    <div class="switch-label">
                                        <span>Strict Session Timeout</span>
                                        <span class="switch-sub">Auto-logout after 30 minutes of inactivity.</span>
                                    </div>
                                    <label class="switch"><input type="checkbox"><span class="slider"></span></label>
                                </div>
                            </div>

                            <button type="submit" class="btn-submit" style="margin-top: 20px; background: var(--neon-red); margin-bottom: 20px;"><i class="fas fa-lock"></i> Update Security</button>
                        </form>

                        <div class="maintenance-box">
                            <h4 style="font-size: 14px; color: #fff; margin-bottom: 5px;"><i class="fas fa-database" style="color: var(--neon-red); margin-right: 5px;"></i> Developer Maintenance</h4>
                            <p style="font-size: 12px; color: var(--text-muted); margin-bottom: 15px; line-height: 1.4;">
                                If you edit your PHP code and the old data keeps showing up, it means the browser is holding the old session memory.
                            </p>
                            <a href="?action=clear_cache" class="btn-submit" style="background: var(--neon-red); width: 100%; justify-content: center;" onclick="return confirm('Warning: This will reset all dummy data, personnel, and fleet lists back to default. Do you want to proceed?');">
                                <i class="fas fa-trash-alt"></i> Force Clear Cache & History
                            </a>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="panel-title" style="color: var(--warning-yellow);"><i class="fas fa-plug"></i> External Integrations</div>
                        
                        <form action="settings.php" method="POST">
                            <input type="hidden" name="action" value="update_api">
                            
                            <div class="form-group">
                                <label class="form-label">Map & Routing Provider (Google Maps / Mapbox)</label>
                                <input type="password" class="form-control" placeholder="API Key" value="AIzaSyBxxxxxxxxxxxxxxxxxxxxxxxxx">
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">City Traffic Grid Endpoint (Smart City API)</label>
                                <input type="url" class="form-control" value="https://api.kalyani-smartgrid.gov.in/v1/intersections">
                            </div>

                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label">SMS Gateway (Twilio SID)</label>
                                    <input type="password" class="form-control" value="AC840d2a2...">
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Weather Data (OpenWeather)</label>
                                    <input type="password" class="form-control" value="8472910bd...">
                                </div>
                            </div>

                            <div style="margin-top: 15px; padding: 10px 15px; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.3); border-radius: 8px; font-size: 12px; color: var(--warning-yellow);">
                                <i class="fas fa-info-circle"></i> Invalid API keys will disable real-time routing and AETMS preemption features.
                            </div>

                            <button type="submit" class="btn-submit" style="margin-top: 20px; background: var(--warning-yellow); color: #000;"><i class="fas fa-sync-alt"></i> Sync Integrations</button>
                        </form>
                    </div>

                </div>
            </div>
        </div>
    </main>

    <script>
        // JS to instantly preview the uploaded profile picture
        function previewImage(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var previewDiv = document.getElementById('imgPreview');
                    previewDiv.innerHTML = `<img src="${e.target.result}" style="width:100%; height:100%; object-fit:cover;">`;
                    previewDiv.style.border = "2px solid var(--agency-color)";
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
<?php ob_end_flush(); ?>