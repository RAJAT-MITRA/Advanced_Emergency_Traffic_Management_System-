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
$hq_service_type = $_SESSION['service_type'] ?? 'Emergency Medical Services (EMS)';
$user_id = $_SESSION['user_id'];

$mysqli = new mysqli("localhost", "root", "", "aenamts");
if ($mysqli->connect_error) { die("Database connection failed."); }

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
            
            // Update physical DB vehicle
            $stmt = $mysqli->prepare("UPDATE Vehicles SET status = 'On Scene' WHERE callsign = ? AND user_id = ?");
            $stmt->bind_param("si", $unit, $user_id);
            $stmt->execute();
            $stmt->close();
            
            // Track locally for Virtual Units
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
    $stmt = $mysqli->prepare("SELECT * FROM Incidents WHERE user_id = ? AND assigned_unit = ? AND status IN ('Active', 'Clearance Requested') ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("is", $user_id, $mdt_unit);
    $stmt->execute();
    $incident = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    $stmt_v = $mysqli->prepare("SELECT status FROM Vehicles WHERE user_id = ? AND callsign = ?");
    $stmt_v->bind_param("is", $user_id, $mdt_unit);
    $stmt_v->execute();
    $v_res = $stmt_v->get_result()->fetch_assoc();
    if ($v_res) $vehicle_status = $v_res['status'];
    $stmt_v->close();
} else {
    $all_vehicles = [];
    $res = $mysqli->query("SELECT callsign, type FROM Vehicles WHERE user_id = $user_id");
    if ($res) { while ($row = $res->fetch_assoc()) { $all_vehicles[] = $row; } }
}

