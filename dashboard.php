<?php
session_start();

// Security check: If they aren't logged in, kick them back to the gateway
if (!isset($_SESSION['user_id'])) {
    header("Location: gateway.php");
    exit();
}

// Fetch session variables
$agency_name = $_SESSION['agency_name'] ?? 'Unknown Agency';
$service_type = $_SESSION['service_type'] ?? 'Emergency Medical Services (EMS)';

// DYNAMIC THEME LOGIC
// We adjust icons, terminology, and colors based on the agency type
if (strpos($service_type, 'Law Enforcement') !== false) {
    $ui_icon_main = 'fa-shield-halved';
    $ui_icon_fleet = 'fa-car-on';
    $ui_term_fleet = 'Patrol Units';
    $ui_term_dispatch = 'Active Incidents';
    $ui_color = 'var(--neon-blue)';
    $ui_avatar = substr($agency_name, 0, 2); // First two letters
} elseif (strpos($service_type, 'Fire') !== false) {
    $ui_icon_main = 'fa-fire-extinguisher';
    $ui_icon_fleet = 'fa-fire-truck';
    $ui_term_fleet = 'Fire Apparatus';
    $ui_term_dispatch = 'Active Alarms';
    $ui_color = '#f59e0b'; // Warning Yellow/Orange
    $ui_avatar = substr($agency_name, 0, 2);
} else {
    // Default to Medical / EMS
    $ui_icon_main = 'fa-truck-medical';
    $ui_icon_fleet = 'fa-ambulance';
    $ui_term_fleet = 'Ambulances';
    $ui_term_dispatch = 'Critical Dispatches';
    $ui_color = 'var(--neon-red)';
    $ui_avatar = substr($agency_name, 0, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | Command Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>

    <aside class="sidebar">
        <a href="dashboard.php" class="brand">
            <i class="fas <?php echo $ui_icon_main; ?>" style="color: <?php echo $ui_color; ?>;"></i> AETMS
        </a>
        
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link active"><i class="fas fa-border-all"></i> Command Center</a>
            </li>
            <li class="nav-item">
                <a href="fleet_management.php" class="nav-link"><i class="fas <?php echo $ui_icon_fleet; ?>"></i> Fleet Management</a>
            </li>
            <li class="nav-item">
                <a href="live_tracking.php" class="nav-link"><i class="fas fa-map-location-dot"></i> Live Tracking</a>
            </li>
            <li class="nav-item">
                <a href="analytics.php" class="nav-link"><i class="fas fa-chart-line"></i> Analytics & Logs</a>
            </li>
            <li class="nav-item">
                <a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> System Settings</a>
            </li>
            <li class="nav-item" style="margin-top: auto; padding-top: 40px;">
                <a href="logout.php" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Terminate Session</a>
            </li>
        </ul>
    </aside>

    <main class="main-content">
        
        <header class="top-header">
            <div class="search-bar" style="color: var(--text-muted);">
                <i class="fas fa-search" style="margin-right: 10px;"></i> Search node ID or driver...
            </div>
            
            <div class="org-profile">
                <div class="org-info" style="text-align: right;">
                    <h4 style="color: #fff;"><?php echo $agency_name; ?></h4>
                    <span style="color: <?php echo $ui_color; ?>;"><?php echo $service_type; ?></span>
                </div>
                <div class="org-avatar" style="background: <?php echo $ui_color; ?>; text-transform: uppercase;">
                    <?php echo $ui_avatar; ?>
                </div>
            </div>
        </header>

        <div class="dashboard-container">
            
            <div class="section-header">
                <h2>Active Operations Grid</h2>
                <p>System is online. Traffic preemption nodes are armed and monitoring.</p>
            </div>

            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-info">
                        <h3><?php echo $ui_term_dispatch; ?></h3>
                        <div class="value">03</div>
                        <div class="sub-text"><span style="color: var(--neon-red);"><i class="fas fa-arrow-up"></i> Priority 1</span> Active</div>
                    </div>
                    <div class="metric-icon icon-red"><i class="fas fa-siren-on"></i></div>
                </div>

                <div class="metric-card">
                    <div class="metric-info">
                        <h3><?php echo $ui_term_fleet; ?> Available</h3>
                        <div class="value">12 <span style="font-size: 20px; color: var(--text-muted);">/ 15</span></div>
                        <div class="sub-text">Personnel on Standby</div>
                    </div>
                    <div class="metric-icon icon-green"><i class="fas fa-clipboard-check"></i></div>
                </div>

                <div class="metric-card">
                    <div class="metric-info">
                        <h3>Avg. Traffic Delay</h3>
                        <div class="value">+4.2<span style="font-size: 20px; color: var(--text-muted);"> min</span></div>
                        <div class="sub-text">Downtown Sector (Congested)</div>
                    </div>
                    <div class="metric-icon icon-yellow"><i class="fas fa-car-side"></i></div>
                </div>

                <div class="metric-card">
                    <div class="metric-info">
                        <h3>Grid Connectivity</h3>
                        <div class="value">98%</div>
                        <div class="sub-text">2 Intersection Nodes Offline</div>
                    </div>
                    <div class="metric-icon icon-blue"><i class="fas fa-network-wired"></i></div>
                </div>
            </div>

            <div class="content-grid">
                
                <div class="panel">
                    <div class="panel-title">
                        Active <?php echo $ui_term_fleet; ?> Status
                        <a href="fleet_management.php" style="font-size: 14px; color: var(--neon-blue); text-decoration: none;">View All</a>
                    </div>
                    
                    <div style="overflow-x: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Personnel Identity</th>
                                    <th>Hardware ID (EVOM)</th>
                                    <th>Status</th>
                                    <th>Current Location</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <div class="driver-profile">
                                            <div class="driver-avatar"><i class="fas fa-user"></i></div>
                                            <div>
                                                <div style="font-weight: 500; color: #fff;">Marcus Johnson</div>
                                                <div style="font-size: 12px; color: var(--text-muted);">RFID: #8472-A</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>NODE-04</td>
                                    <td><span class="badge badge-active">Dispatched</span></td>
                                    <td>Approaching 5th Ave</td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="driver-profile">
                                            <div class="driver-avatar"><i class="fas fa-user"></i></div>
                                            <div>
                                                <div style="font-weight: 500; color: #fff;">Sarah Connor</div>
                                                <div style="font-size: 12px; color: var(--text-muted);">RFID: #9912-B</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>NODE-09</td>
                                    <td><span class="badge badge-active">Dispatched</span></td>
                                    <td>Crossing Main St.</td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="driver-profile">
                                            <div class="driver-avatar"><i class="fas fa-user"></i></div>
                                            <div>
                                                <div style="font-weight: 500; color: #fff;">David Chen</div>
                                                <div style="font-size: 12px; color: var(--text-muted);">RFID: #3321-C</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>NODE-02</td>
                                    <td><span class="badge badge-standby">Standby</span></td>
                                    <td>Base Command</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-title">Live Grid Telemetry</div>
                    <div class="map-placeholder">
                        <i class="fas fa-satellite-dish" style="font-size: 40px; color: <?php echo $ui_color; ?>; margin-bottom: 15px; opacity: 0.5;"></i>
                        <p style="text-align: center; font-size: 14px;">AETMS Map Interface Offline.<br>Awaiting API Setup.</p>
                        <a href="settings.php" class="btn btn-outline" style="margin-top: 20px; font-size: 12px; padding: 10px 20px;">Connect Map</a>
                    </div>
                </div>
            </div>

            <div class="panel" style="margin-top: 24px;">
                <div class="panel-title" style="margin-bottom: 5px;">
                    <div>
                        <i class="fas fa-id-card" style="color: <?php echo $ui_color; ?>; margin-right: 10px;"></i>
                        Personnel Identity & Credential Management
                    </div>
                </div>
                <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">Register new personnel, update official credentials, and assign hardware RFID tags.</p>
                
                <form action="#" method="POST" class="dashboard-form">
                    <div class="form-group">
                        <label class="form-label">Full Legal Name</label>
                        <input type="text" name="driver_name" class="form-input" placeholder="e.g. Marcus Johnson">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Official Govt. ID No.</label>
                        <input type="text" name="driver_official_id" class="form-input" placeholder="Badge / ID Number">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Official Email</label>
                        <input type="email" name="driver_email" class="form-input" placeholder="officer@agency.gov">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Driving License No.</label>
                        <input type="text" name="driver_dl" class="form-input" placeholder="DL-XX-XXXXXXX">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Assign Hardware RFID Tag</label>
                        <select name="driver_rfid" class="form-input" style="appearance: none; cursor: pointer; background-color: rgba(0,0,0,0.4);">
                            <option value="" style="color: #94a3b8;">Select available RFID...</option>
                            <option value="8472-A" style="color: black;">#8472-A (Available)</option>
                            <option value="9912-B" style="color: black;">#9912-B (Available)</option>
                        </select>
                    </div>
                    
                    <div class="form-actions">
                        <button type="reset" class="btn btn-outline" style="padding: 12px 24px; font-size: 14px; border: 1px solid var(--border-color); background: transparent; color: var(--text-main);">Clear Fields</button>
                        <button type="submit" class="btn-submit" style="background: <?php echo $ui_color; ?>;"><i class="fas fa-save"></i> Update Personnel Record</button>
                    </div>
                </form>
            </div>

        </div>
    </main>

</body>
</html>