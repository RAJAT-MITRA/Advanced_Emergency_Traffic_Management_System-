<?php
session_start();
if (!isset($_SESSION['user_id'])) { header("Location: gateway.php"); exit(); }
$agency_name = $_SESSION['agency_name'] ?? 'Unknown Agency';
$service_type = $_SESSION['service_type'] ?? 'Emergency Medical Services (EMS)';

// Dynamic UI Logic
if (strpos($service_type, 'Law Enforcement') !== false) {
    $ui_icon_main = 'fa-shield-halved';
    $ui_icon_fleet = 'fa-car-side'; // Changed from fa-car-on
    $ui_color = 'var(--neon-blue)';
    $ui_hex = '#0ea5e9'; 
    $ui_avatar = substr($agency_name, 0, 2);
} elseif (strpos($service_type, 'Fire') !== false) {
    $ui_icon_main = 'fa-fire-extinguisher';
    $ui_icon_fleet = 'fa-truck-fast'; // Changed from fa-fire-truck (often Pro-restricted)
    $ui_color = '#f59e0b'; 
    $ui_hex = '#f59e0b'; 
    $ui_avatar = substr($agency_name, 0, 2);
} else {
    $ui_icon_main = 'fa-truck-medical';
    $ui_icon_fleet = 'fa-ambulance'; // Standard Free Icon
    $ui_color = 'var(--neon-red)';
    $ui_hex = '#ef4444'; 
    $ui_avatar = substr($agency_name, 0, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | System Settings</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
    <aside class="sidebar">
        <a href="dashboard.php" class="brand"><i class="fas <?php echo $ui_icon_main; ?>" style="color: <?php echo $ui_color; ?>;"></i> AETMS</a>
        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="fas fa-border-all"></i> Command Center</a></li>
            <li class="nav-item"><a href="fleet_management.php" class="nav-link"><i class="fas <?php echo $ui_icon_fleet; ?>"></i> Fleet Management</a></li>
            <li class="nav-item"><a href="live_tracking.php" class="nav-link"><i class="fas fa-map-location-dot"></i> Live Tracking</a></li>
            <li class="nav-item"><a href="analytics.php" class="nav-link"><i class="fas fa-chart-line"></i> Analytics & Logs</a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link active"><i class="fas fa-cog"></i> System Settings</a></li>
            <li class="nav-item" style="margin-top: auto; padding-top: 40px;"><a href="logout.php" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Terminate Session</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div class="search-bar" style="color: var(--text-muted);"><i class="fas fa-cog" style="margin-right: 10px;"></i> Configuration Menu</div>
            <div class="org-profile">
                <div class="org-info" style="text-align: right;">
                    <h4 style="color: #fff;"><?php echo $agency_name; ?></h4>
                    <span style="color: <?php echo $ui_color; ?>;"><?php echo $service_type; ?></span>
                </div>
                <div class="org-avatar" style="background: <?php echo $ui_color; ?>; text-transform: uppercase;"><?php echo $ui_avatar; ?></div>
            </div>
        </header>

        <div class="dashboard-container">
            <div class="section-header">
                <h2>System Preferences</h2>
                <p>Configure API keys, notification rules, and organizational details.</p>
            </div>

            <div class="content-grid" style="grid-template-columns: 1fr;">
                
                <div class="panel">
                    <div class="panel-title">Organization Profile</div>
                    <form action="#" method="POST" class="dashboard-form">
                        <div class="form-group">
                            <label class="form-label">Agency / Authority Name</label>
                            <input type="text" class="form-input" value="<?php echo htmlspecialchars($agency_name); ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Service Type</label>
                            <input type="text" class="form-input" value="<?php echo htmlspecialchars($service_type); ?>" readonly style="background: rgba(255,255,255,0.02); color: var(--text-muted);">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Primary Admin Email</label>
                            <input type="email" class="form-input" placeholder="admin@agency.gov">
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn-submit" style="background: <?php echo $ui_color; ?>; color: #fff;">Save Profile Changes</button>
                        </div>
                    </form>
                </div>

                <div class="panel">
                    <div class="panel-title">API & Grid Integrations</div>
                    <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">Connect external services to the AETMS Command portal.</p>
                    
                    <form action="#" method="POST" class="dashboard-form">
                        <div class="form-group" style="grid-column: 1 / -1;">
                            <label class="form-label">Google Maps JavaScript API Key</label>
                            <input type="password" class="form-input" placeholder="AIzaSyBxxxxxxxxxxxxxxxxxxxxxxxxx" value="hidden_key_data">
                        </div>
                        <div class="form-group" style="grid-column: 1 / -1;">
                            <label class="form-label">City Traffic Grid Endpoint URL</label>
                            <input type="url" class="form-input" placeholder="https://api.citygrid.gov/v1/intersections" value="https://api.citygrid.gov/v1/intersections">
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn-submit" style="background: var(--warning-yellow); color: #000;"><i class="fas fa-link"></i> Update Integrations</button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </main>
</body>
</html>