// Check if Unit is officially On Scene (DB check + Virtual check)
$is_on_scene = false;
if ($incident) {
    $is_on_scene = ($vehicle_status === 'On Scene' || in_array($incident['id'], $_SESSION['on_scene_ids']));
}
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
        }

        /* --- SETUP SCREEN --- */
        .setup-screen { display: flex; align-items: center; justify-content: center; height: 100%; background: radial-gradient(circle at center, #0f172a, #020617); position: relative; z-index: 2000; }
        .setup-box { background: var(--glass-bg); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); padding: 50px; border-radius: 24px; border: 1px solid var(--glass-border); text-align: center; width: 450px; box-shadow: 0 25px 50px rgba(0,0,0,0.5), inset 0 0 0 1px rgba(255,255,255,0.05); }
        .setup-box select { width: 100%; padding: 16px; margin: 8px 0 24px 0; background: rgba(0,0,0,0.5); color: #fff; border: 1px solid var(--glass-border); font-size: 15px; font-family: 'Outfit'; outline: none; cursor: pointer; border-radius: 12px; transition: 0.3s; }
        .setup-box select:focus { border-color: var(--agency-color); box-shadow: 0 0 15px var(--agency-glow); }
        .setup-box label { font-size: 11px; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; display: block; text-align: left; }
        .setup-btn { background: linear-gradient(135deg, var(--agency-color), #000); color: #fff; border: 1px solid var(--agency-color); padding: 18px; width: 100%; font-size: 16px; font-weight: 700; cursor: pointer; text-transform: uppercase; border-radius: 12px; letter-spacing: 2px; transition: 0.3s; box-shadow: 0 10px 20px var(--agency-glow); }
        .setup-btn:disabled { opacity: 0.3; cursor: not-allowed; box-shadow: none; filter: grayscale(1); }

        /* --- MDT HUD LAYOUT (SIDE BY SIDE FIXED) --- */
        .mdt-wrapper { display: flex; width: 100%; height: 100%; }
        
        /* SIDEBAR PANEL */
        .hud-sidebar { width: 420px; height: 100%; display: flex; flex-direction: column; background: var(--glass-bg); border-right: 1px solid var(--glass-border); z-index: 10; box-shadow: 15px 0 30px rgba(0,0,0,0.6); }
        
        /* MAP AREA */
        .hud-map-area { flex: 1; position: relative; height: 100%; background: #0f172a; }
        #mdtMap { width: 100%; height: 100%; }

        /* --- SIDEBAR HEADER --- */
        .sidebar-header { padding: 25px; border-bottom: 1px solid var(--glass-border); display: flex; flex-direction: column; gap: 15px; background: rgba(0,0,0,0.3); }
        
        .header-top-row { display: flex; justify-content: space-between; align-items: center; }
        .unit-id { font-family: 'JetBrains Mono', monospace; font-size: 28px; font-weight: 700; letter-spacing: 1px; color: #fff; display: flex; align-items: center; gap: 10px; }
        .clock-pill { font-family: 'JetBrains Mono', monospace; font-size: 16px; font-weight: 700; color: var(--agency-color); }

        .status-pill { display: inline-flex; align-items: center; gap: 12px; padding: 10px 20px; border-radius: 50px; background: rgba(0,0,0,0.4); border: 1px solid var(--glass-border); width: fit-content; }
        
        .pulse-ring { position: relative; width: 12px; height: 12px; }
        .pulse-ring::before { content: ''; position: absolute; width: 100%; height: 100%; background: inherit; border-radius: 50%; z-index: 2; }
        .pulse-ring::after { content: ''; position: absolute; width: 100%; height: 100%; background: inherit; border-radius: 50%; z-index: 1; animation: pulseOut 2s infinite; }
        @keyframes pulseOut { 0% { transform: scale(1); opacity: 0.8; } 100% { transform: scale(3); opacity: 0; } }

        .state-standby .pulse-ring { background: var(--agency-color); }
        .state-active .pulse-ring { background: var(--neon-red); }
        .state-waiting .pulse-ring { background: var(--neon-yellow); }

        .unit-status { font-size: 12px; font-weight: 900; text-transform: uppercase; letter-spacing: 2px; }
        .state-standby .unit-status { color: var(--text-muted); }
        .state-active .unit-status { color: var(--neon-red); text-shadow: 0 0 10px rgba(255,59,59,0.5); }
        .state-waiting .unit-status { color: var(--neon-yellow); }

        /* --- MISSION DETAILS --- */
        .sidebar-content { flex: 1; padding: 25px; overflow-y: auto; }
        
        .data-block { margin-bottom: 25px; }
        .data-label { font-size: 11px; color: var(--text-muted); text-transform: uppercase; font-weight: 700; letter-spacing: 1.5px; margin-bottom: 8px; display: flex; align-items: center; gap: 8px; }
        .data-value { font-size: 24px; font-weight: 700; line-height: 1.3; color: #fff; }
        .data-value.critical { color: var(--neon-red); }
        .data-value.mono { font-family: 'JetBrains Mono', monospace; font-size: 16px; color: var(--agency-color); }

        /* --- ACTION PANEL --- */
        .sidebar-actions { padding: 25px; border-top: 1px solid var(--glass-border); background: rgba(0,0,0,0.4); display: flex; flex-direction: column; gap: 15px; }
        
        .btn-action { width: 100%; padding: 22px; font-size: 16px; font-family: 'Outfit'; font-weight: 900; text-transform: uppercase; border: none; border-radius: 12px; cursor: pointer; transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1); letter-spacing: 2px; display: flex; align-items: center; justify-content: center; gap: 12px; }
        .btn-action:active { transform: scale(0.97); }
        
        .btn-enroute { background: rgba(255,255,255,0.05); color: var(--text-muted); border: 1px solid rgba(255,255,255,0.1); cursor: not-allowed; }
        .btn-onscene { background: linear-gradient(135deg, var(--neon-yellow), #d97706); color: #000; box-shadow: 0 10px 25px rgba(245, 158, 11, 0.3); border: 1px solid #fbbf24; }
        .btn-clear { background: linear-gradient(135deg, var(--neon-green), #047857); color: #000; box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3); border: 1px solid #34d399; }
        .btn-waiting { background: rgba(245, 158, 11, 0.1); color: var(--neon-yellow); border: 1px solid rgba(245, 158, 11, 0.3); cursor: not-allowed; animation: pulseOpacity 2s infinite; }
        @keyframes pulseOpacity { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }

        .btn-logout { background: transparent; border: 1px solid var(--glass-border); color: var(--text-muted); padding: 15px; font-size: 12px; border-radius: 10px; }
        .btn-logout:hover { background: rgba(255,255,255,0.05); color: #fff; }

        /* --- STANDBY OVERLAY (MAP AREA ONLY) --- */
        .standby-overlay { position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: rgba(2, 6, 23, 0.90); backdrop-filter: blur(8px); z-index: 5; display: flex; flex-direction: column; align-items: center; justify-content: center; }
        .standby-text { font-size: 48px; font-weight: 900; color: #fff; letter-spacing: 8px; margin: 20px 0 10px 0; }
        .standby-sub { color: var(--agency-color); font-family: 'JetBrains Mono'; font-size: 14px; letter-spacing: 3px; display: flex; align-items: center; gap: 10px; }

        .leaflet-container { background: #020617 !important; }
        optgroup { font-weight: bold; color: var(--text-muted); background: #111; }
        option { color: #fff; background: rgba(0,0,0,0.9); }
    </style>
</head>
<body>

    <?php if (!$mdt_unit): ?>
        <div class="setup-screen">
            <div class="setup-box">
                <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.05); border-radius: 20px; display: flex; align-items: center; justify-content: center; margin: 0 auto 25px auto; border: 1px solid var(--glass-border); box-shadow: 0 0 20px var(--agency-glow);">
                    <i class="fas fa-satellite-dish" style="font-size: 35px; color: var(--agency-color);"></i>
                </div>
                <h2 style="font-size: 28px; font-weight: 900; letter-spacing: 1px; margin-bottom: 30px;">SECURE LINK</h2>
                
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
            const hqService = "<?php echo addslashes($hq_service_type); ?>";
            const dbUnits = [
                <?php foreach($all_vehicles as $v): ?>
                { callsign: "<?php echo addslashes($v['callsign']); ?>", type: "<?php echo addslashes($v['type']); ?>" },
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

                if (service === hqService && dbUnits.length > 0) {
                    const optgroupDB = document.createElement('optgroup'); optgroupDB.label = "Registered Database Vehicles";
                    dbUnits.forEach(u => { const opt = document.createElement('option'); opt.value = u.callsign; opt.textContent = u.callsign + " (" + u.type + ")"; optgroupDB.appendChild(opt); });
                    unitSelect.appendChild(optgroupDB);
                }

                if (dummyFleets[service]) {
                    const optgroupDummy = document.createElement('optgroup'); optgroupDummy.label = "Virtual / Backup Support Units";
                    dummyFleets[service].forEach(u => { const opt = document.createElement('option'); opt.value = u.callsign; opt.textContent = u.callsign + " (" + u.type + ")"; optgroupDummy.appendChild(opt); });
                    unitSelect.appendChild(optgroupDummy);
                }
                unitSelect.addEventListener('change', () => { if(unitSelect.value !== "") btn.disabled = false; });
            }
        </script>

    <?php else: ?>
        <?php 
            // Determine Visual State
            if (!$incident) { $state_class = 'state-standby'; $status_text = 'STANDBY PATROL'; }
            elseif ($incident['status'] === 'Clearance Requested') { $state_class = 'state-waiting'; $status_text = 'CLEARANCE PENDING'; }
            else { $state_class = 'state-active'; $status_text = 'PRIORITY DISPATCH'; }
        ?>

        <audio id="dispatchAlarm" src="https://assets.mixkit.co/active_storage/sfx/933/933-preview.mp3" preload="auto"></audio>

        <div class="mdt-wrapper">
            
            <div class="hud-sidebar">
                
                <div class="sidebar-header">
                    <div class="header-top-row">
                        <div class="unit-id"><i class="fas <?php echo $ui_icon_main; ?>" style="color: var(--agency-color);"></i> <?php echo htmlspecialchars($mdt_unit); ?></div>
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
                            <div class="data-label"><i class="fas fa-map-marker-alt"></i> Routing Destination</div>
                            <div class="data-value"><?php echo htmlspecialchars($incident['location_desc']); ?></div>
                        </div>
                        
                        <div class="data-block">
                            <div class="data-label"><i class="fas fa-satellite"></i> Target Coordinates</div>
                            <div class="data-value mono"><?php echo $incident['lat']; ?>, <?php echo $incident['lng']; ?></div>
                        </div>

                        <div class="data-block" style="margin-bottom: 0;">
                            <div class="data-label"><i class="fas fa-user-shield"></i> Authorized Personnel</div>
                            <div class="data-value" style="font-size: 18px; color: var(--text-muted);"><?php echo htmlspecialchars($incident['assigned_personnel'] ?? 'Unknown'); ?></div>
                        </div>
                    <?php else: ?>
                        <div style="height: 100%; display: flex; flex-direction: column; justify-content: center; align-items: center; color: var(--glass-border); text-align: center;">
                            <i class="fas fa-clipboard-list" style="font-size: 50px; margin-bottom: 15px;"></i>
                            <h2 style="font-size: 18px;">NO ACTIVE DATA</h2>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="sidebar-actions">
                    <?php if ($incident): ?>
                        
                        <?php if ($incident['status'] === 'Clearance Requested'): ?>
                            <button class="btn-action btn-waiting" disabled>
                                <i class="fas fa-hourglass-half"></i> WAITING FOR HQ...
                            </button>

                        <?php elseif ($is_on_scene): ?>
                            <form id="formRequestClearance" method="POST" style="width: 100%;">
                                <input type="hidden" name="action" value="request_clearance">
                                <input type="hidden" name="incident_id" value="<?php echo $incident['id']; ?>">
                                <button type="submit" class="btn-action btn-clear" onclick="return confirm('Transmit clearance request to Command?');"><i class="fas fa-check-circle"></i> TRANSMIT RESOLUTION</button>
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
                        <img src="images/Aetms.png" style="height: 100px; opacity: 0.8; margin-bottom: 20px; filter: grayscale(100%) brightness(200%);">
                        <div class="standby-text">AWAITING ORDERS</div>
                        <div class="standby-sub"><i class="fas fa-circle-notch fa-spin"></i> UPLINK SECURE &bull; POLLING COMMAND</div>
                    </div>
                <?php endif; ?>
                <div id="mdtMap"></div>
            </div>

        </div>

        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            // Clock
            setInterval(() => { const now = new Date(); document.getElementById('clock').innerText = now.toTimeString().split(' ')[0]; }, 1000);

            // Map Initialization
            const darkTilesUrl = 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png';
            var map = L.map('mdtMap', { zoomControl: false, attributionControl: false }).setView([<?php echo $default_lat; ?>, <?php echo $default_lng; ?>], 14);
            L.tileLayer(darkTilesUrl, { maxZoom: 19 }).addTo(map);

            <?php if ($incident): ?>
                window.onload = function() {
                    <?php if ($incident['status'] === 'Active' && !$is_on_scene): ?>
                        document.getElementById('dispatchAlarm').play().catch(e => console.log("Audio blocked."));
                    <?php endif; ?>
                };

                // HQ Marker (JIS College of Engineering)
                var hqLat = <?php echo $default_lat; ?>;
                var hqLng = <?php echo $default_lng; ?>;
                var hqIcon = L.divIcon({ className: '', html: '<div style="color:var(--text-muted); font-size:24px; filter: drop-shadow(0 0 5px rgba(255,255,255,0.2));"><i class="fas fa-building"></i></div>', iconSize: [24,24] });
                L.marker([hqLat, hqLng], {icon: hqIcon}).addTo(map).bindPopup('JIS College of Engineering (Base)');

                // Target Marker
                var targetLat = <?php echo $incident['lat']; ?>;
                var targetLng = <?php echo $incident['lng']; ?>;
                var targetIcon = L.divIcon({ className: '', html: '<div style="color:var(--neon-red); font-size:40px; filter: drop-shadow(0 0 15px red); animation: blink 1s infinite;"><i class="fas fa-map-marker-alt"></i></div>', iconSize: [40,40], iconAnchor: [20,40] });
                L.marker([targetLat, targetLng], {icon: targetIcon}).addTo(map);

                // FETCH EXACT ROAD ROUTE FROM OSRM
                var osrmUrl = `https://router.project-osrm.org/route/v1/driving/${hqLng},${hqLat};${targetLng},${targetLat}?geometries=geojson`;

                fetch(osrmUrl)
                    .then(response => response.json())
                    .then(data => {
                        if(data.routes && data.routes.length > 0) {
                            var coords = data.routes[0].geometry.coordinates;
                            // OSRM returns [longitude, latitude], Leaflet expects [latitude, longitude]
                            var latLngs = coords.map(c => [c[1], c[0]]);
                            
                            // Draw the physical road route
                            var routeLine = L.polyline(latLngs, {
                                color: 'var(--agency-color)', 
                                weight: 6, 
                                opacity: 0.8,
                                shadowColor: '#000',
                                shadowBlur: 10
                            }).addTo(map);
                            
                            // Adjust map to perfectly frame the route
                            map.fitBounds(routeLine.getBounds(), { padding: [50, 50] });
                        }
                    })
                    .catch(err => {
                        console.error("OSRM Routing Error: ", err);
                        // Fallback to straight line if network drops
                        var fallbackLine = L.polyline([[hqLat, hqLng], [targetLat, targetLng]], {color: 'var(--agency-color)', weight: 4, dashArray: '10, 15', opacity: 0.8}).addTo(map);
                        map.fitBounds(fallbackLine.getBounds(), { padding: [50, 50] });
                    });

            <?php else: ?>
                // Auto-Polling on Standby
                setTimeout(() => { window.location.reload(); }, 5000);
            <?php endif; ?>
        </script>
    <?php endif; ?>

</body>
</html>
<?php ob_end_flush(); ?>