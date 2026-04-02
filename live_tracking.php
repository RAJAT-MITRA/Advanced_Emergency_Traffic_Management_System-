<?php
// THE BULLETPROOF FIX: Output Buffering catches all HTML and prevents header errors
ob_start();

// Prevent caching for instant updates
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

// DYNAMIC THEME LOGIC
if (strpos($service_type, 'Law Enforcement') !== false) {
    $ui_icon_main = 'fa-shield-halved';
    $ui_icon_fleet = 'fa-car-side';
    $ui_color = 'var(--neon-blue)';
    $ui_hex = '#0ea5e9';
    $ui_avatar = substr($agency_name, 0, 2);
} elseif (strpos($service_type, 'Fire') !== false) {
    $ui_icon_main = 'fa-fire-extinguisher';
    $ui_icon_fleet = 'fa-truck-fast';
    $ui_color = '#f59e0b'; 
    $ui_hex = '#f59e0b';
    $ui_avatar = substr($agency_name, 0, 2);
} else {
    $ui_icon_main = 'fa-truck-medical';
    $ui_icon_fleet = 'fa-ambulance';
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
    <title>AETMS | Live Tracking</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    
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
            --marker-scale: 1; 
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

        /* SIDEBAR */
        .sidebar { width: 280px; background-color: var(--bg-surface); border-right: 1px solid var(--border-color); display: flex; flex-direction: column; padding: 24px; z-index: 10; }
        .brand { font-size: 24px; font-weight: 700; display: flex; align-items: center; gap: 12px; color: var(--text-main); margin-bottom: 40px; text-decoration: none; }
        .nav-menu { list-style: none; flex: 1; }
        .nav-item { margin-bottom: 8px; }
        .nav-link { display: flex; align-items: center; gap: 15px; padding: 14px 20px; color: var(--text-muted); text-decoration: none; border-radius: 8px; transition: 0.3s; border-left: 3px solid transparent; }
        .nav-link.active { background-color: rgba(<?php echo hexdec(substr($ui_hex, 1, 2)); ?>, <?php echo hexdec(substr($ui_hex, 3, 2)); ?>, <?php echo hexdec(substr($ui_hex, 5, 2)); ?>, 0.1); color: var(--agency-color); border-left: 3px solid var(--agency-color); }
        .nav-link:hover:not(.active) { background-color: rgba(255,255,255,0.05); color: var(--text-main); border-left: 3px solid var(--success-green); }
        .logout-btn { color: var(--neon-red); background: rgba(239, 68, 68, 0.05); }
        .logout-btn:hover { background: rgba(239, 68, 68, 0.1); color: var(--neon-red); border-left: 3px solid var(--neon-red); }

        /* HEADER */
        .main-content { flex: 1; display: flex; flex-direction: column; overflow: hidden; }
        .top-header { height: 80px; padding: 0 40px; display: flex; justify-content: space-between; align-items: center; background: rgba(11, 19, 32, 0.8); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.05); z-index: 50; }
        .org-profile { display: flex; align-items: center; gap: 15px; }
        .org-avatar { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 16px; color: #fff; background: var(--agency-color); }

        /* TRACKING LAYOUT */
        .tracking-container { display: grid; grid-template-columns: minmax(0, 1fr) 400px; height: calc(100vh - 80px); width: 100%; }

        /* MAP AREA */
        .map-wrapper { position: relative; height: 100%; width: 100%; z-index: 1; background: #0f172a; border-right: 1px solid var(--border-color); }
        #liveTrackingMap { height: 100%; width: 100%; z-index: 1; }
        
        .map-overlay { position: absolute; top: 20px; left: 20px; z-index: 1000; display: flex; gap: 15px; }
        .overlay-stat { background: rgba(15, 23, 42, 0.85); backdrop-filter: blur(10px); border: 1px solid var(--border-color); padding: 12px 20px; border-radius: 12px; display: flex; align-items: center; gap: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.5); }
        .overlay-stat i { font-size: 20px; }
        .overlay-stat div { display: flex; flex-direction: column; }
        .overlay-stat .val { font-size: 18px; font-weight: 700; line-height: 1; color: #fff; }
        .overlay-stat .lbl { font-size: 10px; text-transform: uppercase; color: var(--text-muted); font-weight: 600; margin-top: 4px; letter-spacing: 0.5px; }

        /* SIDEBAR LIST */
        .telemetry-panel { background: var(--bg-surface); height: 100%; display: flex; flex-direction: column; }
        .telemetry-header { padding: 25px; border-bottom: 1px solid var(--border-color); }
        .telemetry-header h3 { font-size: 18px; font-weight: 600; color: #fff; display: flex; justify-content: space-between; align-items: center; }
        
        .unit-list { flex: 1; overflow-y: auto; padding: 20px; display: flex; flex-direction: column; gap: 15px; }
        .unit-card { background: rgba(255,255,255,0.02); border: 1px solid var(--border-color); border-radius: 12px; padding: 16px; transition: 0.3s; cursor: pointer; position: relative; overflow: hidden; }
        .unit-card:hover { background: rgba(255,255,255,0.05); transform: translateX(-5px); border-color: var(--agency-color); }
        
        .unit-card.active-code3::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: var(--neon-red); box-shadow: 0 0 10px var(--neon-red); }
        .unit-card.standby::before { content: ''; position: absolute; left: 0; top: 0; bottom: 0; width: 4px; background: var(--neon-blue); }

        .unit-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; }
        .unit-title { font-weight: 600; font-size: 15px; color: #fff; display: flex; align-items: center; gap: 8px; }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .badge-red { background: rgba(239, 68, 68, 0.15); color: var(--neon-red); }
        .badge-blue { background: rgba(14, 165, 233, 0.15); color: var(--neon-blue); }

        .unit-personnel { display: flex; align-items: center; gap: 10px; margin-bottom: 12px; }
        .unit-personnel img { width: 32px; height: 32px; border-radius: 50%; object-fit: cover; border: 1px solid var(--border-color); }
        .unit-personnel span { font-size: 13px; color: var(--text-muted); }
        .unit-meta { display: flex; justify-content: space-between; font-size: 12px; font-family: monospace; color: var(--text-muted); background: rgba(0,0,0,0.3); padding: 8px 10px; border-radius: 6px; }
        
        /* MAP MARKERS & TRAFFIC LIGHTS */
        .leaflet-container { background: #03060a !important; font-family: 'Poppins', sans-serif; }
        
        @keyframes pulse-ring {
            0% { transform: scale(calc(var(--marker-scale) * 0.8)); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
            70% { transform: scale(var(--marker-scale)); box-shadow: 0 0 0 calc(15px * var(--marker-scale)) rgba(239, 68, 68, 0); }
            100% { transform: scale(calc(var(--marker-scale) * 0.8)); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }
        
        .marker-code3 {
            background-color: var(--neon-red); color: #fff; border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; 
            font-size: 12px; border: 2px solid #fff;
            animation: pulse-ring 2s infinite;
            transform-origin: center center;
        }
        
        .marker-standby {
            background-color: #fff; color: var(--agency-color); border-radius: 50%; 
            display: flex; align-items: center; justify-content: center; 
            font-size: 12px; border: 2px solid var(--agency-color);
            box-shadow: 0 2px 10px rgba(0,0,0,0.5);
            transform: scale(var(--marker-scale));
            transform-origin: center center;
            transition: transform 0.1s;
        }

        .traffic-light-container {
            background: #1e293b; border: 2px solid #334155; border-radius: 12px;
            padding: 4px; display: flex; flex-direction: column; gap: 4px;
            width: 22px; align-items: center; box-shadow: 0 4px 15px rgba(0,0,0,0.8);
            transform: scale(var(--marker-scale));
            transform-origin: bottom center;
            transition: transform 0.1s;
        }
        .tl-bulb { width: 10px; height: 10px; border-radius: 50%; background: #0f172a; transition: 0.3s; }
        
        .traffic-light-container.state-red .tl-red { background: var(--neon-red); box-shadow: 0 0 10px var(--neon-red); }
        .traffic-light-container.state-yellow .tl-yellow { background: var(--warning-yellow); box-shadow: 0 0 10px var(--warning-yellow); }
        .traffic-light-container.state-green .tl-green { background: var(--success-green); box-shadow: 0 0 10px var(--success-green); }
        .traffic-light-container.state-blue .tl-blue { background: var(--neon-blue); box-shadow: 0 0 12px var(--neon-blue); } 

        .leaflet-popup-content-wrapper { background: rgba(15, 23, 42, 0.95); color: #fff; border: 1px solid var(--border-color); border-radius: 8px; backdrop-filter: blur(10px); }
        .leaflet-popup-tip { background: rgba(15, 23, 42, 0.95); border-top: 1px solid var(--border-color); border-left: 1px solid var(--border-color); }

    </style>
</head>
<body>

    <aside class="sidebar">
        <a href="dashboard.php" class="brand"><i class="fas <?php echo $ui_icon_main; ?>" style="color: <?php echo $ui_color; ?>;"></i> AETMS</a>
        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="fas fa-border-all"></i> Command Center</a></li>
            <li class="nav-item"><a href="fleet_management.php" class="nav-link"><i class="fas <?php echo $ui_icon_fleet; ?>"></i> Fleet Management</a></li>
            <li class="nav-item"><a href="live_tracking.php" class="nav-link active"><i class="fas fa-map-location-dot"></i> Live Tracking</a></li>
            <li class="nav-item"><a href="analytics.php" class="nav-link"><i class="fas fa-chart-line"></i> Analytics & Logs</a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> System Settings</a></li>
            <li class="nav-item" style="margin-top: auto; padding-top: 40px;"><a href="logout.php" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Terminate Session</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div>
                <span style="color: var(--text-muted); font-size: 14px; font-weight: 500;">
                    <i class="fas fa-satellite-dish" style="color: var(--success-green); margin-right: 8px; animation: pulse-ring 3s infinite;"></i> 
                    State-Wide GPS Uplink Active
                </span>
            </div>
            <div class="org-profile">
                <div class="org-info" style="text-align: right;"><h4 style="color: #fff;"><?php echo htmlspecialchars($agency_name); ?></h4><span style="color: <?php echo $ui_color; ?>;"><?php echo htmlspecialchars($service_type); ?></span></div>
                <div class="org-avatar"><?php echo htmlspecialchars($ui_avatar); ?></div>
            </div>
        </header>

        <div class="tracking-container">
            
            <div class="map-wrapper">
                <div class="map-overlay">
                    <div class="overlay-stat" style="border-bottom: 3px solid var(--neon-red);">
                        <i class="fas fa-bullhorn" style="color: var(--neon-red);"></i>
                        <div><span class="val">2</span><span class="lbl">Code 3 Dispatches</span></div>
                    </div>
                    <div class="overlay-stat" style="border-bottom: 3px solid var(--success-green);">
                        <i class="fas fa-traffic-light" style="color: var(--success-green);"></i>
                        <div><span class="val" id="tl_active_count">12</span><span class="lbl">Grid Nodes Monitored</span></div>
                    </div>
                </div>

                <div id="liveTrackingMap"></div>
            </div>

            <div class="telemetry-panel">
                <div class="telemetry-header">
                    <h3>Active Grid Telemetry <i class="fas fa-filter" style="color: var(--text-muted); font-size: 14px; cursor: pointer;"></i></h3>
                </div>
                
                <div class="unit-list" id="unitList">
                    </div>
            </div>

        </div>
    </main>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // 1. VEHICLE DATA & WAYPOINTS
        const route_unit04 = [[22.9730, 88.4310], [22.9745, 88.4310], [22.9750, 88.4325], [22.9780, 88.4325], [22.9784, 88.4336]];
        const route_unit09 = [[22.9820, 88.4400], [22.9800, 88.4380], [22.9780, 88.4350], [22.9750, 88.4320], [22.9720, 88.4300]];

        const activeUnits = [
            {
                id: 'UNIT-04', type: 'Interceptor', status: 'Code 3 Response',
                personnel: 'Arindam Ghosh', avatar: 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=100&q=80',
                location: 'Clearing ITI More', speed: 65, isEmergency: true,
                path: route_unit04, pathIndex: 0, coords: [...route_unit04[0]]
            },
            {
                id: 'UNIT-09', type: 'Patrol Sedan', status: 'En Route',
                personnel: 'Sneha Das', avatar: 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=100&q=80',
                location: 'Buddha Park Perimeter', speed: 40, isEmergency: true,
                path: route_unit09, pathIndex: 0, coords: [...route_unit09[0]] 
            },
            {
                id: 'UNIT-12', type: 'Heavy Rescue', status: 'Standby Patrol',
                personnel: 'Rohan C.', avatar: 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=100&q=80',
                location: 'Central Park Station', speed: 0, isEmergency: false,
                path: null, pathIndex: 0, coords: [22.9805, 88.4360]
            }
        ];

        // 2. INITIALIZE MAP & DYNAMIC ZOOM FIX
        const darkTilesUrl = 'https://{s}.basemaps.cartocdn.com/dark_all/{z}/{x}/{y}{r}.png';
        var map = L.map('liveTrackingMap', { zoomControl: false }).setView([23.2393, 87.8661], 8); 
        L.tileLayer(darkTilesUrl, { maxZoom: 19 }).addTo(map);
        L.control.zoom({ position: 'bottomright' }).addTo(map);

        function updateMarkerScale() {
            let currentZoom = map.getZoom();
            let scaleFactor = Math.pow(1.3, currentZoom - 15);
            scaleFactor = Math.max(0.3, Math.min(scaleFactor, 1.2)); 
            document.documentElement.style.setProperty('--marker-scale', scaleFactor);
        }
        map.on('zoom', updateMarkerScale);
        updateMarkerScale(); 

        L.polyline(route_unit04, {color: '<?php echo $ui_hex; ?>', weight: 4, opacity: 0.5, dashArray: '5, 10'}).addTo(map);
        L.polyline(route_unit09, {color: '#ef4444', weight: 4, opacity: 0.5, dashArray: '5, 10'}).addTo(map);

        // 3. WEST BENGAL TRAFFIC LIGHTS
        const trafficLights = [
            { id: 'tl_kly1', coords: [22.9750, 88.4325], name: 'Kalyani: ITI More' },
            { id: 'tl_kly2', coords: [22.9780, 88.4325], name: 'Kalyani: Central Park' },
            { id: 'tl_kol1', coords: [22.5645, 88.3433], name: 'Kolkata: Esplanade' },
            { id: 'tl_kol2', coords: [22.5551, 88.3524], name: 'Kolkata: Park Street' },
            { id: 'tl_how', coords: [22.5726, 88.3259], name: 'Howrah: Nabanna Junction' },
            { id: 'tl_sil', coords: [26.7271, 88.4315], name: 'Siliguri: Darjeeling More' },
            { id: 'tl_asn', coords: [23.6889, 86.9661], name: 'Asansol: Jubilee More' },
            { id: 'tl_dgp', coords: [23.5413, 87.2831], name: 'Durgapur: City Center' },
            { id: 'tl_brd', coords: [23.2393, 87.8661], name: 'Burdwan: Curzon Gate' },
            { id: 'tl_mld', coords: [25.0108, 88.1411], name: 'Malda: Rathbari' },
            { id: 'tl_kgp', coords: [22.3302, 87.3237], name: 'Kharagpur: Chowringhee' },
            { id: 'tl_hld', coords: [22.0667, 88.0698], name: 'Haldia: City Center' }
        ];

        trafficLights.forEach(tl => {
            let tlHtml = `
                <div class="traffic-light-container state-red" id="html_${tl.id}">
                    <div class="tl-bulb tl-red"></div>
                    <div class="tl-bulb tl-yellow"></div>
                    <div class="tl-bulb tl-green"></div>
                    <div class="tl-bulb tl-blue"></div>
                </div>
            `;
            let customTlIcon = L.divIcon({ className: '', html: tlHtml, iconSize: [22, 54], iconAnchor: [11, 27] });
            let marker = L.marker(tl.coords, {icon: customTlIcon}).addTo(map);
            marker.bindPopup(`<b>${tl.name}</b><br><span style="color:var(--success-green); font-size:11px;">AETMS Preemption Active</span>`);
        });

        const states = ['state-red', 'state-blue', 'state-green', 'state-yellow'];
        let tlIndex = 0;
        setInterval(() => {
            tlIndex = (tlIndex + 1) % states.length;
            trafficLights.forEach(tl => {
                let element = document.getElementById(`html_${tl.id}`);
                if(element) element.className = `traffic-light-container ${states[tlIndex]}`;
            });
        }, 3000); 

        // 4. RENDER VEHICLES & SIDEBAR
        const unitMarkers = {};
        const sidebarList = document.getElementById('unitList');

        activeUnits.forEach(unit => {
            let iconClass = unit.isEmergency ? 'marker-code3' : 'marker-standby';
            let customIcon = L.divIcon({ className: iconClass, html: `<i class="fas <?php echo $ui_icon_fleet; ?>"></i>`, iconSize: [30, 30], iconAnchor: [15, 15] });
            
            let marker = L.marker(unit.coords, {icon: customIcon}).addTo(map);
            marker.bindPopup(`<div style="font-weight:700; color:var(--agency-color);">${unit.id}</div><div style="font-size:12px; color:#fff;">Driver: ${unit.personnel}</div>`);
            unitMarkers[unit.id] = marker;

            let cardClass = unit.isEmergency ? 'active-code3' : 'standby';
            let badgeClass = unit.isEmergency ? 'badge-red' : 'badge-blue';
            
            sidebarList.innerHTML += `
                <div class="unit-card ${cardClass}" onclick="focusUnit('${unit.id}')">
                    <div class="unit-header">
                        <div class="unit-title"><i class="fas <?php echo $ui_icon_fleet; ?>" style="color: <?php echo $ui_color; ?>;"></i> ${unit.id}</div>
                        <span class="badge ${badgeClass}">${unit.status}</span>
                    </div>
                    <div class="unit-personnel">
                        <img src="${unit.avatar}" alt="Avatar">
                        <span>${unit.personnel} <br><small style="font-size:10px;"><i class="fas fa-map-marker-alt"></i> ${unit.location}</small></span>
                    </div>
                    <div class="unit-meta">
                        <span id="coords_${unit.id}">${unit.coords[0].toFixed(4)}, ${unit.coords[1].toFixed(4)}</span>
                        <span><i class="fas fa-tachometer-alt"></i> <span id="speed_${unit.id}">${unit.speed}</span> km/h</span>
                    </div>
                </div>
            `;
        });

        // 5. REALISTIC MOVEMENT ALONG ROAD WAYPOINTS
        function focusUnit(unitId) {
            let unit = activeUnits.find(u => u.id === unitId);
            if(unit) { map.flyTo(unit.coords, 17, { animate: true, duration: 1.5 }); unitMarkers[unitId].openPopup(); }
        }

        function moveTowards(current, target, stepSize) {
            let dLat = target[0] - current[0];
            let dLng = target[1] - current[1];
            let dist = Math.sqrt(dLat*dLat + dLng*dLng);
            if (dist <= stepSize) return { pos: target, reached: true }; 
            let ratio = stepSize / dist;
            return { pos: [current[0] + dLat * ratio, current[1] + dLng * ratio], reached: false };
        }

        setInterval(() => {
            activeUnits.forEach(unit => {
                if(unit.isEmergency && unit.path) {
                    let targetWaypoint = unit.path[unit.pathIndex];
                    let moveResult = moveTowards(unit.coords, targetWaypoint, 0.00008); 
                    unit.coords = moveResult.pos;

                    if (moveResult.reached) {
                        if (unit.pathIndex < unit.path.length - 1) {
                            unit.pathIndex++;
                        } else {
                            unit.speed = 0;
                            unit.status = "On Scene";
                            document.getElementById(`speed_${unit.id}`).innerText = "0";
                        }
                    }

                    unitMarkers[unit.id].setLatLng(unit.coords);
                    document.getElementById(`coords_${unit.id}`).innerText = `${unit.coords[0].toFixed(4)}, ${unit.coords[1].toFixed(4)}`;
                }
            });
        }, 200); 
    </script>
</body>
</html>
<?php ob_end_flush(); ?>