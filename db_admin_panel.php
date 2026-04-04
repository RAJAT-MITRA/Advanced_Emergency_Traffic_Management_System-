<?php
// STANDALONE ADMIN DATABASE MANAGER
// Do not link this to the main site navigation!

session_start();
$mysqli = new mysqli("localhost", "root", "", "aenamts");

if ($mysqli->connect_error) {
    die("<h2 style='color:red;'>Database Connection Failed: " . $mysqli->connect_error . "</h2>");
}

$message = "";

// ---------------------------------------------------------
// 1. HANDLE RECORD UPDATES & ADDITIONS
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // UPDATE AGENCY DETAILS
    if ($_POST['action'] === 'update_user') {
        $id = intval($_POST['user_id']);
        $agency_name = htmlspecialchars($_POST['agency_name']);
        $admin_name = htmlspecialchars($_POST['admin_name']);
        $email = htmlspecialchars($_POST['email']);
        $fleet_size = htmlspecialchars($_POST['fleet_size']);
        $official_id = htmlspecialchars($_POST['official_id']);
        $new_password = $_POST['new_password'];

        if (!empty($new_password)) {
            $hashed_pw = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $mysqli->prepare("UPDATE Users SET agency_name=?, admin_name=?, email=?, fleet_size=?, official_id=?, password_hash=? WHERE id=?");
            $stmt->bind_param("ssssssi", $agency_name, $admin_name, $email, $fleet_size, $official_id, $hashed_pw, $id);
        } else {
            $stmt = $mysqli->prepare("UPDATE Users SET agency_name=?, admin_name=?, email=?, fleet_size=?, official_id=? WHERE id=?");
            $stmt->bind_param("sssssi", $agency_name, $admin_name, $email, $fleet_size, $official_id, $id);
        }

        if ($stmt->execute()) {
            $message = "<div class='alert success'>Agency Record #$id updated successfully!</div>";
        } else {
            $message = "<div class='alert error'>Error updating record: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
    
    // ADD PERSONNEL
    if ($_POST['action'] === 'add_personnel') {
        $u_id = intval($_POST['user_id']);
        $name = htmlspecialchars($_POST['name']);
        $rfid = htmlspecialchars($_POST['rfid']);
        $unit = htmlspecialchars($_POST['unit']);
        $phone = "+91 00000 00000"; // Dummy fallback
        $blood = "O+"; // Dummy fallback
        $status = "Available";
        $efficiency = 100;
        $img = "https://ui-avatars.com/api/?name=".urlencode($name)."&background=random&color=fff";

        $stmt = $mysqli->prepare("INSERT INTO Personnel (user_id, name, phone, rfid, blood, unit, status, efficiency, img) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issssssis", $u_id, $name, $phone, $rfid, $blood, $unit, $status, $efficiency, $img);
        if ($stmt->execute()) $message = "<div class='alert success'>Personnel '$name' added to Agency #$u_id!</div>";
        $stmt->close();
    }

    // ADD VEHICLE
    if ($_POST['action'] === 'add_vehicle') {
        $u_id = intval($_POST['user_id']);
        $callsign = htmlspecialchars($_POST['callsign']);
        $type = htmlspecialchars($_POST['type']);
        $reg = htmlspecialchars($_POST['reg']);
        $make = "Unknown Make"; // Dummy fallback
        $status = "Available";

        $stmt = $mysqli->prepare("INSERT INTO Vehicles (user_id, callsign, type, reg, make, status) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssss", $u_id, $callsign, $type, $reg, $make, $status);
        if ($stmt->execute()) $message = "<div class='alert success'>Vehicle '$callsign' added to Agency #$u_id!</div>";
        $stmt->close();
    }
}

// ---------------------------------------------------------
// 2. HANDLE DELETIONS
// ---------------------------------------------------------
if (isset($_GET['delete_user_id'])) {
    $del_id = intval($_GET['delete_user_id']);
    $mysqli->query("DELETE FROM Personnel WHERE user_id = $del_id");
    $mysqli->query("DELETE FROM Vehicles WHERE user_id = $del_id");
    $mysqli->query("DELETE FROM Incidents WHERE user_id = $del_id"); // Added Incident Deletion
    $mysqli->query("DELETE FROM Users WHERE id = $del_id");
    $message = "<div class='alert success'>Agency #$del_id and all its fleet, personnel, and dispatches completely deleted.</div>";
}
if (isset($_GET['delete_person_id'])) {
    $del_id = intval($_GET['delete_person_id']);
    $mysqli->query("DELETE FROM Personnel WHERE id = $del_id");
    $message = "<div class='alert success'>Personnel record deleted.</div>";
}
if (isset($_GET['delete_vehicle_id'])) {
    $del_id = intval($_GET['delete_vehicle_id']);
    $mysqli->query("DELETE FROM Vehicles WHERE id = $del_id");
    $message = "<div class='alert success'>Vehicle record deleted.</div>";
}
if (isset($_GET['delete_incident_id'])) {
    $del_id = intval($_GET['delete_incident_id']);
    $mysqli->query("DELETE FROM Incidents WHERE id = $del_id");
    $message = "<div class='alert success'>Dispatch record permanently deleted.</div>";
}

// ---------------------------------------------------------
// 3. FETCH ALL DATA
// ---------------------------------------------------------
$users_by_dept = [
    'Law Enforcement' => [],
    'Emergency Medical Services (EMS)' => [],
    'Fire Department' => []
];

$result = $mysqli->query("SELECT * FROM Users ORDER BY id ASC");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $dept = $row['service_type'];
        if (!isset($users_by_dept[$dept])) { $users_by_dept[$dept] = []; }
        
        // Fetch sub-data for this user
        $p_res = $mysqli->query("SELECT * FROM Personnel WHERE user_id = " . $row['id']);
        $row['personnel'] = $p_res ? $p_res->fetch_all(MYSQLI_ASSOC) : [];
        
        $v_res = $mysqli->query("SELECT * FROM Vehicles WHERE user_id = " . $row['id']);
        $row['vehicles'] = $v_res ? $v_res->fetch_all(MYSQLI_ASSOC) : [];

        // Fetch incidents for this user
        $i_res = $mysqli->query("SELECT * FROM Incidents WHERE user_id = " . $row['id'] . " ORDER BY created_at DESC");
        $row['incidents'] = $i_res ? $i_res->fetch_all(MYSQLI_ASSOC) : [];

        $users_by_dept[$dept][] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | Master DB Records</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f0f2f5; color: #333; margin: 0; padding: 20px; }
        .header { background: #1e293b; color: white; padding: 20px 30px; border-radius: 8px; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { margin: 0; font-size: 24px; }
        .alert { padding: 15px; border-radius: 6px; margin-bottom: 20px; font-weight: bold; }
        .alert.success { background: #dcfce7; color: #065f46; border: 1px solid #a7f3d0; }
        .alert.error { background: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        
        .dept-section { margin-bottom: 40px; background: white; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); overflow: hidden; }
        .dept-header { background: #0f172a; padding: 15px 20px; font-size: 18px; font-weight: bold; color: #fff; border-bottom: 4px solid #3b82f6; }
        
        .user-card { border-bottom: 4px solid #e2e8f0; padding: 20px; }
        .user-main-info { display: flex; gap: 20px; align-items: flex-start; margin-bottom: 20px; }
        
        .logo-box { width: 80px; height: 80px; border-radius: 8px; background: #e2e8f0; display: flex; align-items: center; justify-content: center; overflow: hidden; flex-shrink: 0; border: 1px solid #cbd5e1; }
        .logo-box img { width: 100%; height: 100%; object-fit: cover; }
        .logo-box span { font-size: 12px; color: #64748b; text-align: center; }

        .form-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; flex-grow: 1; }
        .form-group { display: flex; flex-direction: column; gap: 5px; }
        .form-group label { font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; }
        .form-group input { padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 13px; }
        .form-group input:focus { border-color: #2563eb; outline: none; box-shadow: 0 0 0 2px rgba(37,99,235,0.2); }
        .form-group input[readonly] { background: #f1f5f9; color: #64748b; }

        .pw-notice { font-size: 11px; color: #ef4444; margin-top: 2px; }

        .action-column { display: flex; flex-direction: column; gap: 10px; width: 120px; flex-shrink: 0; }
        .btn { padding: 8px; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; text-align: center; font-size: 12px; color: white; text-decoration: none; }
        .btn-update { background-color: #2563eb; }
        .btn-update:hover { background-color: #1d4ed8; }
        .btn-delete { background-color: #ef4444; }
        .btn-delete:hover { background-color: #b91c1c; }
        .btn-add { background-color: #10b981; margin-top: 10px; }
        
        .sub-tables-container { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; background: #f8fafc; padding: 15px; border-radius: 8px; border: 1px solid #e2e8f0; }
        .sub-table-wrapper { background: #fff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 15px; }
        .sub-table-wrapper h4 { margin: 0 0 15px 0; font-size: 15px; color: #0f172a; border-bottom: 2px solid #e2e8f0; padding-bottom: 5px; }
        .sub-table-wrapper.full-width { grid-column: 1 / -1; }
        
        table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
        th, td { text-align: left; padding: 8px; border-bottom: 1px solid #e2e8f0; font-size: 12px; }
        th { color: #64748b; text-transform: uppercase; font-size: 10px; }
        .del-link { color: #ef4444; text-decoration: none; font-weight: bold; font-size: 16px; }
        .del-link:hover { color: #b91c1c; }

        .add-mini-form { display: flex; gap: 10px; }
        .add-mini-form input { flex: 1; padding: 6px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: 12px; }

        .status-badge { padding: 3px 6px; border-radius: 4px; font-size: 10px; font-weight: bold; }
        .status-active { background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; }
        .status-pending { background: #fef3c7; color: #b45309; border: 1px solid #fcd34d; }
        .status-resolved { background: #d1fae5; color: #047857; border: 1px solid #6ee7b7; }
    </style>
</head>
<body>

    <div class="header">
        <h1>🛠️ AETMS Master DB Records</h1>
        <div style="font-size: 14px;">Direct Database Access Mode</div>
    </div>

    <?php echo $message; ?>

    <?php foreach ($users_by_dept as $dept_name => $users): ?>
        <div class="dept-section">
            <div class="dept-header">
                <?php 
                    if (strpos($dept_name, 'Police') !== false || strpos($dept_name, 'Law') !== false) echo "🚓 ";
                    elseif (strpos($dept_name, 'Fire') !== false) echo "🚒 ";
                    elseif (strpos($dept_name, 'EMS') !== false || strpos($dept_name, 'Medical') !== false) echo "🚑 ";
                    echo htmlspecialchars($dept_name); 
                ?>
                <span style="font-size: 14px; font-weight: normal; color: #94a3b8; float: right;">(<?php echo count($users); ?> Agencies)</span>
            </div>

            <?php if (empty($users)): ?>
                <div style="padding: 20px; color: #64748b; font-style: italic;">No registered nodes in this department.</div>
            <?php else: ?>
                <?php foreach ($users as $u): ?>
                    <div class="user-card">
                        
                        <form method="POST" action="db_admin_panel.php" class="user-main-info">
                            <input type="hidden" name="action" value="update_user">
                            <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">

                            <div class="logo-box">
                                <?php if (!empty($u['agency_logo_path']) && file_exists($u['agency_logo_path'])): ?>
                                    <img src="<?php echo htmlspecialchars($u['agency_logo_path']); ?>" alt="Logo">
                                <?php else: ?>
                                    <span>No Logo</span>
                                <?php endif; ?>
                            </div>

                            <div class="form-grid">
                                <div class="form-group"><label>Database ID</label><input type="text" value="#<?php echo $u['id']; ?>" readonly></div>
                                <div class="form-group"><label>Agency Name</label><input type="text" name="agency_name" value="<?php echo htmlspecialchars($u['agency_name']); ?>" required></div>
                                <div class="form-group"><label>Admin Name</label><input type="text" name="admin_name" value="<?php echo htmlspecialchars($u['admin_name']); ?>" required></div>
                                <div class="form-group"><label>Login Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($u['email']); ?>" required></div>
                                <div class="form-group"><label>Fleet Size Est.</label><input type="text" name="fleet_size" value="<?php echo htmlspecialchars($u['fleet_size']); ?>"></div>
                                <div class="form-group"><label>Official Govt ID</label><input type="text" name="official_id" value="<?php echo htmlspecialchars($u['official_id']); ?>"></div>

                                <div class="form-group" style="grid-column: 1 / 3;">
                                    <label>Current Encrypted Hash (Hidden by Cryptography)</label>
                                    <input type="text" value="<?php echo htmlspecialchars($u['password_hash']); ?>" readonly style="font-family: monospace; font-size: 10px; background: #fee2e2; color: #b91c1c;">
                                </div>
                                <div class="form-group">
                                    <label>Force New Password</label>
                                    <input type="text" name="new_password" placeholder="Leave blank to keep current...">
                                    <span class="pw-notice">Typing here will overwrite the hash.</span>
                                </div>
                            </div>

                            <div class="action-column">
                                <button type="submit" class="btn btn-update">Save Agency</button>
                                <a href="?delete_user_id=<?php echo $u['id']; ?>" class="btn btn-delete" onclick="return confirm('WARNING: This wipes out the agency and ALL their fleet/personnel. Are you sure?');">Delete Agency</a>
                            </div>
                        </form>

                        <div class="sub-tables-container">
                            
                            <div class="sub-table-wrapper">
                                <h4>👨‍✈️ Personnel Roster (<?php echo count($u['personnel']); ?>)</h4>
                                <div style="max-height: 250px; overflow-y: auto;">
                                    <table>
                                        <tr><th>Name</th><th>RFID</th><th>Status</th><th></th></tr>
                                        <?php foreach($u['personnel'] as $p): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($p['name']); ?></td>
                                                <td><?php echo htmlspecialchars($p['rfid']); ?></td>
                                                <td><?php echo htmlspecialchars($p['status']); ?></td>
                                                <td style="text-align: right;"><a href="?delete_person_id=<?php echo $p['id']; ?>" class="del-link" title="Delete">×</a></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </table>
                                </div>
                                
                                <form method="POST" action="db_admin_panel.php" class="add-mini-form">
                                    <input type="hidden" name="action" value="add_personnel">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <input type="text" name="name" placeholder="Name" required>
                                    <input type="text" name="rfid" placeholder="RFID" required>
                                    <input type="text" name="unit" placeholder="Unit">
                                    <button type="submit" class="btn btn-add" style="margin: 0;">Add</button>
                                </form>
                            </div>

                            <div class="sub-table-wrapper">
                                <h4>🚑 Fleet Vehicles (<?php echo count($u['vehicles']); ?>)</h4>
                                <div style="max-height: 250px; overflow-y: auto;">
                                    <table>
                                        <tr><th>Callsign</th><th>Type</th><th>Status</th><th></th></tr>
                                        <?php foreach($u['vehicles'] as $v): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($v['callsign']); ?></td>
                                                <td><?php echo htmlspecialchars($v['type']); ?></td>
                                                <td><?php echo htmlspecialchars($v['status']); ?></td>
                                                <td style="text-align: right;"><a href="?delete_vehicle_id=<?php echo $v['id']; ?>" class="del-link" title="Delete">×</a></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </table>
                                </div>
                                
                                <form method="POST" action="db_admin_panel.php" class="add-mini-form">
                                    <input type="hidden" name="action" value="add_vehicle">
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <input type="text" name="callsign" placeholder="Callsign" required>
                                    <input type="text" name="type" placeholder="Type" required>
                                    <input type="text" name="reg" placeholder="Reg No">
                                    <button type="submit" class="btn btn-add" style="margin: 0;">Add</button>
                                </form>
                            </div>

                            <div class="sub-table-wrapper full-width">
                                <h4>🚨 Incident Records / Dispatches (<?php echo count($u['incidents']); ?>)</h4>
                                <div style="max-height: 300px; overflow-y: auto; overflow-x: auto;">
                                    <table>
                                        <tr>
                                            <th>ID</th>
                                            <th>Timestamp</th>
                                            <th>Caller / Reporter</th>
                                            <th>Type & Severity</th>
                                            <th>Target Location</th>
                                            <th>Assigned Resources</th>
                                            <th>DB Status</th>
                                            <th></th>
                                        </tr>
                                        <?php foreach($u['incidents'] as $inc): ?>
                                            <tr>
                                                <td style="font-family: monospace; color: #64748b;">#<?php echo $inc['id']; ?></td>
                                                <td style="font-size: 11px;"><?php echo $inc['created_at']; ?></td>
                                                <td style="font-weight: bold;"><?php echo htmlspecialchars($inc['caller_name']); ?></td>
                                                <td>
                                                    <?php echo htmlspecialchars($inc['incident_type']); ?><br>
                                                    <span style="font-size: 10px; color: #ef4444;"><?php echo htmlspecialchars($inc['severity']); ?></span>
                                                </td>
                                                <td>
                                                    <?php echo htmlspecialchars($inc['location_desc']); ?><br>
                                                    <span style="font-size: 10px; font-family: monospace;"><?php echo $inc['lat']; ?>, <?php echo $inc['lng']; ?></span>
                                                </td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($inc['assigned_unit']); ?></strong><br>
                                                    <span style="font-size: 11px; color: #475569;"><i class="fas fa-user"></i> <?php echo htmlspecialchars($inc['assigned_personnel']); ?></span>
                                                </td>
                                                <td>
                                                    <?php 
                                                        $statClass = 'status-resolved';
                                                        if ($inc['status'] === 'Active') $statClass = 'status-active';
                                                        if ($inc['status'] === 'Clearance Requested') $statClass = 'status-pending';
                                                    ?>
                                                    <span class="status-badge <?php echo $statClass; ?>"><?php echo htmlspecialchars($inc['status']); ?></span>
                                                </td>
                                                <td style="text-align: right;"><a href="?delete_incident_id=<?php echo $inc['id']; ?>" class="del-link" title="Delete Permanent Record" onclick="return confirm('Delete this record permanently from the database?');">×</a></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if(empty($u['incidents'])): ?>
                                            <tr><td colspan="8" style="text-align:center; color: #94a3b8; font-style:italic; padding: 20px;">No incidents recorded for this agency yet.</td></tr>
                                        <?php endif; ?>
                                    </table>
                                </div>
                            </div>

                        </div> </div> <?php endforeach; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

</body>
</html>