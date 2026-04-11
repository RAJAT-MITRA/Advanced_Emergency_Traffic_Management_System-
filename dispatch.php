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

// ---------------------------------------------------------
// CONNECT TO MYSQL DATABASE
// ---------------------------------------------------------
$mysqli = new mysqli("localhost", "root", "", "aenamts");
if ($mysqli->connect_error) { die("Database connection failed: " . $mysqli->connect_error); }

// ------------------------------------------------------------------
// 1. THE SILENT AJAX POLLER (Checks for MDT Updates automatically)
// ------------------------------------------------------------------
if (isset($_GET['ajax_poll'])) {
    $res = $mysqli->query("SELECT id, status FROM Incidents WHERE user_id = $user_id AND status IN ('Active', 'Clearance Requested')");
    $state_string = "";
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $state_string .= $row['id'] . $row['status'];
        }
    }
    header("Content-Type: application/json");
    echo json_encode(['hash' => md5($state_string)]);
    exit();
}

// ---------------------------------------------------------
// DYNAMIC DEPARTMENT-SPECIFIC LOGIC
// ---------------------------------------------------------
$incident_types = [];
$dummy_fleet = [];
$dummy_staff = [];

if (strpos($service_type, 'Law Enforcement') !== false) {
    $ui_icon_main = 'fa-shield-halved';
    $ui_icon_fleet = 'fa-car-side';
    $ui_color = 'var(--neon-blue)';
    $ui_hex = '#0ea5e9';
    $default_lat = 22.9750; $default_lng = 88.4340;
    
    $incident_types = ['Violent Crime / Assault', 'Armed Robbery in Progress', 'Severe Traffic Collision', 'Public Disturbance / Riot', 'Active Hostage Situation'];
    $dummy_fleet = [
        ['callsign' => 'AIR-1', 'type' => 'Police Helicopter'],
        ['callsign' => 'SWAT-01', 'type' => 'Armored Tactical Unit'],
        ['callsign' => 'MUTUAL-AID-KLY', 'type' => 'Neighboring Precinct']
    ];
    $dummy_staff = [
        ['name' => 'Air Support Pilot', 'rfid' => 'AIR-01'],
        ['name' => 'Tactical Commander', 'rfid' => 'SWAT-99'],
        ['name' => 'Reserve Officer', 'rfid' => 'RES-05']
    ];
} elseif (strpos($service_type, 'Fire') !== false) {
    $ui_icon_main = 'fa-fire-extinguisher';
    $ui_icon_fleet = 'fa-truck-fast';
    $ui_color = '#f59e0b'; 
    $ui_hex = '#f59e0b';
    $default_lat = 22.9784; $default_lng = 88.4336;
    
    $incident_types = ['Major Structural Fire', 'Vehicle Fire', 'Hazardous Materials Spill', 'Search & Rescue Operation', 'Wildfire / Brush Fire'];
    $dummy_fleet = [
        ['callsign' => 'LADDER-99', 'type' => 'Aerial Ladder Truck'],
        ['callsign' => 'HAZMAT-1', 'type' => 'Hazmat Response Unit'],
        ['callsign' => 'MUTUAL-AID-F', 'type' => 'Neighboring Fire Dept']
    ];
    $dummy_staff = [
        ['name' => 'Hazmat Specialist', 'rfid' => 'HAZ-01'],
        ['name' => 'Rescue Battalion Chief', 'rfid' => 'RES-C'],
        ['name' => 'Volunteer Firefighter', 'rfid' => 'VOL-01']
    ];
} else {
    $ui_icon_main = 'fa-truck-medical';
    $ui_icon_fleet = 'fa-ambulance';
    $ui_color = 'var(--neon-red)';
    $ui_hex = '#ef4444';
    $default_lat = 22.9920; $default_lng = 88.4480;
    
    $incident_types = ['Cardiac Arrest', 'Severe Trauma / Hemorrhage', 'Vehicle Collision Injuries', 'Acute Respiratory Distress', 'Mass Casualty Incident'];
    $dummy_fleet = [
        ['callsign' => 'MEDEVAC-1', 'type' => 'Airlift Helicopter'],
        ['callsign' => 'RESCUE-2', 'type' => 'Heavy Rescue Ambulance'],
        ['callsign' => 'MUTUAL-AID-M', 'type' => 'Neighboring Hospital Unit']
    ];
    $dummy_staff = [
        ['name' => 'Flight Medic', 'rfid' => 'AIR-MED'],
        ['name' => 'Trauma Surgeon', 'rfid' => 'SURG-1'],
        ['name' => 'Reserve Paramedic', 'rfid' => 'RES-P']
    ];
}

