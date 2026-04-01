<?php
session_start();

// Security check
if (!isset($_SESSION['user_id'])) { 
    header("Location: gateway.php"); 
    exit(); 
}

$agency_name = $_SESSION['agency_name'] ?? 'Unknown Agency';
$service_type = $_SESSION['service_type'] ?? 'Emergency Medical Services (EMS)';

// Dynamic UI Logic
// Dynamic UI Logic
if (strpos($service_type, 'Law Enforcement') !== false) {
    $ui_icon_main = 'fa-shield-halved';
    $ui_icon_fleet = 'fa-car-side'; // Changed from fa-car-on
    $ui_color = 'var(--neon-blue)';
    $ui_hex = '#0ea5e9'; 
    $ui_avatar = substr($agency_name, 0, 2);
} elseif (strpos($service_type, 'Fire') !== false) {
    $ui_icon_main = 'fa-fire-extinguisher';
    $ui_icon_fleet = 'fa-truck-fast'; // Changed from fa-fire-truck (often Pro-restricted)
    $ui_color = '#f59e0b'; 
    $ui_hex = '#f59e0b'; 
    $ui_avatar = substr($agency_name, 0, 2);
} else {
    $ui_icon_main = 'fa-truck-medical';
    $ui_icon_fleet = 'fa-ambulance'; // Standard Free Icon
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
    <title>AETMS | Analytics & Logs</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
    
    <aside class="sidebar">
        <a href="dashboard.php" class="brand"><i class="fas <?php echo $ui_icon_main; ?>" style="color: <?php echo $ui_color; ?>;"></i> AETMS</a>
        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="fas fa-border-all"></i> Command Center</a></li>
            <li class="nav-item"><a href="fleet_management.php" class="nav-link"><i class="fas <?php echo $ui_icon_fleet; ?>"></i> Fleet Management</a></li>
            <li class="nav-item"><a href="live_tracking.php" class="nav-link"><i class="fas fa-map-location-dot"></i> Live Tracking</a></li>
            <li class="nav-item"><a href="analytics.php" class="nav-link active"><i class="fas fa-chart-line"></i> Analytics & Logs</a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> System Settings</a></li>
            <li class="nav-item" style="margin-top: auto; padding-top: 40px;"><a href="logout.php" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Terminate Session</a></li>
        </ul>
    </aside>

    <main class="main-content">
        
        <header class="top-header">
            <div class="search-bar" style="color: var(--text-muted);"><i class="fas fa-calendar" style="margin-right: 10px;"></i> Viewing Data: Last 30 Days</div>
            <div class="org-profile">
                <div class="org-info" style="text-align: right;">
                    <h4 style="color: #fff;"><?php echo htmlspecialchars($agency_name); ?></h4>
                    <span style="color: <?php echo $ui_color; ?>;"><?php echo htmlspecialchars($service_type); ?></span>
                </div>
                <div class="org-avatar" style="background: <?php echo $ui_color; ?>; text-transform: uppercase;"><?php echo htmlspecialchars($ui_avatar); ?></div>
            </div>
        </header>

        <div class="dashboard-container">
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h2>Performance Analytics</h2>
                    <p>Review response times, preemption efficiency, and system incident logs.</p>
                </div>
                <button class="btn-outline" style="padding: 10px 20px; font-size: 14px; border: 1px solid var(--border-color); color: var(--text-main); background: transparent; cursor: pointer;"><i class="fas fa-download"></i> Export CSV</button>
            </div>

            <div class="content-grid" style="margin-bottom: 24px;">
                <div class="panel">
                    <div class="panel-title" style="color: <?php echo $ui_color; ?>;">Response Time Trends</div>
                    <div style="position: relative; height: 250px; width: 100%;">
                        <canvas id="responseTimeChart"></canvas>
                    </div>
                </div>
                <div class="panel">
                    <div class="panel-title">Intersection Hotspots</div>
                    <div style="position: relative; height: 250px; width: 100%;">
                        <canvas id="hotspotChart"></canvas>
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
                                <td style="color: var(--text-muted);">2026-03-31 22:05:12</td>
                                <td><span class="badge badge-active" style="background: rgba(14, 165, 233, 0.15); color: var(--neon-blue);">Preemption Request</span></td>
                                <td>NODE-IN-402</td>
                                <td>EVOM-883B successfully overrode local traffic logic.</td>
                            </tr>
                            <tr>
                                <td style="color: var(--text-muted);">2026-03-31 21:42:01</td>
                                <td><span class="badge badge-standby">Personnel Auth</span></td>
                                <td>RFID-8472-A</td>
                                <td>Marcus Johnson logged into NODE-04.</td>
                            </tr>
                            <tr>
                                <td style="color: var(--text-muted);">2026-03-31 20:15:44</td>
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

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        // Global Chart Defaults for Dark Theme
        Chart.defaults.color = '#94a3b8'; 
        Chart.defaults.font.family = "'Poppins', sans-serif";
        const gridColor = 'rgba(255, 255, 255, 0.05)';

        // Grab the dynamic UI hex color passed from PHP
        const primaryColor = '<?php echo $ui_hex; ?>';

        // 1. LINE CHART: Response Time Trends
        const ctxLine = document.getElementById('responseTimeChart').getContext('2d');
        const responseTimeChart = new Chart(ctxLine, {
            type: 'line',
            data: {
                labels: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                datasets: [
                    {
                        label: 'With AETMS Active (mins)',
                        data: [4.2, 3.8, 4.5, 3.9, 4.1, 3.5, 3.2],
                        borderColor: primaryColor,
                        backgroundColor: primaryColor,
                        borderWidth: 3,
                        tension: 0.4, 
                        pointBackgroundColor: '#0b1320',
                        pointBorderColor: primaryColor,
                        pointBorderWidth: 2,
                        pointRadius: 4
                    },
                    {
                        label: 'Standard Traffic (mins)',
                        data: [7.5, 8.2, 7.8, 8.5, 9.1, 6.8, 6.5],
                        borderColor: '#475569', 
                        borderWidth: 2,
                        borderDash: [5, 5], 
                        tension: 0.4,
                        pointRadius: 0
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top', labels: { boxWidth: 12, usePointStyle: true } },
                    tooltip: { backgroundColor: 'rgba(15, 23, 42, 0.9)', titleColor: '#fff', bodyColor: '#cbd5e1', borderColor: 'rgba(255,255,255,0.1)', borderWidth: 1 }
                },
                scales: {
                    y: { grid: { color: gridColor }, min: 0, title: { display: true, text: 'Minutes' } },
                    x: { grid: { color: gridColor } }
                }
            }
        });

        // 2. DOUGHNUT CHART: Intersection Hotspots
        const ctxDoughnut = document.getElementById('hotspotChart').getContext('2d');
        const hotspotChart = new Chart(ctxDoughnut, {
            type: 'doughnut',
            data: {
                labels: ['5th Ave & Main', 'Elm St. Crossing', 'Highway 61 Offramp', 'Downtown Sector'],
                datasets: [{
                    data: [45, 25, 20, 10],
                    backgroundColor: [
                        primaryColor,       // Agency's main color
                        '#0ea5e9',          // Blue
                        '#f59e0b',          // Yellow
                        '#334155'           // Slate
                    ],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%', 
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 10, padding: 20, font: { size: 12 } } },
                    tooltip: {
                        backgroundColor: 'rgba(15, 23, 42, 0.9)',
                        callbacks: { label: function(context) { return ' ' + context.label + ': ' + context.raw + '% of calls'; } }
                    }
                }
            }
        });
    </script>
</body>
</html>