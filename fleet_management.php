<?php
// Prevent caching to ensure instant styling updates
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

// ---------------------------------------------------------
// CONNECT TO MYSQL DATABASE
// ---------------------------------------------------------
$mysqli = new mysqli("localhost", "root", "", "aenamts");

if ($mysqli->connect_error) {
    die("Database connection failed: " . $mysqli->connect_error);
}

// ---------------------------------------------------------
// AUTO-SEED DUMMY DATA IF DATABASE IS EMPTY
// ---------------------------------------------------------
// 1. Check & Seed Personnel
$check_p = $mysqli->query("SELECT COUNT(*) as count FROM Personnel WHERE user_id = $user_id");
$row_p = $check_p->fetch_assoc();
if ($row_p['count'] == 0) {
    $dummy_personnel = [
        ['Arindam Ghosh', '+91 98765 43210', 'KLY-8472', 'O+', 'UNIT-04', 'On Duty', 92, 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=100&q=80'],
        ['Sneha Das', '+91 87654 32109', 'KLY-9912', 'B+', 'UNIT-09', 'On Duty', 88, 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=100&q=80'],
        ['Rohan Chatterjee', '+91 76543 21098', 'KLY-1104', 'A-', 'HQ Pool', 'Off Duty', 96, 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=100&q=80']
    ];
    $stmt_p = $mysqli->prepare("INSERT INTO Personnel (user_id, name, phone, rfid, blood, unit, status, efficiency, img) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    foreach ($dummy_personnel as $dp) {
        $stmt_p->bind_param("issssssis", $user_id, $dp[0], $dp[1], $dp[2], $dp[3], $dp[4], $dp[5], $dp[6], $dp[7]);
        $stmt_p->execute();
    }
    $stmt_p->close();
}

// 2. Check & Seed Vehicles
$check_v = $mysqli->query("SELECT COUNT(*) as count FROM Vehicles WHERE user_id = $user_id");
$row_v = $check_v->fetch_assoc();
if ($row_v['count'] == 0) {
    $dummy_vehicles = [
        ['UNIT-04', 'Interceptor SUV', 'WB 89 AB 1234', 'Mahindra Scorpio', 'Deployed'],
        ['UNIT-09', 'Patrol Sedan', 'WB 89 CD 5678', 'Tata Nexon', 'Deployed'],
        ['UNIT-12', 'Heavy Rescue', 'WB 89 EF 9012', 'Ashok Leyland', 'Maintenance']
    ];
    $stmt_v = $mysqli->prepare("INSERT INTO Vehicles (user_id, callsign, type, reg, make, status) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($dummy_vehicles as $dv) {
        $stmt_v->bind_param("isssss", $user_id, $dv[0], $dv[1], $dv[2], $dv[3], $dv[4]);
        $stmt_v->execute();
    }
    $stmt_v->close();
}

// ---------------------------------------------------------
// Handle Form Submissions & Deletions
// ---------------------------------------------------------
if (isset($_GET['action']) && isset($_GET['id'])) {
    $del_id = intval($_GET['id']);
    if ($_GET['action'] === 'delete_person') {
        $mysqli->query("DELETE FROM Personnel WHERE id = $del_id AND user_id = $user_id");
        header("Location: fleet_management.php"); exit();
    }
    if ($_GET['action'] === 'delete_vehicle') {
        $mysqli->query("DELETE FROM Vehicles WHERE id = $del_id AND user_id = $user_id");
        header("Location: fleet_management.php"); exit();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Save New Personnel
    if (isset($_POST['action']) && $_POST['action'] === 'register_personnel') {
        $name = htmlspecialchars($_POST['p_name']);
        $phone = htmlspecialchars($_POST['p_phone']);
        $rfid = htmlspecialchars($_POST['p_rfid']);
        $blood = htmlspecialchars($_POST['p_blood']);
        $unit = 'Unassigned';
        $status = 'Available';
        $efficiency = rand(80, 100); 
        
        $img_src = 'https://ui-avatars.com/api/?name=' . urlencode($name) . '&background=random&color=fff';
        
        if (isset($_FILES['p_photo']) && $_FILES['p_photo']['error'] == 0) {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            $filename = 'p_' . time() . '_' . basename($_FILES['p_photo']['name']);
            if (move_uploaded_file($_FILES['p_photo']['tmp_name'], $upload_dir . $filename)) {
                $img_src = $upload_dir . $filename;
            }
        }

        $stmt = $mysqli->prepare("INSERT INTO Personnel (user_id, name, phone, rfid, blood, unit, status, efficiency, img) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssssis", $user_id, $name, $phone, $rfid, $blood, $unit, $status, $efficiency, $img_src);
        $stmt->execute();
        $stmt->close();

        header("Location: fleet_management.php");
        exit();
    }

    // Save New Vehicle
    if (isset($_POST['action']) && $_POST['action'] === 'register_vehicle') {
        $callsign = htmlspecialchars($_POST['v_callsign']);
        $type = htmlspecialchars($_POST['v_type']);
        $reg = htmlspecialchars($_POST['v_reg']);
        $make = htmlspecialchars($_POST['v_make']);
        $status = 'Available';

        $stmt = $mysqli->prepare("INSERT INTO Vehicles (user_id, callsign, type, reg, make, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $user_id, $callsign, $type, $reg, $make, $status);
        $stmt->execute();
        $stmt->close();

        header("Location: fleet_management.php");
        exit();
    }
}

// ---------------------------------------------------------
// FETCH DATA FROM DATABASE
// ---------------------------------------------------------
$personnel_list = [];
$res = $mysqli->query("SELECT * FROM Personnel WHERE user_id = $user_id ORDER BY id DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $personnel_list[] = $row;
    }
}

$vehicle_list = [];
$res = $mysqli->query("SELECT * FROM Vehicles WHERE user_id = $user_id ORDER BY id DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $vehicle_list[] = $row;
    }
}

// DATA AGGREGATION FOR CHARTS
$personnel_names = [];
$personnel_efficiency = [];
$display_count = 0;
foreach($personnel_list as $p) {
    if ($display_count >= 6) break;
    $first_name = explode(' ', trim($p['name']))[0]; 
    $personnel_names[] = $first_name;
    $personnel_efficiency[] = $p['efficiency'];
    $display_count++;
}
if(empty($personnel_names)) { $personnel_names = ['No Data']; $personnel_efficiency = [0]; }

$fleet_type_counts = [];
foreach($vehicle_list as $v) {
    $type = $v['type'] ?? 'Unknown';
    $fleet_type_counts[$type] = ($fleet_type_counts[$type] ?? 0) + 1;
}
if(empty($fleet_type_counts)) { $fleet_type_counts['No Data'] = 1; }

// LOGO LOGIC
$ui_avatar_text = substr($agency_name, 0, 2);
$has_custom_logo = isset($_SESSION['agency_logo']) && file_exists($_SESSION['agency_logo']);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | Fleet & Personnel Registry</title>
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

        .main-content { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }
        .top-header { height: 100px; padding: 0 50px; display: flex; justify-content: flex-end; align-items: center; background: rgba(11, 19, 32, 0.8); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.05); position: sticky; top: 0; z-index: 50; }
        .org-profile { display: flex; align-items: center; gap: 15px; }
        .org-avatar { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 16px; color: #fff; background: var(--agency-color); object-fit: cover;}

        .dashboard-container { padding: 40px; display: flex; flex-direction: column; gap: 40px; }
        .section-header h2 { font-size: 28px; font-weight: 600; margin-bottom: 5px; }
        .section-header p { color: var(--text-muted); font-size: 14px; }

        .charts-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; align-items: start; margin-bottom: -15px; }
        .content-grid { display: grid; grid-template-columns: minmax(0, 1.5fr) minmax(400px, 1fr); gap: 24px; align-items: start; }
        
        .panel { background: var(--bg-panel); border: 1px solid var(--border-color); border-radius: 16px; padding: 24px; backdrop-filter: blur(10px); display: flex; flex-direction: column; }
        .panel-title { font-size: 16px; font-weight: 600; text-transform: uppercase; color: #fff; margin-bottom: 20px; display: flex; justify-content: space-between; }

        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { text-align: left; padding: 15px; color: var(--text-muted); font-size: 12px; border-bottom: 1px solid var(--border-color); }
        .data-table td { padding: 15px; font-size: 13px; border-bottom: 1px solid rgba(255,255,255,0.03); }
        .data-table tr:hover td { background: rgba(255,255,255,0.02); }
        .avatar-group { display: flex; align-items: center; gap: 12px; }
        .avatar-img { width: 40px; height: 40px; border-radius: 50%; object-fit: cover; background: #334155; }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .badge-active { background: rgba(16, 185, 129, 0.15); color: var(--success-green); }
        .badge-standby { background: rgba(255,255,255,0.1); color: var(--text-muted); }
        .badge-warning { background: rgba(245, 158, 11, 0.15); color: var(--warning-yellow); }

        .btn-remove { color: var(--text-muted); transition: 0.3s; cursor: pointer; text-decoration: none; padding: 8px; display: inline-block; border-radius: 4px; }
        .btn-remove:hover { color: var(--neon-red); background: rgba(239, 68, 68, 0.1); }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px; }
        .form-group { display: flex; flex-direction: column; gap: 8px; }
        .form-group.full-width { grid-column: 1 / -1; }
        .form-label { font-size: 12px; color: var(--text-muted); font-weight: 500; text-transform: uppercase; }
        .form-control { background: rgba(0,0,0,0.3); border: 1px solid var(--border-color); padding: 12px 15px; border-radius: 8px; color: #fff; font-size: 14px; outline: none; transition: 0.3s; width: 100%; }
        .form-control:focus { border-color: var(--agency-color); box-shadow: 0 0 0 3px rgba(<?php echo hexdec(substr($ui_hex, 1, 2)); ?>, <?php echo hexdec(substr($ui_hex, 3, 2)); ?>, <?php echo hexdec(substr($ui_hex, 5, 2)); ?>, 0.1); }
        
        .upload-zone { border: 2px dashed rgba(255,255,255,0.15); background: rgba(0,0,0,0.2); border-radius: 12px; padding: 15px; text-align: center; transition: 0.3s; cursor: pointer; position: relative; }
        .upload-zone:hover { border-color: var(--agency-color); background: rgba(255,255,255,0.02); }
        .upload-icon { font-size: 24px; color: var(--agency-color); margin-bottom: 8px; }
        .upload-text { font-size: 12px; color: var(--text-main); margin-bottom: 4px; font-weight: 500; }
        .upload-hint { font-size: 10px; color: var(--text-muted); }
        .upload-input { position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }

        .btn-submit { background: var(--agency-color); color: #fff; border: none; padding: 14px; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; transition: 0.3s; width: 100%; margin-top: 10px; text-transform: uppercase; letter-spacing: 1px; }
        .btn-submit:hover { filter: brightness(1.2); transform: translateY(-2px); }
        
        .section-heading { font-size: 14px; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; font-weight: 600; margin-bottom: -10px; display: flex; align-items: center; gap: 10px; }
        .section-heading::after { content: ""; flex: 1; height: 1px; background: var(--border-color); }
    </style>
</head>
<body>

    <aside class="sidebar">
        <a href="dashboard.php" class="brand"><i class="logo"><img src="images/Aetms.png" alt="AETMS Logo" style="height: 45px; width: auto; object-fit: contain;"></i> AETMS</a>
        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="fas fa-border-all"></i> Command Center</a></li>
            <li class="nav-item"><a href="dispatch.php" class="nav-link"><i class="fas fa-headset"></i> Dispatch Console</a></li>
            <li class="nav-item"><a href="fleet_management.php" class="nav-link active"><i class="fas <?php echo $ui_icon_fleet; ?>"></i> Fleet Management</a></li>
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
                <h2>Fleet & Personnel Registry</h2>
                <p>Manage active rosters, vehicle assignments, and official documentation.</p>
            </div>

            <div class="section-heading">Analytics Overview</div>
            <div class="charts-grid">
                
                <div class="panel">
                    <div class="panel-title" style="color: <?php echo $ui_color; ?>;">Personnel Work Efficiency (%)</div>
                    <div style="position: relative; height: 200px; width: 100%;">
                        <canvas id="personnelEfficiencyChart"></canvas>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-title" style="color: var(--success-green);">Fleet Composition (Type & Number)</div>
                    <div style="position: relative; height: 200px; width: 100%;">
                        <canvas id="fleetTypeChart"></canvas>
                    </div>
                </div>

            </div>

            <div class="section-heading">Personnel Sector</div>
            <div class="content-grid">
                
                <div class="panel" style="height: 100%;">
                    <div class="panel-title">Active Roster 
                        <span class="badge badge-active" style="font-size: 12px; padding: 6px 12px;"><?php echo count($personnel_list); ?> Total</span>
                    </div>
                    
                    <div style="overflow-x: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Personnel Info</th>
                                    <th>RFID / Badge</th>
                                    <th>Efficiency</th>
                                    <th>Assigned Unit</th>
                                    <th>Status</th>
                                    <th style="width: 50px; text-align: center;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($personnel_list)): ?>
                                    <tr><td colspan="6" style="text-align:center; padding: 20px; color: var(--text-muted);">No personnel registered yet. Use the form to add your first officer.</td></tr>
                                <?php endif; ?>
                                
                                <?php foreach($personnel_list as $person): ?>
                                <tr>
                                    <td>
                                        <div class="avatar-group">
                                            <img src="<?php echo htmlspecialchars($person['img']); ?>" class="avatar-img" alt="Avatar">
                                            <div>
                                                <div style="color: #fff; font-weight: 500;"><?php echo htmlspecialchars($person['name']); ?></div>
                                                <div style="color: var(--text-muted); font-size: 11px;"><?php echo htmlspecialchars($person['phone']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td style="font-family: monospace; color: var(--text-muted);">#<?php echo htmlspecialchars($person['rfid']); ?></td>
                                    
                                    <td>
                                        <div style="font-weight: 600; color: <?php echo ($person['efficiency'] >= 90) ? 'var(--success-green)' : (($person['efficiency'] >= 80) ? 'var(--warning-yellow)' : 'var(--neon-red)'); ?>;">
                                            <?php echo htmlspecialchars($person['efficiency']); ?>%
                                        </div>
                                    </td>

                                    <td><i class="fas <?php echo ($person['unit'] == 'Unassigned' || $person['unit'] == 'HQ Pool') ? 'fa-warehouse' : $ui_icon_fleet; ?>" style="color: <?php echo ($person['unit'] == 'Unassigned' || $person['unit'] == 'HQ Pool') ? 'var(--text-muted)' : $ui_color; ?>;"></i> <?php echo htmlspecialchars($person['unit']); ?></td>
                                    <td>
                                        <?php if($person['status'] == 'On Duty'): ?>
                                            <span class="badge badge-active">On Duty</span>
                                        <?php elseif($person['status'] == 'Available'): ?>
                                            <span class="badge" style="background: rgba(14, 165, 233, 0.15); color: var(--neon-blue);">Available</span>
                                        <?php else: ?>
                                            <span class="badge badge-standby">Off Duty</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <a href="?action=delete_person&id=<?php echo htmlspecialchars($person['id']); ?>" class="btn-remove" title="Remove Personnel" onclick="return confirm('Are you sure you want to remove <?php echo htmlspecialchars($person['name']); ?>?');">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-title" style="color: <?php echo $ui_color; ?>;">
                        <div><i class="fas fa-user-plus" style="margin-right: 10px;"></i> Register Personnel</div>
                    </div>
                    
                    <form action="fleet_management.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="register_personnel">
                        
                        <div class="form-group full-width" style="margin-bottom: 15px;">
                            <label class="form-label" style="color: var(--agency-color);">Personnel Profile Photo</label>
                            <div class="upload-zone" style="padding: 15px;">
                                <input type="file" name="p_photo" class="upload-input" accept="image/jpeg, image/png">
                                <i class="fas fa-camera upload-icon" style="font-size: 20px; margin-bottom: 5px;"></i>
                                <div class="upload-text">Select Portrait Image (JPG/PNG)</div>
                            </div>
                        </div>

                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label class="form-label">Full Legal Name</label>
                                <input type="text" name="p_name" class="form-control" placeholder="e.g. Rahul Sen" required>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Badge / RFID No.</label>
                                <input type="text" name="p_rfid" class="form-control" placeholder="e.g. KLY-1029" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Blood Group</label>
                                <select name="p_blood" class="form-control" required>
                                    <option value="" disabled selected>Select Type</option>
                                    <option value="A+">A+</option><option value="A-">A-</option>
                                    <option value="B+">B+</option><option value="B-">B-</option>
                                    <option value="O+">O+</option><option value="O-">O-</option>
                                    <option value="AB+">AB+</option><option value="AB-">AB-</option>
                                </select>
                            </div>

                            <div class="form-group full-width">
                                <label class="form-label">Contact Number (+91)</label>
                                <input type="tel" name="p_phone" class="form-control" placeholder="10-digit mobile number" pattern="[0-9]{10}" required>
                            </div>
                        </div>

                        <div class="form-group full-width" style="margin-top: 10px;">
                            <label class="form-label" style="color: var(--warning-yellow);">Driving License Verification</label>
                            <input type="text" class="form-control" placeholder="Enter DL Number (e.g. WB-1520...)" style="margin-bottom: 10px;" required>
                            <div class="upload-zone">
                                <input type="file" name="p_dl_file" class="upload-input" accept="image/jpeg, image/png, application/pdf">
                                <i class="fas fa-id-card upload-icon" style="color: var(--warning-yellow); font-size: 20px;"></i>
                                <div class="upload-text">Drag & Drop License</div>
                            </div>
                        </div>

                        <div class="form-group full-width" style="margin-top: 15px;">
                            <label class="form-label" style="color: var(--neon-blue);">Aadhaar Card (Govt ID)</label>
                            <input type="text" class="form-control" placeholder="Enter 12-Digit Aadhaar Number" pattern="[0-9]{12}" style="margin-bottom: 10px;" required>
                            <div class="upload-zone">
                                <input type="file" name="p_aadhaar_file" class="upload-input" accept="image/jpeg, image/png, application/pdf">
                                <i class="fas fa-address-card upload-icon" style="color: var(--neon-blue); font-size: 20px;"></i>
                                <div class="upload-text">Drag & Drop Aadhaar Card</div>
                            </div>
                        </div>

                        <div style="margin-top: 25px;">
                            <button type="submit" class="btn-submit">
                                <i class="fas fa-check-circle" style="margin-right: 8px;"></i> Authorize Personnel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="section-heading">Fleet Sector</div>
            <div class="content-grid">
                
                <div class="panel" style="height: 100%;">
                    <div class="panel-title">Registered Fleet Vehicles
                        <span class="badge" style="background: rgba(14, 165, 233, 0.15); color: var(--neon-blue); font-size: 12px; padding: 6px 12px;"><i class="fas <?php echo $ui_icon_fleet; ?>"></i> <?php echo count($vehicle_list); ?> Units</span>
                    </div>
                    
                    <div style="overflow-x: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Callsign & Type</th>
                                    <th>Registration Number</th>
                                    <th>Make / Model</th>
                                    <th>Status</th>
                                    <th style="width: 50px; text-align: center;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(empty($vehicle_list)): ?>
                                    <tr><td colspan="5" style="text-align:center; padding: 20px; color: var(--text-muted);">No vehicles registered yet. Add your first fleet unit.</td></tr>
                                <?php endif; ?>

                                <?php foreach($vehicle_list as $vehicle): ?>
                                <tr>
                                    <td>
                                        <div style="color: #fff; font-weight: 500;"><i class="fas <?php echo $ui_icon_fleet; ?>" style="color: <?php echo $ui_color; ?>; margin-right: 5px;"></i> <?php echo htmlspecialchars($vehicle['callsign']); ?></div>
                                        <div style="color: var(--text-muted); font-size: 11px;"><?php echo htmlspecialchars($vehicle['type']); ?></div>
                                    </td>
                                    <td style="font-family: monospace; color: var(--text-main);"><?php echo htmlspecialchars($vehicle['reg']); ?></td>
                                    <td style="color: var(--text-muted);"><?php echo htmlspecialchars($vehicle['make']); ?></td>
                                    <td>
                                        <?php if($vehicle['status'] == 'Deployed'): ?>
                                            <span class="badge badge-active">Deployed</span>
                                        <?php elseif($vehicle['status'] == 'Available'): ?>
                                            <span class="badge" style="background: rgba(14, 165, 233, 0.15); color: var(--neon-blue);">Available</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Maintenance</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="text-align: center;">
                                        <a href="?action=delete_vehicle&id=<?php echo htmlspecialchars($vehicle['id']); ?>" class="btn-remove" title="Remove Vehicle" onclick="return confirm('Are you sure you want to remove <?php echo htmlspecialchars($vehicle['callsign']); ?>?');">
                                            <i class="fas fa-trash-alt"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-title" style="color: var(--success-green);">
                        <div><i class="fas <?php echo $ui_icon_fleet; ?>" style="margin-right: 10px;"></i> Register Fleet Vehicle</div>
                    </div>

                    <form action="fleet_management.php" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="action" value="register_vehicle">
                        
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label class="form-label">Unit Name / Callsign</label>
                                <input type="text" name="v_callsign" class="form-control" placeholder="e.g. UNIT-14" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Vehicle Type</label>
                                <select name="v_type" class="form-control" required>
                                    <option value="" disabled selected>Select Category</option>
                                    <option value="Ambulance (ALS)">Ambulance (ALS)</option>
                                    <option value="Ambulance (BLS)">Ambulance (BLS)</option>
                                    <option value="Fire Engine (Pumper)">Fire Engine (Pumper)</option>
                                    <option value="Rescue Tender">Rescue Tender</option>
                                    <option value="Patrol SUV">Patrol SUV</option>
                                    <option value="Interceptor">Interceptor</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Registration No.</label>
                                <input type="text" name="v_reg" class="form-control" placeholder="e.g. WB 89 AB 1234" required>
                            </div>

                            <div class="form-group full-width">
                                <label class="form-label">Make & Model</label>
                                <input type="text" name="v_make" class="form-control" placeholder="e.g. Tata Force Traveller / Mahindra Scorpio" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Chassis Number (VIN)</label>
                                <input type="text" name="v_vin" class="form-control" placeholder="17-Character VIN" required>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Mfg. Year</label>
                                <input type="number" name="v_year" class="form-control" placeholder="YYYY" min="2000" max="2026" required>
                            </div>
                            
                            <div class="form-group full-width">
                                <label class="form-label">Fuel / Powertrain Type</label>
                                <select name="v_fuel" class="form-control" required>
                                    <option value="" disabled selected>Select Fuel Type</option>
                                    <option value="Diesel">Diesel</option>
                                    <option value="Petrol">Petrol</option>
                                    <option value="EV">Electric (EV)</option>
                                    <option value="CNG">CNG</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group full-width" style="margin-top: 15px;">
                            <label class="form-label" style="color: var(--success-green);">Vehicle Registration Certificate (RC)</label>
                            <div class="upload-zone">
                                <input type="file" name="v_rc_file" class="upload-input" accept="image/jpeg, image/png, application/pdf">
                                <i class="fas fa-file-invoice upload-icon" style="color: var(--success-green);"></i>
                                <div class="upload-text">Drag & Drop RC Document or Browse</div>
                                <div class="upload-hint">Upload Official RC Copy (JPG, PNG, PDF)</div>
                            </div>
                        </div>

                        <div style="margin-top: 30px;">
                            <button type="submit" class="btn-submit" style="background: var(--success-green);">
                                <i class="fas fa-truck-ramp-box" style="margin-right: 8px;"></i> Commission Vehicle
                            </button>
                        </div>
                    </form>
                </div>
                
            </div>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        Chart.defaults.color = '#94a3b8';
        Chart.defaults.font.family = "'Poppins', sans-serif";

        const ctxPersonnel = document.getElementById('personnelEfficiencyChart').getContext('2d');
        new Chart(ctxPersonnel, {
            type: 'bar',
            data: {
                labels: <?php echo json_encode($personnel_names); ?>,
                datasets: [{
                    label: 'Efficiency %',
                    data: <?php echo json_encode($personnel_efficiency); ?>,
                    backgroundColor: '<?php echo $ui_hex; ?>',
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: function(context) { return context.raw + '% Efficiency'; } } }
                },
                scales: {
                    y: { 
                        beginAtZero: true, 
                        max: 100, 
                        grid: { color: 'rgba(255,255,255,0.05)' },
                        ticks: { callback: function(value) { return value + '%'; } }
                    },
                    x: { grid: { display: false }, ticks: { color: '#e2e8f0', font: {size: 11} } }
                }
            }
        });

        const ctxFleet = document.getElementById('fleetTypeChart').getContext('2d');
        new Chart(ctxFleet, {
            type: 'doughnut',
            data: {
                labels: <?php echo json_encode(array_keys($fleet_type_counts)); ?>,
                datasets: [{
                    data: <?php echo json_encode(array_values($fleet_type_counts)); ?>,
                    backgroundColor: ['#10b981', '#f59e0b', '#0ea5e9', '#8b5cf6', '#ef4444', '#ec4899'],
                    borderWidth: 0,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 12, font: { size: 12 }, color: '#e2e8f0', padding: 15 } }
                },
                cutout: '70%'
            }
        });

        document.querySelectorAll('.upload-input').forEach(input => {
            input.addEventListener('change', function(e) {
                if(e.target.files.length > 0) {
                    let fileName = e.target.files[0].name;
                    let textDiv = e.target.parentElement.querySelector('.upload-text');
                    textDiv.innerText = "Selected: " + fileName;
                    textDiv.style.color = "var(--text-main)";
                    e.target.parentElement.style.borderColor = "var(--text-main)";
                    e.target.parentElement.style.background = "rgba(255,255,255,0.05)";
                }
            });
        });
    </script>
</body>
</html>