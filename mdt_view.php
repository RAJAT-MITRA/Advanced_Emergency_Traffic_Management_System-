<?php
// Prevent caching for instant updates
ob_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

session_start();

// THE MDT IS A HARDWARE TERMINAL - NO GATEWAY LOGIN REQUIRED

$agency_name = $_SESSION['agency_name'] ?? 'Unknown Agency';
$hq_service_type = $_SESSION['service_type'] ?? 'Emergency Medical Services (EMS)';

$mysqli = new mysqli("localhost", "root", "", "aenamts");
if ($mysqli->connect_error) { die("Database connection failed."); }

// ------------------------------------------------------------------
// SILENT AJAX POLLER (Checks for MDT clearance & dispatches)
// ------------------------------------------------------------------
if (isset($_GET['ajax_poll'])) {
    $callsign = $mysqli->real_escape_string($_GET['callsign'] ?? '');
    $res = $mysqli->query("SELECT id, status FROM Incidents WHERE assigned_unit = '$callsign' AND status IN ('Active', 'Clearance Requested') ORDER BY created_at DESC LIMIT 1");
    $state_string = "none";
    if ($res && $row = $res->fetch_assoc()) {
        $state_string = $row['id'] . $row['status'];
    }
    header("Content-Type: application/json");
    echo json_encode(['hash' => md5($state_string)]);
    exit();
}

// Initialize local session tracking for Virtual/Dummy unit states
if (!isset($_SESSION['on_scene_ids'])) {
    $_SESSION['on_scene_ids'] = [];
}

// ---------------------------------------------------------
// HANDLE MDT ACTIONS
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        
        if ($_POST['action'] === 'set_unit') {
            $_SESSION['mdt_service'] = htmlspecialchars($_POST['service_type']);
            $_SESSION['mdt_unit'] = htmlspecialchars($_POST['assigned_unit']);
            header("Location: mdt_view.php");
            exit();
        }
        
        if ($_POST['action'] === 'clear_unit') {
            unset($_SESSION['mdt_unit']);
            unset($_SESSION['mdt_service']);
            header("Location: mdt_view.php");
            exit();
        }

        if ($_POST['action'] === 'mark_on_scene') {
            $unit = $_SESSION['mdt_unit'];
            $inc_id = intval($_POST['incident_id']);
            
            // Global update, removed user_id restriction
            $stmt = $mysqli->prepare("UPDATE Vehicles SET status = 'On Scene' WHERE callsign = ?");
            $stmt->bind_param("s", $unit);
            $stmt->execute();
            $stmt->close();
            
            $_SESSION['on_scene_ids'][] = $inc_id;

            header("Location: mdt_view.php");
            exit();
        }

        if ($_POST['action'] === 'request_clearance') {
            $inc_id = intval($_POST['incident_id']);
            $mysqli->query("UPDATE Incidents SET status = 'Clearance Requested' WHERE id = $inc_id");
            header("Location: mdt_view.php");
            exit();
        }
    }
}

// ---------------------------------------------------------
// DYNAMIC THEME LOGIC
// ---------------------------------------------------------
$active_service = $_SESSION['mdt_service'] ?? $hq_service_type;
$is_ems = (strpos($active_service, 'Medical') !== false || strpos($active_service, 'EMS') !== false);

// STARTING LOCATION: JIS College of Engineering, Kalyani
$default_lat = 22.959697; 
$default_lng = 88.447344;

if (strpos($active_service, 'Law Enforcement') !== false) {
    $ui_icon_main = 'fa-shield-halved';
    $ui_color = '#0ea5e9';
    $ui_glow = 'rgba(14, 165, 233, 0.4)';
} elseif (strpos($active_service, 'Fire') !== false) {
    $ui_icon_main = 'fa-fire-extinguisher';
    $ui_color = '#f59e0b'; 
    $ui_glow = 'rgba(245, 158, 11, 0.4)';
} else {
    $ui_icon_main = 'fa-truck-medical';
    $ui_color = '#ef4444';
    $ui_glow = 'rgba(239, 68, 68, 0.4)';
}

// ---------------------------------------------------------
// FETCH DATA FOR CURRENT UNIT
// ---------------------------------------------------------
$mdt_unit = $_SESSION['mdt_unit'] ?? null;
$incident = null;
$vehicle_status = 'Available';

