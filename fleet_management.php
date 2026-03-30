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
        <a href="dashboard.php" class="brand"><i class="fas fa-truck-medical"></i> AETMS</a>
        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="fas fa-border-all"></i> Command Center</a></li>
            <li class="nav-item"><a href="fleet_management.php" class="nav-link active"><i class="fas fa-ambulance"></i> Fleet Management</a></li>
            <li class="nav-item"><a href="live_tracking.php" class="nav-link"><i class="fas fa-map-location-dot"></i> Live Tracking</a></li>
            <li class="nav-item"><a href="analytics.php" class="nav-link"><i class="fas fa-chart-line"></i> Analytics & Logs</a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> System Settings</a></li>
            <li class="nav-item" style="margin-top: 40px;"><a href="gateway.php" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Terminate Session</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div class="search-bar" style="color: var(--text-muted);"><i class="fas fa-search" style="margin-right: 10px;"></i> Search fleet database...</div>
            <div class="org-profile">
                <div class="org-info" style="text-align: right;"><h4>Metro General Hospital</h4><span>EMS Division</span></div>
                <div class="org-avatar">MH</div>
            </div>
        </header>

        <div class="dashboard-container">
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h2>Fleet Inventory</h2>
                    <p>Manage emergency vehicles and EVOM hardware assignments.</p>
                </div>
                <button class="btn btn-submit" style="padding: 10px 20px; font-size: 14px;"><i class="fas fa-plus"></i> Register Vehicle</button>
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
                                <td><div style="font-weight: 500; color: #fff;">Ambulance 01</div><div style="font-size: 12px; color: var(--text-muted);">Plate: MH-01-AB-1234</div></td>
                                <td>Advanced Life Support (ALS)</td>
                                <td><i class="fas fa-microchip" style="color: var(--neon-blue); margin-right: 5px;"></i> NODE-882A</td>
                                <td><span class="badge badge-standby">Operational</span></td>
                                <td>
                                    <button class="btn-outline" style="padding: 6px 12px; border-radius: 4px; border: none; color: var(--neon-blue); cursor: pointer; background: transparent;"><i class="fas fa-edit"></i> Edit</button>
                                </td>
                            </tr>
                            <tr>
                                <td><div style="font-weight: 500; color: #fff;">Ambulance 02</div><div style="font-size: 12px; color: var(--text-muted);">Plate: MH-01-AB-5678</div></td>
                                <td>Basic Life Support (BLS)</td>
                                <td><i class="fas fa-microchip" style="color: var(--neon-blue); margin-right: 5px;"></i> NODE-883B</td>
                                <td><span class="badge badge-active">Dispatched</span></td>
                                <td>
                                    <button class="btn-outline" style="padding: 6px 12px; border-radius: 4px; border: none; color: var(--neon-blue); cursor: pointer; background: transparent;"><i class="fas fa-edit"></i> Edit</button>
                                </td>
                            </tr>
                            <tr>
                                <td><div style="font-weight: 500; color: #fff;">Ambulance 03</div><div style="font-size: 12px; color: var(--text-muted);">Plate: MH-01-AB-9012</div></td>
                                <td>Neonatal Transport</td>
                                <td><i class="fas fa-unlink" style="color: var(--text-muted); margin-right: 5px;"></i> Unassigned</td>
                                <td><span class="badge badge-offline">In Shop (Repairs)</span></td>
                                <td>
                                    <button class="btn-outline" style="padding: 6px 12px; border-radius: 4px; border: none; color: var(--neon-blue); cursor: pointer; background: transparent;"><i class="fas fa-edit"></i> Edit</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>