// Auto-create Incidents table
$mysqli->query("CREATE TABLE IF NOT EXISTS Incidents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    caller_name VARCHAR(100),
    incident_type VARCHAR(100),
    severity VARCHAR(50),
    location_desc VARCHAR(255),
    lat DECIMAL(10, 6),
    lng DECIMAL(10, 6),
    assigned_unit VARCHAR(50),
    assigned_personnel VARCHAR(100),
    status VARCHAR(50) DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// ---------------------------------------------------------
// 2. HANDLE FORM SUBMISSIONS (FIXED DOUBLING BUG)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'new_dispatch') {
        $caller = htmlspecialchars($_POST['caller_name']);
        $type = htmlspecialchars($_POST['incident_type']);
        $severity = htmlspecialchars($_POST['severity']);
        $loc_desc = htmlspecialchars($_POST['location_desc']);
        $lat = floatval($_POST['lat']);
        $lng = floatval($_POST['lng']);
        $unit = htmlspecialchars($_POST['assigned_unit']);
        $personnel = htmlspecialchars($_POST['assigned_personnel']);

        $stmt = $mysqli->prepare("INSERT INTO Incidents (user_id, caller_name, incident_type, severity, location_desc, lat, lng, assigned_unit, assigned_personnel) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssssdss", $user_id, $caller, $type, $severity, $loc_desc, $lat, $lng, $unit, $personnel);
        $stmt->execute();
        $stmt->close();

        $stmt2 = $mysqli->prepare("UPDATE Vehicles SET status = 'Deployed' WHERE callsign = ? AND user_id = ?");
        $stmt2->bind_param("si", $unit, $user_id);
        $stmt2->execute();
        $stmt2->close();
        
        $stmt3 = $mysqli->prepare("UPDATE Personnel SET status = 'On Duty' WHERE name = ? AND user_id = ?");
        $stmt3->bind_param("si", $personnel, $user_id);
        $stmt3->execute();
        $stmt3->close();

        // Save message to session and redirect cleanly
        $_SESSION['flash_msg'] = "<div class='flash-alert'><i class='fas fa-satellite-dish'></i> Dispatch Signal Sent to $unit ($personnel). Preemption routing active.</div>";
        header("Location: dispatch.php");
        exit();
    }

    if (isset($_POST['action']) && $_POST['action'] === 'resolve_incident') {
        $inc_id = intval($_POST['incident_id']);
        $unit = htmlspecialchars($_POST['assigned_unit']);
        $personnel = htmlspecialchars($_POST['assigned_personnel']);

        $mysqli->query("UPDATE Incidents SET status = 'Resolved' WHERE id = $inc_id AND user_id = $user_id");
        
        $stmt2 = $mysqli->prepare("UPDATE Vehicles SET status = 'Available' WHERE callsign = ? AND user_id = ?");
        $stmt2->bind_param("si", $unit, $user_id);
        $stmt2->execute();
        $stmt2->close();
        
        $stmt3 = $mysqli->prepare("UPDATE Personnel SET status = 'Available' WHERE name = ? AND user_id = ?");
        $stmt3->bind_param("si", $personnel, $user_id);
        $stmt3->execute();
        $stmt3->close();

        // Save message to session and redirect cleanly
        $_SESSION['flash_msg'] = "<div class='flash-alert' style='color: var(--success-green); border-color: var(--success-green); background: rgba(16, 185, 129, 0.15);'><i class='fas fa-check-circle'></i> Incident #$inc_id officially cleared. Personnel returning to Available status.</div>";
        header("Location: dispatch.php");
        exit();
    }
}

// Fetch flash message if it exists, then clear it
$flash_msg = "";
if (isset($_SESSION['flash_msg'])) {
    $flash_msg = $_SESSION['flash_msg'];
    unset($_SESSION['flash_msg']);
}

// ---------------------------------------------------------
// FETCH DATA FOR UI
// ---------------------------------------------------------
$available_vehicles = [];
$v_res = $mysqli->query("SELECT callsign, type FROM Vehicles WHERE user_id = $user_id AND status = 'Available'");
if ($v_res) { while ($row = $v_res->fetch_assoc()) { $row['is_dummy'] = false; $available_vehicles[] = $row; } }
foreach ($dummy_fleet as $df) { $df['is_dummy'] = true; $available_vehicles[] = $df; }

$available_personnel = [];
$p_res = $mysqli->query("SELECT name, rfid FROM Personnel WHERE user_id = $user_id AND status = 'Available'");
if ($p_res) { while ($row = $p_res->fetch_assoc()) { $row['is_dummy'] = false; $available_personnel[] = $row; } }
foreach ($dummy_staff as $ds) { $ds['is_dummy'] = true; $available_personnel[] = $ds; }