if ($mdt_unit) {
    // Searches globally for the unit regardless of who dispatched it
    $stmt = $mysqli->prepare("SELECT * FROM Incidents WHERE assigned_unit = ? AND status IN ('Active', 'Clearance Requested') ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("s", $mdt_unit);
    $stmt->execute();
    $incident = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt_v = $mysqli->prepare("SELECT status FROM Vehicles WHERE callsign = ?");
    $stmt_v->bind_param("s", $mdt_unit);
    $stmt_v->execute();
    $v_res = $stmt_v->get_result()->fetch_assoc();
    if ($v_res) $vehicle_status = $v_res['status'];
    $stmt_v->close();
} else {
    // CROSS-REFERENCE FIX: Join with Users to grab service_type for precise filtering
    $all_vehicles = [];
    $res = $mysqli->query("SELECT v.callsign, v.type, COALESCE(u.service_type, 'Emergency Medical Services (EMS)') as service_type FROM Vehicles v LEFT JOIN Users u ON v.user_id = u.id");
    if ($res) { while ($row = $res->fetch_assoc()) { $all_vehicles[] = $row; } }
}

$is_on_scene = false;
if ($incident) {
    $is_on_scene = ($vehicle_status === 'On Scene' || in_array($incident['id'], $_SESSION['on_scene_ids']));
}

// Create Baseline Hash for the Silent Poller
$baseline_hash = md5($incident ? ($incident['id'] . $incident['status']) : "none");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Tactical MDT | <?php echo htmlspecialchars($mdt_unit ?? 'Setup'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;500;700;900&family=JetBrains+Mono:wght@400;700&display=swap');

        :root {
            --bg-dark: #020617;
            --glass-bg: rgba(11, 15, 25, 0.95);
            --glass-border: rgba(255, 255, 255, 0.08);
            --neon-red: #ff3b3b;
            --neon-yellow: #fbbf24;
            --neon-green: #10b981;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --agency-color: <?php echo $ui_color; ?>;
            --agency-glow: <?php echo $ui_glow; ?>;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body { 
            background-color: var(--bg-dark); 
            color: var(--text-main); 
            font-family: 'Outfit', sans-serif; 
            height: 100vh; 
            display: flex; 
            flex-direction: column; 
            overflow: hidden;
            user-select: none;
            -webkit-user-select: none;
        }

        /* --- SETUP SCREEN --- */
        .setup-screen { display: flex; align-items: center; justify-content: center; height: 100%; background: radial-gradient(circle at center, #0f172a, #020617); position: relative; z-index: 3000; }
        .setup-box { background: var(--glass-bg); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); padding: 40px; border-radius: 20px; border: 1px solid var(--glass-border); text-align: center; width: 90%; max-width: 450px; box-shadow: 0 25px 50px rgba(0,0,0,0.5), inset 0 0 0 1px rgba(255,255,255,0.05); }
        .setup-box select { width: 100%; padding: 14px; margin: 8px 0 20px 0; background: rgba(0,0,0,0.5); color: #fff; border: 1px solid var(--glass-border); font-size: 15px; font-family: 'Outfit'; outline: none; cursor: pointer; border-radius: 12px; }
        .setup-box select:focus { border-color: var(--agency-color); box-shadow: 0 0 15px var(--agency-glow); }
        .setup-box label { font-size: 11px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; display: block; text-align: left; }
        .setup-btn { background: linear-gradient(135deg, var(--agency-color), #000); color: #fff; border: 1px solid var(--agency-color); padding: 16px; width: 100%; font-size: 16px; font-weight: 700; cursor: pointer; text-transform: uppercase; border-radius: 12px; letter-spacing: 2px; }
        .setup-btn:disabled { opacity: 0.3; cursor: not-allowed; border-color: transparent; }

        /* --- MDT HUD LAYOUT --- */
        .mdt-wrapper { display: flex; width: 100%; height: 100%; }
        
        /* --- SLIM SIDEBAR LAYOUT (Narrowed to 220px) --- */
        .hud-sidebar { width: 220px; height: 100%; display: flex; flex-direction: column; background: var(--glass-bg); border-right: 1px solid var(--glass-border); z-index: 1000; box-shadow: 10px 0 25px rgba(0,0,0,0.6); }
        
        .sidebar-header { padding: 12px; border-bottom: 1px solid var(--glass-border); background: rgba(0,0,0,0.3); }
        .header-top-row { display: flex; justify-content: space-between; align-items: center; }
        .unit-id { font-family: 'JetBrains Mono', monospace; font-size: 18px; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 8px; }
        .clock-pill { font-family: 'JetBrains Mono', monospace; font-size: 11px; font-weight: 700; color: var(--agency-color); }

        .status-pill { display: inline-flex; align-items: center; gap: 6px; padding: 6px 10px; border-radius: 50px; background: rgba(0,0,0,0.4); border: 1px solid var(--glass-border); width: fit-content; margin-top: 10px; }
        .pulse-ring { position: relative; width: 8px; height: 8px; }
        .pulse-ring::before { content: ''; position: absolute; width: 100%; height: 100%; background: inherit; border-radius: 50%; z-index: 2; }
        .pulse-ring::after { content: ''; position: absolute; width: 100%; height: 100%; background: inherit; border-radius: 50%; z-index: 1; animation: pulseOut 2s infinite; }
        @keyframes pulseOut { 0% { transform: scale(1); opacity: 0.8; } 100% { transform: scale(3); opacity: 0; } }

        .state-standby .pulse-ring { background: var(--agency-color); }
        .state-active .pulse-ring { background: var(--neon-red); }
        .state-waiting .pulse-ring { background: var(--neon-yellow); }

        .unit-status { font-size: 9px; font-weight: 900; text-transform: uppercase; letter-spacing: 1px; }
        .state-standby .unit-status { color: var(--text-muted); }
        .state-active .unit-status { color: var(--neon-red); text-shadow: 0 0 10px rgba(255,59,59,0.5); }
        .state-waiting .unit-status { color: var(--neon-yellow); }

        /* HIDE SCROLLBAR CSS */
        .sidebar-content { 
            flex: 1; 
            padding: 12px; 
            overflow-y: auto; 
            -ms-overflow-style: none;  /* IE and Edge */
            scrollbar-width: none;  /* Firefox */
        }
        .sidebar-content::-webkit-scrollbar { 
            display: none; /* Chrome, Safari and Opera */
        }
        
        .data-block { margin-bottom: 12px; }
        .data-label { font-size: 9px; color: var(--text-muted); text-transform: uppercase; font-weight: 700; letter-spacing: 1px; margin-bottom: 4px; display: flex; align-items: center; gap: 6px; }
        .data-value { font-size: 14px; font-weight: 700; line-height: 1.3; color: #fff; }
        .data-value.critical { color: var(--neon-red); }

        .sidebar-actions { padding: 12px; border-top: 1px solid var(--glass-border); background: rgba(0,0,0,0.4); display: flex; flex-direction: column; gap: 8px; }
        .btn-action { width: 100%; padding: 12px; font-size: 11px; font-family: 'Outfit'; font-weight: 900; text-transform: uppercase; border: none; border-radius: 8px; cursor: pointer; letter-spacing: 1px; display: flex; align-items: center; justify-content: center; gap: 8px; transition: 0.2s; }
        .btn-action:active { transform: scale(0.97); }
        .btn-enroute { background: rgba(255,255,255,0.05); color: var(--text-muted); border: 1px solid rgba(255,255,255,0.1); cursor: not-allowed; }
        .btn-onscene { background: linear-gradient(135deg, var(--neon-yellow), #d97706); color: #000; box-shadow: 0 8px 20px rgba(245, 158, 11, 0.3); border: 1px solid #fbbf24; }
        .btn-clear { background: linear-gradient(135deg, var(--neon-green), #047857); color: #000; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.3); border: 1px solid #34d399; }
        .btn-waiting { background: rgba(245, 158, 11, 0.1); color: var(--neon-yellow); border: 1px solid rgba(245, 158, 11, 0.3); cursor: not-allowed; animation: pulseOpacity 2s infinite; }
        @keyframes pulseOpacity { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }

        .btn-logout { background: transparent; border: 1px solid var(--glass-border); color: var(--text-muted); padding: 8px; font-size: 10px; border-radius: 8px; cursor: pointer; }

        /* --- POPUP MODAL STYLES --- */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(2, 6, 23, 0.85); z-index: 4000; align-items: center; justify-content: center; backdrop-filter: blur(5px); }
        .modal-content { background: var(--glass-bg); padding: 25px; border-radius: 15px; border: 1px solid var(--glass-border); width: 90%; max-width: 400px; box-shadow: 0 10px 40px rgba(0,0,0,0.8); }
        .modal-title { font-size: 16px; font-weight: 700; margin-bottom: 20px; color: #fff; display: flex; justify-content: space-between; align-items: center; }
        .close-modal { cursor: pointer; color: var(--text-muted); transition: 0.3s; }
        .close-modal:hover { color: var(--neon-red); }

        /* --- MAP AREA & CUSTOM ZOOM CONTROLS --- */
        .hud-map-area { 
            flex: 1; 
            position: relative; 
            height: 100%; 
            background: #000; 
        }
        
        #mdtMap { 
            width: 100%;  
            height: 100%; 
            border: none; 
            z-index: 1;
        }
        
        .leaflet-control-container { display: none !important; }

        /* Custom Touch Zoom Controls */
        .custom-zoom-controls {
            position: absolute;
            right: 20px;
            bottom: 30px;
            z-index: 1000;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .custom-zoom-btn {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: rgba(11, 15, 32, 0.75);
            border: 1px solid var(--glass-border);
            color: #fff;
            font-size: 18px;
            cursor: pointer;
            backdrop-filter: blur(6px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.5);
            transition: 0.2s;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .custom-zoom-btn:active {
            transform: scale(0.92);
            background: var(--agency-color);
        }

        /* Overlay Z-Index set to 2000 so it covers the zoom controls when active */
        .standby-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(2, 6, 23, 0.95); z-index: 2000; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; }
        .standby-text { font-size: 32px; font-weight: 900; color: #fff; letter-spacing: 4px; margin: 15px 0 10px 0; }
        .standby-sub { color: var(--agency-color); font-family: 'JetBrains Mono'; font-size: 12px; letter-spacing: 2px; }

        /* GPS DRIVER ARROW CSS - FLAT 2D */
        .gps-arrow {
            color: white;
            background: var(--agency-color);
            width: 44px;
            height: 44px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            border: 4px solid #fff;
            box-shadow: 0 0 15px var(--agency-color), 0 0 30px var(--agency-color);
            transform: rotate(-45deg); 
        }

        /* Responsive Overrides */
        @media (max-width: 600px) {
            .mdt-wrapper { flex-direction: column; }
            .hud-map-area { flex: 1; min-height: 40vh; order: 1; }
            .hud-sidebar { width: 100%; height: auto; max-height: 60vh; border-right: none; border-top: 2px solid var(--agency-color); order: 2; box-shadow: 0 -10px 25px rgba(0,0,0,0.8); }
            .custom-zoom-controls { right: 15px; bottom: 15px; }
        }

        .leaflet-container { background: #020617 !important; }
    </style>
</head><body>

    <?php if (!$mdt_unit): ?>
        <div class="setup-screen">
            <div class="setup-box">
                <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.05); border-radius: 15px; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto; border: 1px solid var(--glass-border); box-shadow: 0 0 20px var(--agency-glow);">
                    <img src="images/Aetms.png" alt="AETMS" style="width: 60px; height: auto; object-fit: contain;">
                </div>
                <h2 style="font-size: 22px; font-weight: 900; letter-spacing: 1px; margin-bottom: 25px;">SECURE LINK</h2>
                
                <form method="POST">
                    <input type="hidden" name="action" value="set_unit">
                    <label>Operational Branch</label>
                    <select id="serviceSelect" name="service_type" onchange="updateUnitsDropdown()" required>
                        <option value="" disabled selected>Select Authorization Level...</option>
                        <option value="Law Enforcement">Law Enforcement / Tactical</option>
                        <option value="Fire Department">Fire & Rescue</option>
                        <option value="Emergency Medical Services (EMS)">Emergency Medical Services</option>
                    </select>

                    <label>Terminal Assignment</label>
                    <select id="unitSelect" name="assigned_unit" required disabled>
                        <option value="" disabled selected>Awaiting Branch Selection...</option>
                    </select>

                    <button type="submit" id="connectBtn" class="setup-btn" disabled>INITIALIZE MDT</button>
                </form>
            </div>
        </div>

        <script>
            // DB Units now securely fetched WITH their correct service tag
            const dbUnits = [
                <?php foreach($all_vehicles as $v): ?>
                { callsign: "<?php echo addslashes($v['callsign']); ?>", type: "<?php echo addslashes($v['type']); ?>", service: "<?php echo addslashes($v['service_type']); ?>" },
                <?php endforeach; ?>
            ];
            const dummyFleets = {
                'Law Enforcement': [ { callsign: 'AIR-1', type: 'Police Helicopter' }, { callsign: 'SWAT-01', type: 'Armored Tactical Unit' }, { callsign: 'MUTUAL-AID-KLY', type: 'Neighboring Precinct' } ],
                'Fire Department': [ { callsign: 'LADDER-99', type: 'Aerial Ladder Truck' }, { callsign: 'HAZMAT-1', type: 'Hazmat Response Unit' }, { callsign: 'MUTUAL-AID-F', type: 'Neighboring Fire Dept' } ],
                'Emergency Medical Services (EMS)': [ { callsign: 'MEDEVAC-1', type: 'Airlift Helicopter' }, { callsign: 'RESCUE-2', type: 'Heavy Rescue Ambulance' }, { callsign: 'MUTUAL-AID-M', type: 'Neighboring Hospital Unit' } ]
            };

            function updateUnitsDropdown() {
                const service = document.getElementById('serviceSelect').value;
                const unitSelect = document.getElementById('unitSelect');
                const btn = document.getElementById('connectBtn');
                
                unitSelect.innerHTML = '<option value="" disabled selected>Select Terminal ID...</option>';
                if (!service) { unitSelect.disabled = true; btn.disabled = true; return; }
                unitSelect.disabled = false;

                const isLaw = service.includes('Law');
                const isFire = service.includes('Fire');
                
                const filteredDbUnits = dbUnits.filter(u => {
                    if (isLaw) return u.service.includes('Law');
                    if (isFire) return u.service.includes('Fire');
                    return !u.service.includes('Law') && !u.service.includes('Fire');
                });

                if (filteredDbUnits.length > 0) {
                    const optgroupDB = document.createElement('optgroup'); optgroupDB.label = "Registered Database Vehicles";
                    filteredDbUnits.forEach(u => { 
                        const opt = document.createElement('option'); 
                        opt.value = u.callsign; 
                        opt.textContent = u.callsign + " (" + u.type + ")"; 
                        optgroupDB.appendChild(opt); 
                    });
                    unitSelect.appendChild(optgroupDB);
                }

                if (dummyFleets[service]) {
                    const optgroupDummy = document.createElement('optgroup'); optgroupDummy.label = "Virtual / Backup Support Units";
                    dummyFleets[service].forEach(u => { 
                        const opt = document.createElement('option'); 
                        opt.value = u.callsign; 
                        opt.textContent = u.callsign + " (" + u.type + ")"; 
                        optgroupDummy.appendChild(opt); 
                    });
                    unitSelect.appendChild(optgroupDummy);
                }
                
                unitSelect.addEventListener('change', () => { if(unitSelect.value !== "") btn.disabled = false; });
            }
        </script>

    <?php else: ?>
        <?php 
            if (!$incident) { $state_class = 'state-standby'; $status_text = 'STANDBY PATROL'; }
            elseif ($incident['status'] === 'Clearance Requested') { $state_class = 'state-waiting'; $status_text = 'CLEARANCE PENDING'; }
            else { $state_class = 'state-active'; $status_text = 'PRIORITY DISPATCH'; }
        ?>

        <audio id="dispatchAlarm" src="https://assets.mixkit.co/active_storage/sfx/933/933-preview.mp3" preload="auto"></audio>

        <div class="mdt-wrapper">
            <div class="hud-sidebar">
                <div class="sidebar-header">
                    <div class="header-top-row">
                        <div class="unit-id">
                            <img src="images/Aetms.png" alt="AETMS" style="height: 20px; width: auto; object-fit: contain;"> 
                            <?php echo htmlspecialchars($mdt_unit); ?>
                        </div>
                        <div class="clock-pill" id="clock">00:00:00</div>
                    </div>
                    <div class="status-pill <?php echo $state_class; ?>">
                        <div class="pulse-ring"></div>
                        <div class="unit-status"><?php echo $status_text; ?></div>
                    </div>
                </div>

                <div class="sidebar-content">
                    <?php if ($incident): ?>
                        <div class="data-block">
                            <div class="data-label"><i class="fas fa-exclamation-triangle"></i> Incident Type</div>
                            <div class="data-value"><?php echo htmlspecialchars($incident['incident_type']); ?></div>
                        </div>
                        <div class="data-block">
                            <div class="data-label"><i class="fas fa-thermometer-half"></i> Threat Level</div>
                            <div class="data-value critical"><?php echo htmlspecialchars($incident['severity']); ?></div>
                        </div>
                        <div class="data-block">
                            <div class="data-label"><i class="fas fa-map-marker-alt"></i> Patient / Target Location</div>
                            <div class="data-value"><?php echo htmlspecialchars($incident['location_desc']); ?></div>
                        </div>
                        <div class="data-block" style="margin-bottom: 0;">
                            <div class="data-label"><i class="fas fa-user-shield"></i> Authorized Personnel</div>
                            <div class="data-value" style="font-size: 14px; color: var(--text-muted);"><?php echo htmlspecialchars($incident['assigned_personnel'] ?? 'Unknown'); ?></div>
                        </div>

                        <?php if ($is_ems): ?>
                            <div style="margin-top: 15px; border-top: 1px solid var(--glass-border); padding-top: 15px;">
                                <div class="data-label" style="margin-bottom: 6px;"><i class="fas fa-hospital"></i> Medical Transport</div>
                                
                                <div style="display: flex; justify-content: space-between; align-items: center; background: rgba(0,0,0,0.3); border: 1px solid var(--glass-border); border-radius: 8px; padding: 10px;">
                                    <div id="currentHospitalDisplay" style="font-size: 11px; color: var(--text-muted); font-weight: 600;">Dest: Unassigned</div>
                                    
                                    <button type="button" onclick="openHospitalModal()" style="background: rgba(16, 185, 129, 0.15); color: #10b981; border: 1px solid #10b981; border-radius: 6px; padding: 6px 12px; cursor: pointer; display: flex; align-items: center; gap: 5px; transition: 0.2s;">
                                        <i class="fas fa-route"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>

                    <?php else: ?>
                        <div style="height: 100%; display: flex; flex-direction: column; justify-content: center; align-items: center; color: var(--glass-border); text-align: center;">
                            <i class="fas fa-clipboard-list" style="font-size: 36px; margin-bottom: 15px;"></i>
                            <h2 style="font-size: 15px;">NO ACTIVE DATA</h2>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="sidebar-actions">
                    <?php if ($incident): ?>
                        <?php if ($incident['status'] === 'Clearance Requested'): ?>
                            <button class="btn-action btn-waiting" disabled><i class="fas fa-hourglass-half"></i> WAITING FOR HQ...</button>
                        <?php elseif ($is_on_scene): ?>
                            <form id="formRequestClearance" method="POST" style="width: 100%;">
                                <input type="hidden" name="action" value="request_clearance">
                                <input type="hidden" name="incident_id" value="<?php echo $incident['id']; ?>">
                                <button type="submit" class="btn-action btn-clear" onclick="return confirm('Transmit clearance request to Command?');"><i class="fas fa-check-circle"></i> TRANSMIT CLEARANCE</button>
                            </form>
                        <?php else: ?>
                            <form id="formOnScene" method="POST" style="width: 100%;">
                                <input type="hidden" name="action" value="mark_on_scene">
                                <input type="hidden" name="incident_id" value="<?php echo $incident['id']; ?>">
                                <button type="submit" class="btn-action btn-onscene"><i class="fas fa-map-pin"></i> MARK ON SCENE</button>
                            </form>
                        <?php endif; ?>
                    <?php else: ?>
                        <button class="btn-action btn-enroute" disabled>NO ASSIGNMENT</button>
                    <?php endif; ?>

                    <form method="POST" style="width: 100%;">
                        <input type="hidden" name="action" value="clear_unit">
                        <button type="submit" class="btn-action btn-logout"><i class="fas fa-power-off"></i> DISCONNECT TERMINAL</button>
                    </form>
                </div>
            </div>

            <div class="hud-map-area">
                <?php if (!$incident): ?>
                    <div class="standby-overlay">
                        <div class="standby-text">AWAITING ORDERS</div>
                        <div class="standby-sub"><i class="fas fa-circle-notch fa-spin"></i> POLLING COMMAND</div>
                    </div>
                <?php endif; ?>
                <div id="mdtMap"></div>

                <div class="custom-zoom-controls">
                    <button class="custom-zoom-btn" onclick="if(map) map.zoomIn();"><i class="fas fa-plus"></i></button>
                    <button class="custom-zoom-btn" onclick="if(map) map.zoomOut();"><i class="fas fa-minus"></i></button>
                </div>

            </div>
        </div>

        <div id="hospitalModal" class="modal-overlay">
            <div class="modal-content">
                <div class="modal-title">
                    <span><i class="fas fa-hospital-alt"></i> Set Medical Destination</span>
                    <i class="fas fa-times close-modal" onclick="closeHospitalModal()"></i>
                </div>
                
                <select id="hospitalSelect" style="width: 100%; padding: 12px; background: rgba(0,0,0,0.5); color: #fff; border: 1px solid var(--glass-border); border-radius: 8px; margin-bottom: 15px; font-size: 13px; outline: none; cursor: pointer;">
                    <option value="" disabled selected>Select Target Hospital...</option>
                    <option value="22.974386677232452,88.45569160090193">JNM Hospital Kalyani</option>
                    <option value="22.966518131059363,88.472698025246">Gandhi Memorial Hospital</option>
                    <option value="22.971839663069282,88.5264593897291">AIIMS Kalyani</option>
                    <option value="22.96920386389998,88.46526952261">SNR Carnival Hospital Kalyani</option>
                </select>
                <button type="button" onclick="reRouteToHospital()" class="btn-action" style="background: linear-gradient(135deg, var(--neon-green), #047857); color: #000; font-weight: bold; width: 100%;">
                    RE-ROUTE
                </button>
            </div>
        </div>

        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            setInterval(() => { const now = new Date(); document.getElementById('clock').innerText = now.toTimeString().split(' ')[0]; }, 1000);

            // Google Maps HYBRID SATELLITE Tiles
            const navTilesUrl = 'https://mt1.google.com/vt/lyrs=y&x={x}&y={y}&z={z}';
            
            var map = L.map('mdtMap', { zoomControl: false, attributionControl: false }).setView([<?php echo $default_lat; ?>, <?php echo $default_lng; ?>], 18);
            L.tileLayer(navTilesUrl, { maxZoom: 21 }).addTo(map);

            // Variables for Routing
            var currentRouteLayer = null;
            var tempLine = null;
            var hospitalMarker = null;

            // THE CAR GPS NAV ARROW
            var navIcon = L.divIcon({ 
                className: '', 
                html: '<div class="gps-arrow"><i class="fas fa-location-arrow"></i></div>', 
                iconSize: [44,44], 
                iconAnchor: [22,22] 
            });

            // Lock Driver Marker to Current Location
            var hqLat = <?php echo $default_lat; ?>;
            var hqLng = <?php echo $default_lng; ?>;
            var driverMarker = L.marker([hqLat, hqLng], {icon: navIcon, zIndexOffset: 1000}).addTo(map);

            // --- MODAL JS LOGIC ---
            function openHospitalModal() {
                document.getElementById('hospitalModal').style.display = 'flex';
            }

            function closeHospitalModal() {
                document.getElementById('hospitalModal').style.display = 'none';
            }

            <?php if ($incident): ?>
                var targetLat = <?php echo $incident['lat']; ?>;
                var targetLng = <?php echo $incident['lng']; ?>;
                var is_on_scene = <?php echo $is_on_scene ? 'true' : 'false'; ?>;

                window.onload = function() {
                    <?php if ($incident['status'] === 'Active' && !$is_on_scene): ?>
                        document.getElementById('dispatchAlarm').play().catch(e => console.log("Audio blocked."));
                    <?php endif; ?>
                };

                var targetIcon = L.divIcon({ className: '', html: '<div style="color:var(--neon-red); font-size:35px; filter: drop-shadow(0 0 15px red); animation: blink 1s infinite;"><i class="fas fa-map-marker-alt"></i></div>', iconSize: [35,35], iconAnchor: [17,35] });
                var targetMarkerObj = L.marker([targetLat, targetLng], {icon: targetIcon}).addTo(map);

                // Instant Dashed Line
                tempLine = L.polyline([[hqLat, hqLng], [targetLat, targetLng]], {
                    color: 'var(--text-muted)', weight: 3, dashArray: '8, 12', opacity: 0.5
                }).addTo(map);

                // Fetch Real Roads to Incident
                var osrmUrl = `https://router.project-osrm.org/route/v1/driving/${hqLng},${hqLat};${targetLng},${targetLat}?geometries=geojson`;

                fetch(osrmUrl)
                    .then(response => response.json())
                    .then(data => {
                        if(data.routes && data.routes.length > 0) {
                            if (tempLine) map.removeLayer(tempLine);
                            
                            var coords = data.routes[0].geometry.coordinates;
                            var latLngs = coords.map(c => [c[1], c[0]]);
                            
                            currentRouteLayer = L.polyline(latLngs, {
                                color: '#4285F4', weight: 8, opacity: 0.8, shadowColor: '#000', shadowBlur: 10
                            }).addTo(map);
                            
                            // CAR GPS VIEW: Animate to fit bounds of the route cleanly
                            map.fitBounds(currentRouteLayer.getBounds(), { padding: [50, 50] });
                        }
                    })
                    .catch(err => {
                        if (tempLine) tempLine.setStyle({ color: '#4285F4', opacity: 0.8 });
                    });

                // --- ROUTE TO HOSPITAL LOGIC (Starts from Patient House) ---
                function reRouteToHospital() {
                    var sel = document.getElementById('hospitalSelect');
                    if(!sel.value) {
                        alert("Please select a hospital from the list.");
                        return;
                    }
                    
                    var coords = sel.value.split(',');
                    var hLat = parseFloat(coords[0]);
                    var hLng = parseFloat(coords[1]);

                    // Route strictly starts from the Incident Location (Patient House)
                    var startLat = targetLat;
                    var startLng = targetLng;

                    if (hospitalMarker) map.removeLayer(hospitalMarker);
                    
                    var hIcon = L.divIcon({ 
                        className: '', 
                        html: '<div style="color:#10b981; font-size:35px; filter: drop-shadow(0 0 15px #10b981);"><i class="fas fa-hospital-symbol"></i></div>', 
                        iconSize: [35,35], 
                        iconAnchor: [17,35] 
                    });
                    hospitalMarker = L.marker([hLat, hLng], {icon: hIcon}).addTo(map);

                    var hospitalOsrmUrl = `https://router.project-osrm.org/route/v1/driving/${startLng},${startLat};${hLng},${hLat}?geometries=geojson`;

                    fetch(hospitalOsrmUrl)
                        .then(response => response.json())
                        .then(data => {
                            if(data.routes && data.routes.length > 0) {
                                // Clear old route layers
                                if (currentRouteLayer) map.removeLayer(currentRouteLayer);
                                if (tempLine) map.removeLayer(tempLine);
                                
                                var routeCoords = data.routes[0].geometry.coordinates;
                                var latLngs = routeCoords.map(c => [c[1], c[0]]);
                                
                                currentRouteLayer = L.polyline(latLngs, {
                                    color: '#10b981', weight: 8, opacity: 0.9, shadowColor: '#000', shadowBlur: 10
                                }).addTo(map);
                                
                                map.fitBounds(currentRouteLayer.getBounds(), { padding: [50, 50] });
                                
                                // Update sidebar text
                                document.getElementById('currentHospitalDisplay').innerText = sel.options[sel.selectedIndex].text;
                                document.getElementById('currentHospitalDisplay').style.color = '#10b981';
                                
                                // Close modal on success
                                closeHospitalModal();
                            }
                        })
                        .catch(err => console.error("Error fetching hospital route: ", err));
                }
            <?php endif; ?>

            // GLOBAL SILENT POLLER
            const baselineHash = "<?php echo $baseline_hash; ?>";
            
            setInterval(() => {
                fetch('mdt_view.php?ajax_poll=true&callsign=<?php echo urlencode($mdt_unit ?? ""); ?>')
                .then(response => response.json())
                .then(data => {
                    if (data.hash && data.hash !== baselineHash) {
                        window.location.reload(); 
                    }
                })
                .catch(err => console.error("Polling Error: ", err));
            }, 3000);
        </script>
    <?php endif; ?>
</body>
</html>
<?php ob_end_flush(); ?>