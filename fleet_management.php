<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: gateway.php");
    exit();
}

$agency_name = $_SESSION['agency_name'] ?? 'Unknown Agency';
$service_type = $_SESSION['service_type'] ?? 'Emergency Medical Services (EMS)';

// Dynamic UI Logic
if (strpos($service_type, 'Law Enforcement') !== false) {
    $ui_icon_main = 'fa-shield-halved';
    $ui_icon_fleet = 'fa-car-side';
    $ui_term_fleet = 'Patrol Units';
    $ui_term_dispatch = 'Active Incidents';
    $ui_color = 'var(--neon-blue)';
    $ui_hex = '#0ea5e9';
    $ui_avatar = substr($agency_name, 0, 2);
} elseif (strpos($service_type, 'Fire') !== false) {
    $ui_icon_main = 'fa-fire-extinguisher';
    $ui_icon_fleet = 'fa-truck-fast';
    $ui_term_fleet = 'Fire Apparatus';
    $ui_term_dispatch = 'Active Alarms';
    $ui_color = '#f59e0b'; 
    $ui_hex = '#f59e0b';
    $ui_avatar = substr($agency_name, 0, 2);
} else {
    // Default to Medical / EMS
    $ui_icon_main = 'fa-truck-medical';
    $ui_icon_fleet = 'fa-ambulance';
    $ui_term_fleet = 'Ambulance Units';
    $ui_term_dispatch = 'Critical Dispatches';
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
    <title>AETMS | Fleet Management</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
    <aside class="sidebar">
        <a href="dashboard.php" class="brand">
            <i class="fas <?php echo $ui_icon_main; ?>" style="color: <?php echo $ui_color; ?>;"></i> AETMS
        </a>
        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="fas fa-border-all"></i> Command Center</a></li>
            <li class="nav-item"><a href="fleet_management.php" class="nav-link active"><i class="fas <?php echo $ui_icon_fleet; ?>"></i> Fleet Management</a></li>
            <li class="nav-item"><a href="live_tracking.php" class="nav-link"><i class="fas fa-map-location-dot"></i> Live Tracking</a></li>
            <li class="nav-item"><a href="analytics.php" class="nav-link"><i class="fas fa-chart-line"></i> Analytics & Logs</a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> System Settings</a></li>
            <li class="nav-item" style="margin-top: auto; padding-top: 40px;"><a href="logout.php" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Terminate Session</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div class="search-bar" style="color: var(--text-muted);"><i class="fas fa-search" style="margin-right: 10px;"></i> Search fleet database...</div>
            <div class="org-profile">
                <div class="org-info" style="text-align: right;">
                    <h4 style="color: #fff;"><?php echo $agency_name; ?></h4>
                    <span style="color: <?php echo $ui_color; ?>;"><?php echo $service_type; ?></span>
                </div>
                <div class="org-avatar" style="background: <?php echo $ui_color; ?>; text-transform: uppercase;"><?php echo $ui_avatar; ?></div>
            </div>
        </header>

        <div class="dashboard-container">
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h2>Fleet Inventory</h2>
                    <p>Manage <?php echo strtolower($ui_term_fleet); ?> and EVOM hardware assignments.</p>
                </div>
                <button class="btn-submit" style="padding: 10px 20px; font-size: 14px; background: <?php echo $ui_color; ?>; color: #fff;"><i class="fas fa-plus"></i> Register Vehicle</button>
            </div>

            <div class="panel">
                <div class="panel-title">Registered Nodes</div>
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Vehicle Callsign</th>
                                <th>Type / Class</th>
                                <th>Assigned EVOM ID</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td><div style="font-weight: 500; color: #fff;">Unit 01</div><div style="font-size: 12px; color: var(--text-muted);">Plate: GV-01-AB-1234</div></td>
                                <td>Primary Response</td>
                                <td><i class="fas fa-microchip" style="color: <?php echo $ui_color; ?>; margin-right: 5px;"></i> NODE-882A</td>
                                <td><span class="badge badge-standby">Operational</span></td>
                                <td><button class="btn-outline" style="padding: 6px 12px; border-radius: 4px; border: none; color: <?php echo $ui_color; ?>; cursor: pointer; background: transparent;"><i class="fas fa-edit"></i> Edit</button></td>
                            </tr>
                            <tr>
                                <td><div style="font-weight: 500; color: #fff;">Unit 02</div><div style="font-size: 12px; color: var(--text-muted);">Plate: GV-01-AB-5678</div></td>
                                <td>Secondary Support</td>
                                <td><i class="fas fa-microchip" style="color: <?php echo $ui_color; ?>; margin-right: 5px;"></i> NODE-883B</td>
                                <td><span class="badge badge-active" style="background: rgba(239, 68, 68, 0.15); color: var(--neon-red);">Dispatched</span></td>
                                <td><button class="btn-outline" style="padding: 6px 12px; border-radius: 4px; border: none; color: <?php echo $ui_color; ?>; cursor: pointer; background: transparent;"><i class="fas fa-edit"></i> Edit</button></td>
                            </tr>
                            <tr>
                                <td><div style="font-weight: 500; color: #fff;">Unit 03</div><div style="font-size: 12px; color: var(--text-muted);">Plate: GV-01-AB-9012</div></td>
                                <td>Heavy Duty</td>
                                <td><i class="fas fa-unlink" style="color: var(--text-muted); margin-right: 5px;"></i> Unassigned</td>
                                <td><span class="badge badge-offline">In Shop (Repairs)</span></td>
                                <td><button class="btn-outline" style="padding: 6px 12px; border-radius: 4px; border: none; color: <?php echo $ui_color; ?>; cursor: pointer; background: transparent;"><i class="fas fa-edit"></i> Edit</button></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>