// UPDATED QUERY: Now fetches both 'Active' AND 'Clearance Requested' & creates a baseline Hash
$active_incidents = [];
$current_state_string = "";
$i_res = $mysqli->query("SELECT * FROM Incidents WHERE user_id = $user_id AND status IN ('Active', 'Clearance Requested') ORDER BY created_at DESC");
if ($i_res) { 
    while ($row = $i_res->fetch_assoc()) { 
        $active_incidents[] = $row; 
        $current_state_string .= $row['id'] . $row['status'];
    } 
}
$baseline_hash = md5($current_state_string); // Used by JS below

$dispatch_history = [];
$h_res = $mysqli->query("SELECT * FROM Incidents WHERE user_id = $user_id AND status = 'Resolved' ORDER BY created_at DESC LIMIT 15");
if ($h_res) { while ($row = $h_res->fetch_assoc()) { $dispatch_history[] = $row; } }

$ui_avatar_text = substr($agency_name, 0, 2);
$has_custom_logo = isset($_SESSION['agency_logo']) && file_exists($_SESSION['agency_logo']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | Dispatch Console</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap');

        :root {
            --bg-base: #03060a; --bg-surface: #0b1320; --bg-panel: rgba(15, 23, 42, 0.7);
            --neon-red: #ef4444; --neon-blue: #0ea5e9; --warning-yellow: #f59e0b; --success-green: #10b981; 
            --text-main: #f8fafc; --text-muted: #94a3b8; --border-color: rgba(255, 255, 255, 0.08);
            --agency-color: <?php echo $ui_hex; ?>;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background-color: var(--bg-base); color: var(--text-main); display: flex; height: 100vh; overflow: hidden; }

        ::-webkit-scrollbar { width: 8px; height: 8px; }
        ::-webkit-scrollbar-track { background: var(--bg-base); }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 4px; }
        body { background-image: radial-gradient(circle at 15% 30%, rgba(14, 165, 233, 0.03), transparent 30%), radial-gradient(circle at 85% 30%, rgba(239, 68, 68, 0.03), transparent 30%); }

        /* SIDEBAR */
        .sidebar { width: 260px; background-color: var(--bg-surface); border-right: 1px solid var(--border-color); display: flex; flex-direction: column; padding: 24px; z-index: 10; box-shadow: 5px 0 25px rgba(0,0,0,0.5); }
        .brand { font-size: 24px; font-weight: 700; display: flex; align-items: center; gap: 12px; color: var(--text-main); margin-bottom: 40px; text-decoration: none; }
        .nav-menu { list-style: none; flex: 1; }
        .nav-item { margin-bottom: 8px; }
        .nav-link { display: flex; align-items: center; gap: 15px; padding: 14px 20px; color: var(--text-muted); text-decoration: none; border-radius: 8px; transition: 0.3s; border-left: 3px solid transparent; font-weight: 500; }
        .nav-link.active { background-color: rgba(<?php echo hexdec(substr($ui_hex, 1, 2)); ?>, <?php echo hexdec(substr($ui_hex, 3, 2)); ?>, <?php echo hexdec(substr($ui_hex, 5, 2)); ?>, 0.1); color: var(--agency-color); border-left: 3px solid var(--agency-color); }
        .nav-link:hover:not(.active) { background-color: rgba(255,255,255,0.05); color: var(--text-main); border-left: 3px solid var(--success-green); }
        .logout-btn { color: var(--neon-red); background: rgba(239, 68, 68, 0.05); }

        /* MAIN CONTENT & HEADER */
        .main-content { flex: 1; display: flex; flex-direction: column; overflow-y: auto; position: relative; }
        
        .top-header { height: 100px; padding: 0 50px; display: flex; justify-content: space-between; align-items: center; background: rgba(11, 19, 32, 0.8); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.05); position: sticky; top: 0; z-index: 50; }
        
        .org-profile { display: flex; align-items: center; gap: 15px; }
        .org-avatar { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 16px; color: #fff; background: var(--agency-color); object-fit: cover;}

        .flash-alert { background: rgba(239, 68, 68, 0.15); border: 1px solid var(--neon-red); color: var(--neon-red); padding: 12px 20px; border-radius: 8px; margin: 20px 40px 0 40px; display: flex; align-items: center; gap: 10px; font-weight: 500; font-size: 14px; animation: fadeOut 8s forwards; }
        @keyframes fadeOut { 0% { opacity: 1; } 90% { opacity: 1; } 100% { opacity: 0; display: none; } }

        .dashboard-container { padding: 40px; display: flex; flex-direction: column; gap: 24px; }
        .section-header h2 { font-size: 28px; font-weight: 600; margin-bottom: 5px; }
        .section-header p { color: var(--text-muted); font-size: 14px; }

        .dispatch-grid { display: grid; grid-template-columns: 1fr 450px; gap: 24px; min-height: 550px; align-items: stretch; }
        .panel { background: var(--bg-panel); border: 1px solid var(--border-color); border-radius: 16px; padding: 24px; backdrop-filter: blur(10px); display: flex; flex-direction: column; }
        .panel-title { font-size: 16px; font-weight: 600; text-transform: uppercase; color: #fff; margin-bottom: 20px; display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-color); padding-bottom: 10px;}

        /* MAP */
        #dispatchMap { flex: 1; width: 100%; min-height: 450px; border-radius: 8px; border: 1px solid var(--border-color); z-index: 1; background: #0f172a; cursor: crosshair; }
        
        /* FORM ELEMENTS */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 15px; }
        .form-group.full { grid-column: 1 / -1; }
        .form-label { font-size: 11px; color: var(--text-muted); font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .form-control { background: rgba(0,0,0,0.4); border: 1px solid var(--border-color); padding: 12px 15px; border-radius: 8px; color: #fff; font-size: 13px; outline: none; transition: 0.3s; width: 100%; }
        .form-control:focus { border-color: var(--agency-color); box-shadow: 0 0 0 3px rgba(<?php echo hexdec(substr($ui_hex, 1, 2)); ?>, <?php echo hexdec(substr($ui_hex, 3, 2)); ?>, <?php echo hexdec(substr($ui_hex, 5, 2)); ?>, 0.15); }
        .form-control[readonly] { background: rgba(255,255,255,0.02); color: var(--text-muted); }

        .btn-dispatch { background: var(--neon-red); color: #fff; border: none; padding: 16px; border-radius: 8px; font-weight: 700; font-size: 15px; cursor: pointer; transition: 0.3s; width: 100%; display: flex; align-items: center; justify-content: center; gap: 10px; text-transform: uppercase; letter-spacing: 1px; margin-top: auto;}
        .btn-dispatch:hover { filter: brightness(1.2); box-shadow: 0 0 20px rgba(239, 68, 68, 0.4); }

        .btn-resolve { background: transparent; border: 1px solid var(--text-muted); color: var(--text-muted); padding: 8px 12px; border-radius: 6px; font-size: 12px; font-weight: 600; cursor: pointer; transition: 0.3s; }
        .btn-resolve:hover { background: rgba(255,255,255,0.1); color: #fff; }
        
        .btn-approve { background: var(--warning-yellow); color: #000; border: none; padding: 8px 12px; border-radius: 6px; font-size: 12px; font-weight: 700; cursor: pointer; transition: 0.3s; box-shadow: 0 0 10px rgba(245, 158, 11, 0.4); }
        .btn-approve:hover { filter: brightness(1.1); transform: scale(1.05); }
        
        .btn-locate { background: rgba(14, 165, 233, 0.1); border: 1px solid var(--neon-blue); color: var(--neon-blue); padding: 12px 15px; border-radius: 8px; font-weight: 600; cursor: pointer; transition: 0.3s; white-space: nowrap; display: flex; align-items: center; gap: 6px; }
        .btn-locate:hover { background: var(--neon-blue); color: #fff; box-shadow: 0 0 15px rgba(14, 165, 233, 0.4); }

        /* TABLE */
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { text-align: left; padding: 15px; color: var(--text-muted); font-size: 11px; border-bottom: 1px solid var(--border-color); text-transform: uppercase; }
        .data-table td { padding: 15px; font-size: 13px; border-bottom: 1px solid rgba(255,255,255,0.03); }
        .data-table tr:hover td { background: rgba(255,255,255,0.02); }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .badge-red { background: rgba(239, 68, 68, 0.15); color: var(--neon-red); border: 1px solid rgba(239, 68, 68, 0.3); }
        .badge-yellow { background: rgba(245, 158, 11, 0.2); color: var(--warning-yellow); border: 1px solid rgba(245, 158, 11, 0.5); }
        .badge-gray { background: rgba(255, 255, 255, 0.1); color: var(--text-muted); border: 1px solid rgba(255,255,255,0.2); }
        
        optgroup { font-weight: bold; color: var(--text-muted); background: #000; }
        option { color: #fff; background: rgba(0,0,0,0.8); }
    </style>
</head>
<body>

    <aside class="sidebar">
        <a href="dashboard.php" class="brand"><img src="images/Aetms.png" alt="AETMS Logo" style="height: 45px; width: auto; object-fit: contain;"> AETMS</a>
        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="fas fa-border-all"></i> Command Center</a></li>
            <li class="nav-item"><a href="dispatch.php" class="nav-link active"><i class="fas fa-headset"></i> Dispatch Console</a></li>
            <li class="nav-item"><a href="fleet_management.php" class="nav-link"><i class="fas <?php echo $ui_icon_fleet; ?>"></i> Fleet Management</a></li>
            <li class="nav-item"><a href="live_tracking.php" class="nav-link"><i class="fas fa-map-location-dot"></i> Live Tracking</a></li>
            <li class="nav-item"><a href="analytics.php" class="nav-link"><i class="fas fa-chart-line"></i> Analytics & Logs</a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> System Settings</a></li>
            <li class="nav-item" style="margin-top: auto; padding-top: 40px;"><a href="logout.php" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Terminate Session</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div>
                <span style="color: var(--neon-red); font-size: 14px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; animation: pulse 2s infinite;">
                    <i class="fas fa-circle" style="font-size: 10px; margin-right: 5px;"></i> CAD System Online
                </span>
            </div>
            
            <div class="org-profile">
                <div class="org-info" style="text-align: right;"><h4 style="color: #fff;"><?php echo htmlspecialchars($agency_name); ?></h4><span style="color: <?php echo $ui_color; ?>;"><?php echo htmlspecialchars($service_type); ?></span></div>
                <?php if ($has_custom_logo): ?>
                    <img src="<?php echo htmlspecialchars($_SESSION['agency_logo']); ?>" class="org-avatar" alt="Agency Logo">
                <?php else: ?>
                    <div class="org-avatar" style="text-transform: uppercase;"><?php echo htmlspecialchars($ui_avatar_text); ?></div>
                <?php endif; ?>
            </div>
        </header>

        <?php echo $flash_msg; ?>

        <div class="dashboard-container">
            <div class="section-header">
                <h2>Incident Dispatch Terminal</h2>
                <p>Search an address to locate coordinates. Assign available units and personnel to initiate AETMS signal preemption.</p>
            </div>

            <div class="dispatch-grid">
                
                <div class="panel" style="padding: 0; overflow: hidden; display: flex; flex-direction: column;">
                    <div class="panel-title" style="margin: 0; padding: 20px 20px 10px 20px; border: none; z-index: 10;">
                        <span><i class="fas fa-crosshairs" style="color: var(--agency-color); margin-right: 8px;"></i> Tactical Map Interface</span>
                        <span style="font-size: 11px; color: var(--text-muted); font-weight: 400; text-transform: none;">*Search address or click map</span>
                    </div>
                    <div id="dispatchMap"></div>
                </div>

                <div class="panel">
                    <div class="panel-title" style="color: var(--neon-red);"><i class="fas fa-file-signature"></i> New Dispatch Order</div>
                    
                    <form action="dispatch.php" method="POST" style="display: flex; flex-direction: column; flex: 1;">
                        <input type="hidden" name="action" value="new_dispatch">
                        
                        <div class="form-group">
                            <label class="form-label">Caller Name / Reporter</label>
                            <input type="text" name="caller_name" class="form-control" placeholder="e.g. Civilian, Automated Alarm..." required>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label">Incident Type</label>
                                <select name="incident_type" class="form-control" required style="cursor: pointer; background-color: rgba(0,0,0,0.8);">
                                    <option value="" disabled selected>Select...</option>
                                    <?php foreach($incident_types as $type): ?>
                                        <option value="<?php echo $type; ?>"><?php echo $type; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Severity Level</label>
                                <select name="severity" class="form-control" required style="cursor: pointer; background-color: rgba(0,0,0,0.8);">
                                    <option value="" disabled selected>Select...</option>
                                    <option value="Priority 1 (Critical)" style="color: var(--neon-red); font-weight: bold;">Priority 1 (Critical)</option>
                                    <option value="Priority 2 (Urgent)" style="color: var(--warning-yellow);">Priority 2 (Urgent)</option>
                                    <option value="Priority 3 (Routine)">Priority 3 (Routine)</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Location Search (Geocoding)</label>
                            <div style="display: flex; gap: 10px;">
                                <input type="text" id="location_desc" name="location_desc" class="form-control" placeholder="e.g. ITI More, Kalyani (Or click map to auto-fill)">
                                <button type="button" id="btn-search-map" class="btn-locate">
                                    <i class="fas fa-search-location"></i> Locate
                                </button>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" style="color: var(--agency-color);">Latitude</label>
                                <input type="text" id="in_lat" name="lat" class="form-control" readonly placeholder="Auto-filled..." required>
                            </div>
                            <div class="form-group">
                                <label class="form-label" style="color: var(--agency-color);">Longitude</label>
                                <input type="text" id="in_lng" name="lng" class="form-control" readonly placeholder="Auto-filled..." required>
                            </div>
                        </div>

                        <div class="form-grid" style="margin-top: 5px;">
                            <div class="form-group">
                                <label class="form-label" style="color: var(--success-green);"><i class="fas fa-truck"></i> Assign Fleet</label>
                                <select name="assigned_unit" class="form-control" required style="cursor: pointer; border-color: var(--success-green); background-color: rgba(0,0,0,0.8);">
                                    <?php if(empty($available_vehicles)): ?>
                                        <option value="" disabled selected>NO FLEET AVAILABLE</option>
                                    <?php else: ?>
                                        <option value="" disabled selected>Select Unit...</option>
                                        <optgroup label="Database Vehicles">
                                            <?php foreach($available_vehicles as $v): ?>
                                                <?php if(!$v['is_dummy']): ?>
                                                    <option value="<?php echo htmlspecialchars($v['callsign']); ?>"><?php echo htmlspecialchars($v['callsign']); ?></option>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </optgroup>
                                        <optgroup label="Virtual / Backup Units">
                                            <?php foreach($available_vehicles as $v): ?>
                                                <?php if($v['is_dummy']): ?>
                                                    <option value="<?php echo htmlspecialchars($v['callsign']); ?>"><?php echo htmlspecialchars($v['callsign']) . " (" . htmlspecialchars($v['type']) . ")"; ?></option>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label" style="color: var(--success-green);"><i class="fas fa-user-shield"></i> Assign Personnel</label>
                                <select name="assigned_personnel" class="form-control" required style="cursor: pointer; border-color: var(--success-green); background-color: rgba(0,0,0,0.8);">
                                    <?php if(empty($available_personnel)): ?>
                                        <option value="" disabled selected>NO STAFF AVAILABLE</option>
                                    <?php else: ?>
                                        <option value="" disabled selected>Select Officer...</option>
                                        <optgroup label="Database Personnel">
                                            <?php foreach($available_personnel as $p): ?>
                                                <?php if(!$p['is_dummy']): ?>
                                                    <option value="<?php echo htmlspecialchars($p['name']); ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </optgroup>
                                        <optgroup label="Support Personnel">
                                            <?php foreach($available_personnel as $p): ?>
                                                <?php if($p['is_dummy']): ?>
                                                    <option value="<?php echo htmlspecialchars($p['name']); ?>"><?php echo htmlspecialchars($p['name']); ?></option>
                                                <?php endif; ?>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                </select>
                            </div>
                        </div>

                        <button type="submit" class="btn-dispatch" <?php if(empty($available_vehicles) || empty($available_personnel)) echo "disabled style='opacity: 0.5; cursor: not-allowed;'"; ?>>
                            Deploy Unit & Activate Preemption
                        </button>
                    </form>
                </div>
            </div>

            <div class="panel">
                <div class="panel-title">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-list" style="color: var(--agency-color);"></i> Active Dispatches
                        <button onclick="window.location.reload();" style="background:transparent; border:none; color:var(--text-muted); cursor:pointer; margin-left: 10px;" title="Refresh Dispatch List"><i class="fas fa-sync-alt"></i></button>
                    </div>
                </div>
                
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Incident Time</th>
                                <th>Type & Severity</th>
                                <th>Location & Coordinates</th>
                                <th>Assigned Unit & Personnel</th>
                                <th>Status</th>
                                <th style="text-align: right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($active_incidents)): ?>
                                <tr><td colspan="6" style="text-align:center; padding: 20px; color: var(--text-muted);">No active emergencies at this time.</td></tr>
                            <?php endif; ?>

                            <?php foreach($active_incidents as $inc): ?>
                            <tr>
                                <td style="font-family: monospace; color: var(--text-muted);"><i class="far fa-clock"></i> <?php echo date('H:i:s', strtotime($inc['created_at'])); ?></td>
                                <td>
                                    <div style="color: #fff; font-weight: 500;"><?php echo htmlspecialchars($inc['incident_type']); ?></div>
                                    <?php 
                                        if(strpos($inc['severity'], 'Priority 1') !== false) echo "<span class='badge badge-red'>P1 Critical</span>";
                                        else echo "<span class='badge badge-yellow'>P2/P3</span>";
                                    ?>
                                </td>
                                <td>
                                    <div style="color: var(--text-main);"><?php echo htmlspecialchars($inc['location_desc']); ?></div>
                                    <div style="font-family: monospace; font-size: 11px; color: var(--agency-color);"><i class="fas fa-map-marker-alt"></i> <?php echo $inc['lat'] . ", " . $inc['lng']; ?></div>
                                </td>
                                <td>
                                    <div style="font-weight: bold; color: var(--text-main);"><i class="fas <?php echo $ui_icon_fleet; ?>" style="color: var(--agency-color); margin-right: 5px;"></i><?php echo htmlspecialchars($inc['assigned_unit']); ?></div>
                                    <div style="font-size: 12px; color: var(--text-muted);"><i class="fas fa-user" style="margin-right: 5px;"></i><?php echo htmlspecialchars($inc['assigned_personnel'] ?? 'Unknown'); ?></div>
                                </td>
                                
                                <td>
                                    <?php if ($inc['status'] === 'Clearance Requested'): ?>
                                        <span class="badge badge-yellow" style="animation: pulse 1.5s infinite;"><i class="fas fa-exclamation-triangle"></i> CLEARANCE PENDING</span>
                                    <?php else: ?>
                                        <span class="badge badge-red" style="animation: pulse 2s infinite;">Code 3 - En Route</span>
                                    <?php endif; ?>
                                </td>

                                <td style="text-align: right;">
                                    <form action="dispatch.php" method="POST">
                                        <input type="hidden" name="action" value="resolve_incident">
                                        <input type="hidden" name="incident_id" value="<?php echo $inc['id']; ?>">
                                        <input type="hidden" name="assigned_unit" value="<?php echo $inc['assigned_unit']; ?>">
                                        <input type="hidden" name="assigned_personnel" value="<?php echo $inc['assigned_personnel']; ?>">
                                        
                                        <?php if ($inc['status'] === 'Clearance Requested'): ?>
                                            <button type="submit" class="btn-approve" onclick="return confirm('Approve clearance and free this unit?');">
                                                <i class="fas fa-check-circle"></i> Approve Clearance
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="btn-resolve" onclick="return confirm('Force clear this incident? The unit and personnel will return to Available status.');">
                                                Force Resolve
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel">
                <div class="panel-title"><i class="fas fa-history" style="color: var(--text-muted);"></i> Dispatch History Archive</div>
                
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Incident Time</th>
                                <th>Type & Severity</th>
                                <th>Location & Coordinates</th>
                                <th>Assigned Unit & Personnel</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if(empty($dispatch_history)): ?>
                                <tr><td colspan="5" style="text-align:center; padding: 20px; color: var(--text-muted);">No history records found.</td></tr>
                            <?php endif; ?>

                            <?php foreach($dispatch_history as $hist): ?>
                            <tr>
                                <td style="font-family: monospace; color: var(--text-muted);"><i class="far fa-clock"></i> <?php echo date('M d, H:i:s', strtotime($hist['created_at'])); ?></td>
                                <td>
                                    <div style="color: #fff; font-weight: 500;"><?php echo htmlspecialchars($hist['incident_type']); ?></div>
                                    <div style="font-size: 11px; color: var(--text-muted);"><?php echo htmlspecialchars($hist['severity']); ?></div>
                                </td>
                                <td>
                                    <div style="color: var(--text-main);"><?php echo htmlspecialchars($hist['location_desc']); ?></div>
                                    <div style="font-family: monospace; font-size: 11px; color: var(--text-muted);"><i class="fas fa-map-marker-alt"></i> <?php echo $hist['lat'] . ", " . $hist['lng']; ?></div>
                                </td>
                                <td>
                                    <div style="font-weight: bold; color: var(--text-main);"><i class="fas <?php echo $ui_icon_fleet; ?>" style="color: var(--text-muted); margin-right: 5px;"></i><?php echo htmlspecialchars($hist['assigned_unit']); ?></div>
                                    <div style="font-size: 12px; color: var(--text-muted);"><i class="fas fa-user" style="margin-right: 5px;"></i><?php echo htmlspecialchars($hist['assigned_personnel'] ?? 'Unknown'); ?></div>
                                </td>
                                <td><span class="badge badge-gray"><i class="fas fa-check-circle" style="margin-right: 4px;"></i> RESOLVED</span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // 1. Initialize Map with Google Hybrid Satellite View
        const satelliteTilesUrl = 'https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}';
        const defaultCoords = [<?php echo $default_lat; ?>, <?php echo $default_lng; ?>];
        
        var map = L.map('dispatchMap').setView(defaultCoords, 13);
        L.tileLayer(satelliteTilesUrl, { 
            maxZoom: 27,
            attribution: '&copy; Google Maps' 
        }).addTo(map);

        // Marker for target selection
        var targetIcon = L.divIcon({
            className: '',
            html: '<div style="color: var(--neon-red); font-size: 32px; text-shadow: 0 0 15px rgba(239,68,68,1);"><i class="fas fa-map-marker-alt"></i></div>',
            iconSize: [32, 32], iconAnchor: [16, 32]
        });
        
        var targetMarker = null;

        // Form Inputs
        const latInput = document.getElementById('in_lat');
        const lngInput = document.getElementById('in_lng');
        const searchInput = document.getElementById('location_desc');
        const btnSearch = document.getElementById('btn-search-map');

        // Function to drop/move pin
        function setPinAndCoordinates(lat, lng) {
            if (targetMarker === null) {
                targetMarker = L.marker([lat, lng], {icon: targetIcon}).addTo(map);
            } else {
                targetMarker.setLatLng([lat, lng]);
            }
            map.setView([lat, lng], 16); 

            latInput.value = lat.toFixed(6);
            lngInput.value = lng.toFixed(6);
            
            latInput.style.borderColor = 'var(--neon-red)';
            lngInput.style.borderColor = 'var(--neon-red)';
            setTimeout(() => {
                latInput.style.borderColor = 'var(--border-color)';
                lngInput.style.borderColor = 'var(--border-color)';
            }, 800);
        }

        // Click Map to drop pin AND auto-fill location
        map.on('click', function(e) {
            let lat = e.latlng.lat;
            let lng = e.latlng.lng;
            setPinAndCoordinates(lat, lng);

            // Reverse Geocoding
            searchInput.value = "Fetching location from satellite...";
            fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`)
                .then(response => response.json())
                .then(data => {
                    if (data && data.display_name) {
                        searchInput.value = data.display_name.split(',').slice(0, 3).join(', '); 
                    } else {
                        searchInput.value = `Map Coordinates: ${lat.toFixed(4)}, ${lng.toFixed(4)}`;
                    }
                })
                .catch(error => {
                    searchInput.value = `Map Coordinate Target: ${lat.toFixed(4)}, ${lng.toFixed(4)}`;
                });
        });

        // Geocoding Search
        btnSearch.addEventListener('click', function() {
            let address = searchInput.value.trim();
            if (!address) {
                alert("Please enter a location name or street to search.");
                return;
            }

            let query = encodeURIComponent(address);
            let btnOriginalHtml = btnSearch.innerHTML;
            btnSearch.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${query}&limit=1`)
                .then(response => response.json())
                .then(data => {
                    if (data && data.length > 0) {
                        let lat = parseFloat(data[0].lat);
                        let lon = parseFloat(data[0].lon);
                        setPinAndCoordinates(lat, lon);
                    } else {
                        alert("Location not found on satellite grid. Please try adding city name or click manually on the map.");
                    }
                })
                .catch(error => {
                    console.error('Error fetching geocode:', error);
                    alert("Network error connecting to satellite grid.");
                })
                .finally(() => {
                    btnSearch.innerHTML = btnOriginalHtml; 
                });
        });

        // Plot existing active incidents on the map
        <?php foreach($active_incidents as $inc): ?>
            <?php 
                // Determine marker color based on status
                $markerColor = ($inc['status'] === 'Clearance Requested') ? 'var(--warning-yellow)' : 'var(--neon-red)'; 
            ?>
            var incIcon = L.divIcon({
                className: '',
                html: '<div style="background: <?php echo $markerColor; ?>; width: 14px; height: 14px; border-radius: 50%; border: 2px solid #fff; box-shadow: 0 0 10px <?php echo $markerColor; ?>; animation: pulse 1s infinite;"></div>',
                iconSize: [14, 14], iconAnchor: [7, 7]
            });
            L.marker([<?php echo $inc['lat']; ?>, <?php echo $inc['lng']; ?>], {icon: incIcon})
             .addTo(map)
             .bindPopup("<b><?php echo htmlspecialchars($inc['incident_type']); ?></b><br>Unit: <?php echo htmlspecialchars($inc['assigned_unit']); ?><br>Status: <?php echo $inc['status']; ?>");
        <?php endforeach; ?>

        // ------------------------------------------------------------------
        // NEW: THE SILENT AJAX POLLER (Checks for MDT clearance requests)
        // ------------------------------------------------------------------
        const baselineHash = "<?php echo $baseline_hash; ?>";
        
        setInterval(() => {
            fetch('dispatch.php?ajax_poll=true')
            .then(response => response.json())
            .then(data => {
                if (data.hash && data.hash !== baselineHash) {
                    // A vehicle requested clearance or status changed! Refreshing silently.
                    window.location.reload();
                }
            })
            .catch(err => console.error("Polling Error:", err));
        }, 2000);

    </script>

    <style>
        @keyframes pulse {
            0% { opacity: 1; }
            50% { opacity: 0.5; }
            100% { opacity: 1; }
        }
    </style>
</body>
</html>
<?php ob_end_flush(); ?>