<?php
// Prevent caching for instant updates
ob_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: gateway.php");
    exit();
}

$agency_name = $_SESSION['agency_name'] ?? 'Unknown Agency';
$service_type = $_SESSION['service_type'] ?? 'Emergency Medical Services (EMS)';
$user_id = $_SESSION['user_id'];

// DYNAMIC THEME LOGIC
if (strpos($service_type, 'Law Enforcement') !== false) {
    $ui_icon_main = 'fa-shield-halved';
    $ui_icon_fleet = 'fa-car-side';
    $ui_term_fleet = 'Patrol Units';
    $ui_term_dispatch = 'Active Interventions';
    $ui_color = 'var(--neon-blue)';
    $ui_hex = '#0ea5e9';
    $eq_title = "Tactical Readiness";
    $eq_1 = ["Body Cameras", "45 / 45", "var(--success-green)"];
    $eq_2 = ["Spike Strips", "12 / 12", "var(--success-green)"];
    $eq_3 = ["Breathalyzers", "8 / 10", "var(--warning-yellow)"];
} elseif (strpos($service_type, 'Fire') !== false) {
    $ui_icon_main = 'fa-fire-extinguisher';
    $ui_icon_fleet = 'fa-truck-fast';
    $ui_term_fleet = 'Fire Apparatus';
    $ui_term_dispatch = 'Active Alarms';
    $ui_color = '#f59e0b'; 
    $ui_hex = '#f59e0b';
    $eq_title = "Apparatus Inventory";
    $eq_1 = ["SCBA Air Tanks", "58 / 60", "var(--success-green)"];
    $eq_2 = ["Thermal Cameras", "4 / 6", "var(--warning-yellow)"];
    $eq_3 = ["Class B Foam", "120 Gal", "var(--success-green)"];
} else {
    $ui_icon_main = 'fa-truck-medical';
    $ui_icon_fleet = 'fa-ambulance';
    $ui_term_fleet = 'Ambulance Units';
    $ui_term_dispatch = 'Critical Dispatches';
    $ui_color = 'var(--neon-red)';
    $ui_hex = '#ef4444';
    $eq_title = "Medical Supplies";
    $eq_1 = ["O2 Cylinders", "24 / 30", "var(--warning-yellow)"];
    $eq_2 = ["Defibrillators (AED)", "15 / 15", "var(--success-green)"];
    $eq_3 = ["Trauma Kits", "18 / 20", "var(--success-green)"];
}

// ---------------------------------------------------------
// CONNECT TO MYSQL DATABASE & FETCH DYNAMIC DATA
// ---------------------------------------------------------
$mysqli = new mysqli("localhost", "root", "", "aenamts");

$active_incidents_count = 0;
$total_fleet = 0;
$deployed_fleet = 0;
$total_personnel = 0;
$active_personnel = 0;
$recent_dispatches = [];
$active_fleet_table = [];

