<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | Analytics & Logs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
    <aside class="sidebar">
        <a href="dashboard.php" class="brand"><i class="fas fa-truck-medical"></i> AETMS</a>
        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="fas fa-border-all"></i> Command Center</a></li>
            <li class="nav-item"><a href="fleet_management.php" class="nav-link"><i class="fas fa-ambulance"></i> Fleet Management</a></li>
            <li class="nav-item"><a href="live_tracking.php" class="nav-link"><i class="fas fa-map-location-dot"></i> Live Tracking</a></li>
            <li class="nav-item"><a href="analytics.php" class="nav-link active"><i class="fas fa-chart-line"></i> Analytics & Logs</a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> System Settings</a></li>
            <li class="nav-item" style="margin-top: 40px;"><a href="gateway.php" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Terminate Session</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div class="search-bar" style="color: var(--text-muted);"><i class="fas fa-calendar" style="margin-right: 10px;"></i> Viewing Data: Last 30 Days</div>
            <div class="org-profile">
                <div class="org-info" style="text-align: right;"><h4>Metro General Hospital</h4><span>EMS Division</span></div>
                <div class="org-avatar">MH</div>
            </div>
        </header>

        <div class="dashboard-container">
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h2>Performance Analytics</h2>
                    <p>Review response times, preemption efficiency, and system incident logs.</p>
                </div>
                <button class="btn btn-outline" style="padding: 10px 20px; font-size: 14px; background: transparent; border: 1px solid var(--border-color); color: var(--text-main);"><i class="fas fa-download"></i> Export CSV</button>
            </div>

            <div class="content-grid" style="margin-bottom: 24px;">
                <div class="panel">
                    <div class="panel-title">Response Time Trends (AETMS Active vs Inactive)</div>
                    <div class="map-placeholder" style="height: 250px; background: transparent; border: none;">
                        <p style="color: var(--text-muted);">[ Chart.js / D3.js Line Graph Placeholder ]</p>
                    </div>
                </div>
                <div class="panel">
                    <div class="panel-title">Intersection Hotspots</div>
                    <div class="map-placeholder" style="height: 250px; background: transparent; border: none;">
                         <p style="color: var(--text-muted);">[ Chart.js Pie Chart Placeholder ]</p>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-title">System Event Logs</div>
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>Event Type</th>
                                <th>Source ID</th>
                                <th>Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td style="color: var(--text-muted);">2026-03-30 22:05:12</td>
                                <td><span class="badge badge-active" style="background: rgba(14, 165, 233, 0.15); color: var(--neon-blue);">Preemption Request</span></td>
                                <td>NODE-IN-402</td>
                                <td>EVOM-883B successfully overrode local traffic logic.</td>
                            </tr>
                            <tr>
                                <td style="color: var(--text-muted);">2026-03-30 21:42:01</td>
                                <td><span class="badge badge-standby">Driver Authenticated</span></td>
                                <td>RFID-8472-A</td>
                                <td>Marcus Johnson logged into MED-04.</td>
                            </tr>
                            <tr>
                                <td style="color: var(--text-muted);">2026-03-30 20:15:44</td>
                                <td><span class="badge badge-offline" style="background: rgba(245, 158, 11, 0.15); color: var(--warning-yellow);">Connection Lost</span></td>
                                <td>NODE-IN-105</td>
                                <td>Intersection node failed to ping central server for 60s.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>