if (!$mysqli->connect_error) {
    // 1. Fetch Top Metrics
    $res = $mysqli->query("SELECT COUNT(*) as c FROM Incidents WHERE user_id = $user_id AND status = 'Active'");
    if ($res) $active_incidents_count = $res->fetch_assoc()['c'];

    $res = $mysqli->query("SELECT COUNT(*) as total, SUM(CASE WHEN status != 'Available' THEN 1 ELSE 0 END) as deployed FROM Vehicles WHERE user_id = $user_id");
    if ($res) { $row = $res->fetch_assoc(); $total_fleet = $row['total'] ?? 0; $deployed_fleet = $row['deployed'] ?? 0; }

    $res = $mysqli->query("SELECT COUNT(*) as total, SUM(CASE WHEN status = 'On Duty' THEN 1 ELSE 0 END) as active FROM Personnel WHERE user_id = $user_id");
    if ($res) { $row = $res->fetch_assoc(); $total_personnel = $row['total'] ?? 0; $active_personnel = $row['active'] ?? 0; }

    // 2. Fetch Latest Incoming Dispatches (Limit to last 10)
    $res = $mysqli->query("SELECT * FROM Incidents WHERE user_id = $user_id ORDER BY created_at DESC LIMIT 10");
    if ($res) { while ($row = $res->fetch_assoc()) { $recent_dispatches[] = $row; } }

    // 3. Fetch Live Fleet & Personnel Tracking for Active Missions
    $res = $mysqli->query("SELECT i.assigned_unit, i.assigned_personnel, i.location_desc, i.lat, i.lng, p.rfid, p.img 
                           FROM Incidents i 
                           LEFT JOIN Personnel p ON p.name = i.assigned_personnel AND p.user_id = $user_id
                           WHERE i.user_id = $user_id AND i.status = 'Active' LIMIT 5");
    if ($res) { while ($row = $res->fetch_assoc()) { $active_fleet_table[] = $row; } }
}

// LOGO LOGIC
$ui_avatar_text = substr($agency_name, 0, 2);
$has_custom_logo = isset($_SESSION['agency_logo']) && file_exists($_SESSION['agency_logo']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | Command Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        :root {
            --bg-base: #03060a; --bg-surface: #0b1320; --bg-panel: rgba(15, 23, 42, 0.7);
            --neon-red: #ef4444; --neon-blue: #0ea5e9; --warning-yellow: #f59e0b; --success-green: #10b981; 
            --green-glow: rgba(16, 185, 129, 0.15); --neon-purple: #8b5cf6;
            --text-main: #f8fafc; --text-muted: #94a3b8; --border-color: rgba(255, 255, 255, 0.08);
            --agency-color: <?php echo $ui_hex; ?>;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background-color: var(--bg-base); color: var(--text-main); display: flex; height: 100vh; overflow: hidden; }
        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: var(--bg-base); }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
        ::-webkit-scrollbar-thumb:hover { background: var(--success-green); }
        body { background-image: radial-gradient(circle at 15% 30%, rgba(14, 165, 233, 0.03), transparent 30%), radial-gradient(circle at 85% 30%, rgba(239, 68, 68, 0.03), transparent 30%); }

        .sidebar { width: 280px; background-color: var(--bg-surface); border-right: 1px solid var(--border-color); display: flex; flex-direction: column; padding: 24px; z-index: 10; box-shadow: 5px 0 25px rgba(0,0,0,0.5); }
        .brand { font-size: 24px; font-weight: 700; display: flex; align-items: center; gap: 12px; color: var(--text-main); margin-bottom: 40px; text-decoration: none; letter-spacing: 1px; }
        .nav-menu { list-style: none; flex: 1; }
        .nav-item { margin-bottom: 8px; }
        .nav-link { display: flex; align-items: center; gap: 15px; padding: 14px 20px; color: var(--text-muted); text-decoration: none; border-radius: 8px; transition: all 0.3s ease; font-weight: 500; border-left: 3px solid transparent; }
        .nav-link.active { background-color: rgba(<?php echo hexdec(substr($ui_hex, 1, 2)); ?>, <?php echo hexdec(substr($ui_hex, 3, 2)); ?>, <?php echo hexdec(substr($ui_hex, 5, 2)); ?>, 0.1); color: var(--agency-color); border-left: 3px solid var(--agency-color); }
        .nav-link:hover:not(.active) { background-color: rgba(255,255,255,0.05); color: var(--text-main); border-left: 3px solid var(--success-green); }
        .logout-btn { color: var(--neon-red); background: rgba(239, 68, 68, 0.05); border: 1px solid transparent; }

        .main-content { flex: 1; display: flex; flex-direction: column; overflow-y: auto; position: relative; }
        .top-header { height: 100px; padding: 0 50px; display: flex; justify-content: flex-end; align-items: center; background: rgba(11, 19, 32, 0.8); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); position: sticky; top: 0; z-index: 50; border-bottom: 1px solid rgba(255,255,255,0.05); }
        
        .org-profile { display: flex; align-items: center; gap: 15px; }
        .org-avatar { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 16px; color: #fff; background: var(--agency-color); object-fit: cover; }
        .org-info h4 { font-size: 16px; line-height: 1.2; letter-spacing: 0.5px; }
        .org-info span { font-size: 13px; font-weight: 500; }

        .dashboard-container { padding: 40px; display: flex; flex-direction: column; gap: 24px; }
        .section-header { margin-bottom: 0px; }
        .section-header h2 { font-size: 28px; font-weight: 600; letter-spacing: -0.5px; }
        .section-header p { color: var(--text-muted); font-size: 15px; }

        .metrics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 24px; }
        .metric-card { background: var(--bg-panel); border: 1px solid var(--border-color); border-radius: 16px; padding: 24px; display: flex; align-items: flex-start; justify-content: space-between; transition: 0.3s; backdrop-filter: blur(10px); }
        .metric-card:hover { transform: translateY(-5px); border-color: var(--success-green); box-shadow: 0 5px 20px rgba(16, 185, 129, 0.1); }
        .metric-info h3 { color: var(--text-muted); font-size: 13px; font-weight: 600; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .metric-info .value { font-size: 34px; font-weight: 700; color: var(--text-main); margin-bottom: 4px; line-height: 1; }
        .metric-info .sub-text { font-size: 13px; color: var(--text-muted); margin-top: 8px; }
        .metric-icon { width: 50px; height: 50px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; }

        .icon-red { background: rgba(239, 68, 68, 0.1); color: var(--neon-red); border: 1px solid rgba(239, 68, 68, 0.2); }
        .icon-blue { background: rgba(14, 165, 233, 0.1); color: var(--neon-blue); border: 1px solid rgba(14, 165, 233, 0.2); }
        .icon-yellow { background: rgba(245, 158, 11, 0.1); color: var(--warning-yellow); border: 1px solid rgba(245, 158, 11, 0.2); }
        .icon-green { background: var(--green-glow); color: var(--success-green); border: 1px solid rgba(16, 185, 129, 0.2); }

        .content-grid { display: grid; grid-template-columns: minmax(0, 1fr) 350px; gap: 24px; }
        .panel { background: var(--bg-panel); border: 1px solid var(--border-color); border-radius: 16px; padding: 24px; backdrop-filter: blur(10px); box-shadow: 0 10px 30px rgba(0,0,0,0.2); display: flex; flex-direction: column; }
        .panel-title { font-size: 16px; margin-bottom: 20px; font-weight: 600; display: flex; justify-content: space-between; align-items: center; text-transform: uppercase; letter-spacing: 0.5px; color: #fff; }

        .progress-group { margin-bottom: 20px; }
        .progress-header { display: flex; justify-content: space-between; font-size: 13px; margin-bottom: 6px; font-weight: 500; }
        .progress-track { width: 100%; height: 6px; background: rgba(255,255,255,0.05); border-radius: 10px; position: relative; }
        .progress-fill { height: 100%; border-radius: 10px; position: relative; box-shadow: 0 0 10px currentColor; }
        .progress-fill::after { content: ''; position: absolute; right: 0; top: -4px; height: 14px; width: 2px; background: #fff; box-shadow: 0 0 8px #fff; }

        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { text-align: left; padding: 16px 12px; color: var(--text-muted); font-size: 12px; font-weight: 600; border-bottom: 1px solid var(--border-color); text-transform: uppercase; }
        .data-table td { padding: 16px 12px; font-size: 14px; border-bottom: 1px solid rgba(255, 255, 255, 0.03); }
        .data-table tr:hover td { background: rgba(255, 255, 255, 0.02); }
        
        .driver-profile { display: flex; align-items: center; gap: 12px; }
        .driver-avatar { width: 36px; height: 36px; border-radius: 50%; background: #334155; display: flex; align-items: center; justify-content: center; font-size: 14px; color: #fff; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase; }
        .badge-active { background: rgba(239, 68, 68, 0.15); color: var(--neon-red); border: 1px solid rgba(239, 68, 68, 0.3); }
        .badge-standby { background: var(--green-glow); color: var(--success-green); border: 1px solid rgba(16, 185, 129, 0.3); }
        .badge-offline { background: rgba(245, 158, 11, 0.15); color: var(--warning-yellow); border: 1px solid rgba(245, 158, 11, 0.3); }

        .call-logs-wrapper { display: flex; flex-wrap: nowrap; gap: 16px; overflow-x: auto; padding-bottom: 16px; width: 100%; -webkit-overflow-scrolling: touch; }
        .call-logs-wrapper::-webkit-scrollbar { height: 8px; }
        .call-logs-wrapper::-webkit-scrollbar-track { background: rgba(0,0,0,0.3); border-radius: 10px; }
        .call-logs-wrapper::-webkit-scrollbar-thumb { background: #475569; border-radius: 10px; transition: 0.3s; }
        .call-logs-wrapper::-webkit-scrollbar-thumb:hover { background: var(--success-green); }

        .caller-log { flex-shrink: 0; width: 300px; display: flex; align-items: flex-start; gap: 15px; background: rgba(0,0,0,0.3); padding: 18px; border-radius: 12px; border: 1px solid var(--border-color); transition: 0.2s; }
        .caller-log:hover { background: rgba(255,255,255,0.05); transform: translateY(-3px); border-color: var(--success-green); }
        .caller-img { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; background: #334155; }
        .caller-info h4 { font-size: 15px; color: #fff; margin-bottom: 4px; letter-spacing: 0.3px; }
        .caller-info p { font-size: 12px; color: var(--text-muted); margin-bottom: 10px; line-height: 1.3; }
        .caller-meta { display: flex; justify-content: space-between; align-items: center; width: 100%; font-size: 11px; }

        .map-placeholder { width: 100%; background: #0f172a; border-radius: 8px; border: 1px solid var(--border-color); display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .leaflet-container { background: #03060a !important; font-family: 'Poppins', sans-serif; }
        .leaflet-popup-content-wrapper { background: rgba(15, 23, 42, 0.95); color: #fff; border: 1px solid var(--border-color); border-radius: 8px; backdrop-filter: blur(10px); }
        .leaflet-popup-tip { background: rgba(15, 23, 42, 0.95); border-top: 1px solid var(--border-color); border-left: 1px solid var(--border-color); }
        
        .custom-hq-icon { background-color: <?php echo $ui_hex; ?>; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 0 15px <?php echo $ui_hex; ?>; }
        .custom-unit-icon { background-color: #fff; border-radius: 50%; border: 2px solid <?php echo $ui_hex; ?>; display: flex; align-items: center; justify-content: center; font-size: 10px; color: <?php echo $ui_hex; ?>; box-shadow: 0 0 10px rgba(255,255,255,0.5); }
        .leaflet-control-attribution { display: none !important; }

        .dashboard-footer { background: var(--bg-panel); border: 1px solid var(--border-color); border-radius: 16px; padding: 35px 20px; margin-top: 20px; text-align: center; backdrop-filter: blur(10px); box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        .footer-brand { font-size: 22px; font-weight: 700; color: #fff; display: flex; align-items: center; justify-content: center; gap: 10px; margin-bottom: 12px; letter-spacing: 1px; }
        .footer-subtitle { color: var(--text-muted); font-size: 14px; font-weight: 400; margin-bottom: 8px; }
        .footer-copy { color: rgba(148, 163, 184, 0.5); font-size: 12px; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <a href="dashboard.php" class="brand"><img src="images/Aetms.png" alt="AETMS Logo" style="height: 45px; width: auto; object-fit: contain;"> AETMS</a>
        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link active"><i class="fas fa-border-all"></i> Command Center</a></li>
            <li class="nav-item"><a href="dispatch.php" class="nav-link"><i class="fas fa-headset"></i> Dispatch Console</a></li>
            <li class="nav-item"><a href="fleet_management.php" class="nav-link"><i class="fas <?php echo $ui_icon_fleet; ?>"></i> Fleet Management</a></li>
            <li class="nav-item"><a href="live_tracking.php" class="nav-link"><i class="fas fa-map-location-dot"></i> Live Tracking</a></li>
            <li class="nav-item"><a href="analytics.php" class="nav-link"><i class="fas fa-chart-line"></i> Analytics & Logs</a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> System Settings</a></li>
            <li class="nav-item" style="margin-top: auto; padding-top: 40px;"><a href="logout.php" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Terminate Session</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div class="org-profile">
                <div class="org-info" style="text-align: right;"><h4 style="color: #fff;"><?php echo htmlspecialchars($agency_name); ?></h4><span style="color: <?php echo $ui_color; ?>;"><?php echo htmlspecialchars($service_type); ?></span></div>
                <?php if ($has_custom_logo): ?>
                    <img src="<?php echo htmlspecialchars($_SESSION['agency_logo']); ?>" class="org-avatar" alt="Agency Logo">
                <?php else: ?>
                    <div class="org-avatar" style="text-transform: uppercase;"><?php echo htmlspecialchars($ui_avatar_text); ?></div>
                <?php endif; ?>
            </div>
        </header>

        <div class="dashboard-container">
            <div class="section-header">
                <h2>Global Command Overview</h2>
                <p>Real-time telemetry of fleet positions, personnel status, and urban grid traffic.</p>
            </div>

            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-info">
                        <h3><?php echo $ui_term_dispatch; ?></h3>
                        <div class="value"><?php echo str_pad($active_incidents_count, 2, '0', STR_PAD_LEFT); ?></div>
                        <div class="sub-text"><span style="color: var(--neon-red);"><i class="fas fa-arrow-up"></i> Priority 1</span> En Route</div>
                    </div>
                    <div class="metric-icon icon-red"><i class="fas fa-bullhorn"></i></div>
                </div>
                <div class="metric-card">
                    <div class="metric-info">
                        <h3><?php echo $ui_term_fleet; ?></h3>
                        <div class="value"><?php echo $deployed_fleet; ?> <span style="font-size: 20px; color: var(--text-muted);">/ <?php echo $total_fleet; ?></span></div>
                        <div class="sub-text">Active Units Deployed</div>
                    </div>
                    <div class="metric-icon" style="background: rgba(14, 165, 233, 0.1); color: var(--neon-blue); border: 1px solid rgba(14, 165, 233, 0.2);"><i class="fas <?php echo $ui_icon_fleet; ?>"></i></div>
                </div>
                <div class="metric-card">
                    <div class="metric-info">
                        <h3>Active Personnel</h3>
                        <div class="value"><?php echo $active_personnel; ?> <span style="font-size: 20px; color: var(--text-muted);">/ <?php echo $total_personnel; ?></span></div>
                        <div class="sub-text">Officers Currently On Duty</div>
                    </div>
                    <div class="metric-icon icon-green"><i class="fas fa-users"></i></div>
                </div>
                <div class="metric-card">
                    <div class="metric-info">
                        <h3>Base Perimeter Traffic</h3>
                        <div class="value" style="color: var(--warning-yellow);">High</div>
                        <div class="sub-text">+6.5m Delay (Routing Active)</div>
                    </div>
                    <div class="metric-icon icon-yellow"><i class="fas fa-traffic-light"></i></div>
                </div>
            </div>

            <div class="content-grid">
                <div style="display: flex; gap: 24px; overflow: hidden;">
                    <div class="panel" style="flex: 2; overflow: hidden;">
                        <div class="panel-title">Received Calls Trend</div>
                        <div style="height: 250px; position: relative; width: 100%;">
                            <canvas id="receivedCallsChart"></canvas>
                        </div>
                    </div>
                    <div class="panel" style="flex: 1; overflow: hidden;">
                        <div class="panel-title">Efficiency</div>
                        <div style="height: 250px; position: relative; width: 100%;">
                            <canvas id="efficiencyRadar"></canvas>
                        </div>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-title">Average Respond Time</div>
                    <div class="progress-group">
                        <div class="progress-header"><span>Critical (Priority 1)</span><span style="color: var(--neon-purple);">4.3 s</span></div>
                        <div class="progress-track"><div class="progress-fill" style="width: 25%; background: var(--neon-purple); color: var(--neon-purple);"></div></div>
                    </div>
                    <div class="progress-group">
                        <div class="progress-header"><span>Standard Routing</span><span style="color: var(--neon-red);">2.1 m</span></div>
                        <div class="progress-track"><div class="progress-fill" style="width: 45%; background: var(--neon-red); color: var(--neon-red);"></div></div>
                    </div>
                    <div class="progress-group" style="margin-bottom: 30px;">
                        <div class="progress-header"><span>AETMS Preemption Active</span><span style="color: var(--success-green);">1.1 m</span></div>
                        <div class="progress-track"><div class="progress-fill" style="width: 85%; background: var(--success-green); color: var(--success-green);"></div></div>
                    </div>
                    <div style="display: flex; justify-content: space-between; border-top: 1px solid var(--border-color); padding-top: 20px;">
                        <div style="text-align: center;">
                            <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase;">Medical</div>
                            <div style="font-size: 24px; font-weight: 700; color: var(--neon-purple); border-bottom: 3px solid var(--neon-purple);">20</div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase;">Fire</div>
                            <div style="font-size: 24px; font-weight: 700; color: var(--neon-red); border-bottom: 3px solid var(--neon-red);">10</div>
                        </div>
                        <div style="text-align: center;">
                            <div style="font-size: 11px; color: var(--text-muted); text-transform: uppercase;">Police</div>
                            <div style="font-size: 24px; font-weight: 700; color: var(--success-green); border-bottom: 3px solid var(--success-green);">25</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="content-grid">
                <div style="display: flex; flex-direction: column; gap: 24px; min-width: 0;">
                    
                    <div class="panel" style="padding: 0; overflow: hidden; display: flex; flex-direction: column; height: 350px;">
                        <div class="panel-title" style="padding: 20px 20px 0 20px; z-index: 10;">Live Grid Telemetry</div>
                        <div id="mainTelemetryMap" style="flex: 1; width: 100%; z-index: 1; background: #0f172a;"></div>
                    </div>

                    <div class="panel" style="overflow: hidden; width: 100%;">
                        <div class="panel-title">
                            Live Fleet & Personnel Tracking
                            <a href="fleet_management.php" style="font-size: 14px; color: <?php echo $ui_color; ?>; text-decoration: none;">Manage Fleet <i class="fas fa-arrow-right" style="margin-left: 5px;"></i></a>
                        </div>
                        <div style="overflow-x: auto; width: 100%;">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Assigned Personnel</th>
                                        <th>Unit Callsign</th>
                                        <th>Status & Routing</th>
                                        <th>Current GPS Coordinates</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(empty($active_fleet_table)): ?>
                                        <tr><td colspan="4" style="text-align: center; color: var(--text-muted); padding: 20px;">No units currently deployed on active emergencies.</td></tr>
                                    <?php else: ?>
                                        <?php foreach($active_fleet_table as $fleet): 
                                            // Handle Dummy Data gracefully for drivers
                                            $img_src = !empty($fleet['img']) ? htmlspecialchars($fleet['img']) : 'https://ui-avatars.com/api/?name='.urlencode($fleet['assigned_personnel']).'&background=random&color=fff';
                                            $rfid = !empty($fleet['rfid']) ? htmlspecialchars($fleet['rfid']) : 'SYS-AUTO';
                                        ?>
                                        <tr>
                                            <td>
                                                <div class="driver-profile">
                                                    <div class="driver-avatar" style="overflow:hidden;"><img src="<?php echo $img_src; ?>" style="width:100%; height:100%; object-fit:cover;"></div>
                                                    <div><div style="font-weight: 500; color: #fff;"><?php echo htmlspecialchars($fleet['assigned_personnel']); ?></div><div style="font-size: 12px; color: var(--text-muted);">RFID: #<?php echo $rfid; ?></div></div>
                                                </div>
                                            </td>
                                            <td><i class="fas <?php echo $ui_icon_fleet; ?>" style="color: <?php echo $ui_color; ?>; margin-right: 5px;"></i> <?php echo htmlspecialchars($fleet['assigned_unit']); ?></td>
                                            <td><span class="badge badge-active" style="margin-bottom: 4px;">Code 3 Response</span><br><span style="font-size: 11px; color: var(--text-muted);"><i class="fas fa-route"></i> <?php echo htmlspecialchars($fleet['location_desc']); ?></span></td>
                                            <td style="font-family: monospace; color: var(--neon-blue);"><?php echo number_format($fleet['lat'], 4); ?>° N, <?php echo number_format($fleet['lng'], 4); ?>° E<br><span style="color: var(--text-muted); font-size: 11px;">Live Telemetry</span></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="panel" style="width:1550px; overflow: hidden;">
                        <div class="panel-title">Latest Incoming Dispatches 
                            <a href="dispatch.php" style="font-size: 14px; color: var(--agency-color); text-decoration: none;"><i class="fas fa-plus-circle"></i> New</a>
                        </div>
                        <div class="call-logs-wrapper" id="callLogsWrapper">
                            
                            <?php if(empty($recent_dispatches)): ?>
                                <div style="padding: 20px; color: var(--text-muted); width: 100%; text-align: center;">No recent dispatches. The grid is quiet.</div>
                            <?php else: ?>
                                <?php foreach($recent_dispatches as $disp): 
                                    // Time calculation
                                    $time_diff = time() - strtotime($disp['created_at']);
                                    if ($time_diff < 60) $time_ago = "Just Now";
                                    elseif ($time_diff < 3600) $time_ago = floor($time_diff / 60) . " Min Ago";
                                    elseif ($time_diff < 86400) $time_ago = floor($time_diff / 3600) . " Hr Ago";
                                    else $time_ago = floor($time_diff / 86400) . " Days Ago";

                                    // FIXED: SEVERITY ICON GENERATOR (Replaces Civilian PFP)
                                    if (strpos($disp['severity'], 'Priority 1') !== false) {
                                        $icon_color = 'var(--neon-red)';
                                        $icon_bg = 'rgba(239, 68, 68, 0.15)';
                                        $icon_class = 'fa-exclamation-triangle';
                                    } elseif (strpos($disp['severity'], 'Priority 2') !== false) {
                                        $icon_color = 'var(--warning-yellow)';
                                        $icon_bg = 'rgba(245, 158, 11, 0.15)';
                                        $icon_class = 'fa-exclamation';
                                    } else {
                                        $icon_color = '#ffffff'; // White for Priority 3
                                        $icon_bg = 'rgba(255, 255, 255, 0.1)';
                                        $icon_class = 'fa-info';
                                    }

                                    $avatar_html = '<div class="caller-img" style="display: flex; align-items: center; justify-content: center; font-size: 22px; color: ' . $icon_color . '; background: ' . $icon_bg . '; border: 1px solid ' . $icon_color . '; box-shadow: 0 0 10px ' . $icon_bg . ';"><i class="fas ' . $icon_class . '"></i></div>';

                                    // Dynamic Badge logic based on DB status and severity
                                    if ($disp['status'] === 'Active') {
                                        if (strpos($disp['severity'], 'Priority 1') !== false) {
                                            $badge_class = 'badge-active'; 
                                            $badge_text = 'CRITICAL';
                                        } else {
                                            $badge_class = 'badge-offline';
                                            $badge_text = 'DISPATCHED';
                                        }
                                    } else {
                                        $badge_class = 'badge-standby';
                                        $badge_text = 'RESOLVED';
                                    }
                                ?>
                                <div class="caller-log">
                                    <?php echo $avatar_html; ?>
                                    <div style="flex: 1; min-width: 0;">
                                        <div class="caller-info">
                                            <h4 style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?php echo htmlspecialchars($disp['caller_name']); ?></h4>
                                            <p style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="<?php echo htmlspecialchars($disp['incident_type'] . ' at ' . $disp['location_desc']); ?>">
                                                <?php echo htmlspecialchars($disp['incident_type']); ?><br>
                                                <span style="font-size: 11px; opacity: 0.7;"><?php echo htmlspecialchars($disp['location_desc']); ?></span>
                                            </p>
                                        </div>
                                        <div class="caller-meta">
                                            <span style="color: var(--text-main); font-weight: 500; font-size: 10px;"><i class="far fa-clock"></i> <?php echo $time_ago; ?> <span style="color: <?php echo $ui_color; ?>; margin-left: 5px;"><?php echo htmlspecialchars($disp['assigned_unit']); ?></span></span>
                                            <span class="badge <?php echo $badge_class; ?>"><?php echo $badge_text; ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                        </div>
                    </div>

                </div>

                <div style="display: flex; flex-direction: column; gap: 24px;">
                    <div class="panel" style="padding: 0; display: flex; flex-direction: column; overflow: hidden;">
                        <div class="panel-title" style="margin-bottom: 0; padding: 20px 20px 10px 20px; z-index: 10;">HQ Perimeter Traffic</div>
                        <div id="trafficMiniMap" style="height: 180px; width: 100%; z-index: 1; border-bottom: 1px solid var(--border-color);"></div>
                        <div style="padding: 15px;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                                <span style="font-size: 13px;"><div style="display:inline-block; width:10px; height:10px; background:#ef4444; border-radius:50%; margin-right:5px;"></div> Main Arterial Road</span>
                                <span style="color: var(--neon-red); font-size: 12px; font-weight: bold;">Severe</span>
                            </div>
                            <div style="display: flex; align-items: center; justify-content: space-between;">
                                <span style="font-size: 13px;"><div style="display:inline-block; width:10px; height:10px; background:#f59e0b; border-radius:50%; margin-right:5px;"></div> Secondary Route</span>
                                <span style="color: var(--warning-yellow); font-size: 12px; font-weight: bold;">Moderate</span>
                            </div>
                        </div>
                    </div>

                    <div class="panel">
                        <div class="panel-title" style="margin-bottom: 10px;"><?php echo $eq_title; ?> <i class="fas fa-box-open" style="color: var(--text-muted);"></i></div>
                        <ul style="list-style: none; padding: 0; margin: 0;">
                            <li style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid var(--border-color);"><span style="color: var(--text-main); font-size: 14px;"><?php echo $eq_1[0]; ?></span><span style="color: <?php echo $eq_1[2]; ?>; font-weight: 600; font-size: 14px;"><?php echo $eq_1[1]; ?></span></li>
                            <li style="display: flex; justify-content: space-between; padding: 12px 0; border-bottom: 1px solid var(--border-color);"><span style="color: var(--text-main); font-size: 14px;"><?php echo $eq_2[0]; ?></span><span style="color: <?php echo $eq_2[2]; ?>; font-weight: 600; font-size: 14px;"><?php echo $eq_2[1]; ?></span></li>
                            <li style="display: flex; justify-content: space-between; padding: 12px 0;"><span style="color: var(--text-main); font-size: 14px;"><?php echo $eq_3[0]; ?></span><span style="color: <?php echo $eq_3[2]; ?>; font-weight: 600; font-size: 14px;"><?php echo $eq_3[1]; ?></span></li>
                        </ul>
                    </div>
                </div>
            </div>

            <footer class="dashboard-footer">
                <div class="footer-brand">
                    <img src="images/Aetms.png" alt="AETMS Logo" style="height: 35px; width: auto; object-fit: contain;"> AETMS
                </div>
                <div class="footer-subtitle">Advance Emergency Traffic Management System.</div>
                <div class="footer-copy">&copy; <?php echo date('Y'); ?> All Rights Reserved.</div>
            </footer>
        </div>
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        Chart.defaults.color = '#94a3b8'; 
        Chart.defaults.font.family = "'Poppins', sans-serif";

        const ctxLine = document.getElementById('receivedCallsChart').getContext('2d');
        new Chart(ctxLine, {
            type: 'line',
            data: {
                labels: ['24:00', '02:00', '04:00', '06:00'],
                datasets: [
                    { label: 'Police', data: [5, 45, 60, 110], borderColor: '#8b5cf6', backgroundColor: 'rgba(139, 92, 246, 0.1)', borderWidth: 3, tension: 0.4, fill: true, pointRadius: 0 },
                    { label: 'Fire', data: [0, 15, 20, 50], borderColor: '#ef4444', backgroundColor: 'rgba(239, 68, 68, 0.1)', borderWidth: 3, tension: 0.4, fill: true, pointRadius: 0 },
                    { label: 'Rescue', data: [10, 80, 120, 220], borderColor: '#10b981', backgroundColor: 'rgba(16, 185, 129, 0.1)', borderWidth: 3, tension: 0.4, fill: true, pointRadius: 0 }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { x: { grid: { display: false } }, y: { grid: { color: 'rgba(255,255,255,0.05)' }, border: { display: false } } } }
        });

        const ctxRadar = document.getElementById('efficiencyRadar').getContext('2d');
        new Chart(ctxRadar, {
            type: 'radar',
            data: {
                labels: ['Availability', 'Time', 'Saved People', 'Supplies'],
                datasets: [{ data: [85, 70, 90, 80], backgroundColor: 'rgba(139, 92, 246, 0.3)', borderColor: '#8b5cf6', pointBackgroundColor: '#8b5cf6', borderWidth: 2 }, 
                           { data: [60, 50, 40, 70], backgroundColor: 'rgba(239, 68, 68, 0.3)', borderColor: '#ef4444', pointBackgroundColor: '#ef4444', borderWidth: 2 }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { r: { angleLines: { color: 'rgba(255,255,255,0.1)' }, grid: { color: 'rgba(255,255,255,0.1)' }, pointLabels: { color: '#94a3b8', font: { size: 10 } }, ticks: { display: false } } } }
        });

        const darkTilesUrl = 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png';
        const tileOptions = { maxZoom: 19 };
        
        <?php if(!empty($active_fleet_table)): ?>
            const kalyaniCoords = [<?php echo $active_fleet_table[0]['lat']; ?>, <?php echo $active_fleet_table[0]['lng']; ?>]; 
        <?php else: ?>
            const kalyaniCoords = [22.9784, 88.4336]; 
        <?php endif; ?>

        var mainMap = L.map('mainTelemetryMap', { zoomControl: false }).setView(kalyaniCoords, 14);
        L.tileLayer(darkTilesUrl, tileOptions).addTo(mainMap);
        var hqIcon = L.divIcon({ className: 'custom-hq-icon', iconSize: [16, 16], iconAnchor: [8, 8] });
        L.marker(kalyaniCoords, {icon: hqIcon}).addTo(mainMap).bindPopup('<b><?php echo htmlspecialchars($agency_name); ?></b><br>Command Center');
        
        // Plot the actual active fleet on the map
        <?php foreach($active_fleet_table as $f): ?>
            var unitIcon = L.divIcon({ className: 'custom-unit-icon', html: '<i class="fas <?php echo $ui_icon_fleet; ?>"></i>', iconSize: [24, 24], iconAnchor: [12, 12] });
            L.marker([<?php echo $f['lat']; ?>, <?php echo $f['lng']; ?>], {icon: unitIcon}).addTo(mainMap).bindPopup('<?php echo htmlspecialchars($f['assigned_unit']); ?> (Code 3)');
            L.polyline([[kalyaniCoords[0], kalyaniCoords[1]], [<?php echo $f['lat']; ?>, <?php echo $f['lng']; ?>]], {color: '<?php echo $ui_hex; ?>', weight: 3, opacity: 0.6, dashArray: '5, 10'}).addTo(mainMap);
        <?php endforeach; ?>

        var trafficMap = L.map('trafficMiniMap', { zoomControl: false, scrollWheelZoom: false, dragging: false }).setView(kalyaniCoords, 14);
        L.tileLayer(darkTilesUrl, tileOptions).addTo(trafficMap);
        L.marker(kalyaniCoords, {icon: hqIcon}).addTo(trafficMap);
        L.polyline([[kalyaniCoords[0], kalyaniCoords[1]], [kalyaniCoords[0]-0.0034, kalyaniCoords[1]-0.0036], [kalyaniCoords[0]-0.0074, kalyaniCoords[1]-0.0056]], {color: '#ef4444', weight: 6, opacity: 0.8}).addTo(trafficMap);
        L.polyline([[kalyaniCoords[0], kalyaniCoords[1]], [kalyaniCoords[0]+0.0026, kalyaniCoords[1]-0.0036], [kalyaniCoords[0]+0.0066, kalyaniCoords[1]-0.0086]], {color: '#f59e0b', weight: 6, opacity: 0.8}).addTo(trafficMap);

        const scrollContainer = document.getElementById('callLogsWrapper');
        if (scrollContainer) {
            scrollContainer.addEventListener('wheel', (evt) => {
                evt.preventDefault(); 
                scrollContainer.scrollLeft += evt.deltaY;
            });
        }
    </script>
</body>
</html>
<?php ob_end_flush(); ?>