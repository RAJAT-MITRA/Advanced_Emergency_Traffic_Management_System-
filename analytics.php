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

// MOCK LOG DATA
$driver_logs = [
    ['time' => '14:32:10', 'driver' => 'Arindam Ghosh', 'unit' => 'UNIT-04', 'event' => 'Code 3 Dispatch', 'location' => 'ITI More', 'status' => 'En Route'],
    ['time' => '14:15:22', 'driver' => 'Sneha Das', 'unit' => 'UNIT-09', 'event' => 'Preemption Triggered', 'location' => 'Central Park Junction', 'status' => 'Active'],
    ['time' => '13:45:05', 'driver' => 'Marcus Johnson', 'unit' => 'UNIT-02', 'event' => 'Patient Handover', 'location' => 'AIIMS Kalyani', 'status' => 'Resolved'],
    ['time' => '13:10:44', 'driver' => 'Priya Banerjee', 'unit' => 'UNIT-14', 'event' => 'Traffic Delay Alert', 'location' => 'Kalyani Expressway', 'status' => 'Rerouting'],
    ['time' => '12:30:00', 'driver' => 'Rohan Chatterjee', 'unit' => 'HQ Pool', 'event' => 'Vehicle Maintenance', 'location' => 'Base Station', 'status' => 'Standby']
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | Analytics & Logs</title>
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
            --neon-purple: #8b5cf6;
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
        .main-content { flex: 1; display: flex; flex-direction: column; overflow-y: auto; }
        .top-header { height: 80px; padding: 0 40px; display: flex; justify-content: space-between; align-items: center; background: rgba(11, 19, 32, 0.8); backdrop-filter: blur(12px); border-bottom: 1px solid rgba(255,255,255,0.05); position: sticky; top: 0; z-index: 50; }
        .org-profile { display: flex; align-items: center; gap: 15px; }
        .org-avatar { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 16px; color: #fff; background: var(--agency-color); }

        /* LAYOUT */
        .dashboard-container { padding: 40px; display: flex; flex-direction: column; gap: 24px; }
        .section-header h2 { font-size: 28px; font-weight: 600; margin-bottom: 5px; }
        .section-header p { color: var(--text-muted); font-size: 14px; }

        /* METRICS GRID */
        .metrics-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 24px; }
        .metric-card { background: var(--bg-panel); border: 1px solid var(--border-color); border-radius: 16px; padding: 24px; display: flex; align-items: center; justify-content: space-between; transition: 0.3s; backdrop-filter: blur(10px); }
        .metric-card:hover { transform: translateY(-5px); border-color: var(--agency-color); box-shadow: 0 5px 20px rgba(<?php echo hexdec(substr($ui_hex, 1, 2)); ?>, <?php echo hexdec(substr($ui_hex, 3, 2)); ?>, <?php echo hexdec(substr($ui_hex, 5, 2)); ?>, 0.15); }
        .metric-info h3 { color: var(--text-muted); font-size: 12px; font-weight: 600; margin-bottom: 5px; text-transform: uppercase; letter-spacing: 0.5px; }
        .metric-info .value { font-size: 28px; font-weight: 700; color: #fff; line-height: 1; margin-bottom: 5px; }
        .metric-info .sub { font-size: 12px; font-weight: 500; }
        .metric-icon { width: 48px; height: 48px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 20px; }

        /* CHARTS GRID */
        .charts-grid { display: grid; grid-template-columns: 1.5fr 1fr; gap: 24px; }
        .panel { background: var(--bg-panel); border: 1px solid var(--border-color); border-radius: 16px; padding: 24px; backdrop-filter: blur(10px); display: flex; flex-direction: column; }
        .panel-title { font-size: 15px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: #fff; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;}
        .chart-container { position: relative; height: 280px; width: 100%; }

        /* TABLES */
        .data-table { width: 100%; border-collapse: collapse; }
        .data-table th { text-align: left; padding: 15px; color: var(--text-muted); font-size: 12px; border-bottom: 1px solid var(--border-color); text-transform: uppercase; letter-spacing: 0.5px;}
        .data-table td { padding: 15px; font-size: 13px; border-bottom: 1px solid rgba(255,255,255,0.03); }
        .data-table tr:hover td { background: rgba(255,255,255,0.02); }
        
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
        .badge-green { background: rgba(16, 185, 129, 0.15); color: var(--success-green); }
        .badge-red { background: rgba(239, 68, 68, 0.15); color: var(--neon-red); }
        .badge-yellow { background: rgba(245, 158, 11, 0.15); color: var(--warning-yellow); }
        .badge-blue { background: rgba(14, 165, 233, 0.15); color: var(--neon-blue); }
        .badge-gray { background: rgba(255, 255, 255, 0.1); color: var(--text-muted); }

    </style>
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
            <div style="color: var(--text-muted); font-size: 14px;">
                <i class="fas fa-calendar-alt" style="margin-right: 8px;"></i> Data Range: <strong>Last 30 Days</strong>
            </div>
            <div class="org-profile">
                <div class="org-info" style="text-align: right;"><h4 style="color: #fff;"><?php echo htmlspecialchars($agency_name); ?></h4><span style="color: <?php echo $ui_color; ?>;"><?php echo htmlspecialchars($service_type); ?></span></div>
                <div class="org-avatar"><?php echo htmlspecialchars($ui_avatar); ?></div>
            </div>
        </header>

        <div class="dashboard-container">
            <div class="section-header" style="display: flex; justify-content: space-between; align-items: flex-end;">
                <div>
                    <h2>Performance Analytics & Logs</h2>
                    <p>Comprehensive breakdown of incidents, fleet efficiency, and grid delays.</p>
                </div>
                <button style="background: transparent; border: 1px solid var(--agency-color); color: var(--agency-color); padding: 8px 16px; border-radius: 6px; cursor: pointer; transition: 0.3s; font-weight: 600;" onmouseover="this.style.background='var(--agency-color)'; this.style.color='#fff';" onmouseout="this.style.background='transparent'; this.style.color='var(--agency-color)';">
                    <i class="fas fa-download" style="margin-right: 5px;"></i> Export Report
                </button>
            </div>

            <div class="metrics-grid">
                <div class="metric-card">
                    <div>
                        <div class="metric-info"><h3>Total Cases Handled</h3><div class="value">1,428</div></div>
                        <span class="sub" style="color: var(--success-green);"><i class="fas fa-arrow-trend-up"></i> +12% this month</span>
                    </div>
                    <div class="metric-icon" style="background: rgba(14, 165, 233, 0.15); color: var(--neon-blue);"><i class="fas fa-file-waveform"></i></div>
                </div>
                <div class="metric-card">
                    <div>
                        <div class="metric-info"><h3>Average Response Time</h3><div class="value">4.2 min</div></div>
                        <span class="sub" style="color: var(--success-green);"><i class="fas fa-arrow-trend-down"></i> -1.5m via AETMS</span>
                    </div>
                    <div class="metric-icon" style="background: rgba(16, 185, 129, 0.15); color: var(--success-green);"><i class="fas fa-stopwatch"></i></div>
                </div>
                <div class="metric-card">
                    <div>
                        <div class="metric-info"><h3>Preemption Efficiency</h3><div class="value">94.5%</div></div>
                        <span class="sub" style="color: var(--text-muted);">Signals successfully cleared</span>
                    </div>
                    <div class="metric-icon" style="background: rgba(139, 92, 246, 0.15); color: var(--neon-purple);"><i class="fas fa-traffic-light"></i></div>
                </div>
                <div class="metric-card">
                    <div>
                        <div class="metric-info"><h3>Traffic Grid Delays</h3><div class="value">112</div></div>
                        <span class="sub" style="color: var(--neon-red);"><i class="fas fa-exclamation-triangle"></i> Severe bottlenecks</span>
                    </div>
                    <div class="metric-icon" style="background: rgba(239, 68, 68, 0.15); color: var(--neon-red);"><i class="fas fa-route"></i></div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="panel">
                    <div class="panel-title">Dispatch Volume By Time (Peak Hours) <i class="fas fa-clock" style="color: var(--text-muted);"></i></div>
                    <div class="chart-container"><canvas id="timeVolumeChart"></canvas></div>
                </div>
                <div class="panel">
                    <div class="panel-title">Most Common Cases <i class="fas fa-list" style="color: var(--text-muted);"></i></div>
                    <div class="chart-container"><canvas id="caseTypeChart"></canvas></div>
                </div>
            </div>

            <div class="charts-grid">
                <div class="panel">
                    <div class="panel-title">High-Risk Sectors (Most Dangerous Locations) <i class="fas fa-map-marker-alt" style="color: var(--text-muted);"></i></div>
                    <div class="chart-container"><canvas id="hotspotChart"></canvas></div>
                </div>
                <div class="panel">
                    <div class="panel-title">Most Used Vehicles (Utilization) <i class="fas <?php echo $ui_icon_fleet; ?>" style="color: var(--text-muted);"></i></div>
                    <div class="chart-container"><canvas id="vehicleUtilChart"></canvas></div>
                </div>
            </div>

            <div class="panel" style="margin-top: 10px;">
                <div class="panel-title">Live Driver & System Logs 
                    <span style="font-size: 12px; color: var(--agency-color); text-transform: none; cursor: pointer; font-weight: 500;">View All Activity &rarr;</span>
                </div>
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Timestamp</th>
                                <th>Assigned Driver</th>
                                <th>Fleet Unit</th>
                                <th>Event / Incident</th>
                                <th>Location Context</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($driver_logs as $log): ?>
                            <tr>
                                <td style="font-family: monospace; color: var(--text-muted);"><i class="far fa-clock" style="margin-right: 5px;"></i> <?php echo $log['time']; ?></td>
                                <td style="font-weight: 500; color: #fff;"><?php echo $log['driver']; ?></td>
                                <td><i class="fas <?php echo $ui_icon_fleet; ?>" style="color: <?php echo ($log['unit'] == 'HQ Pool') ? 'var(--text-muted)' : $ui_color; ?>; margin-right: 5px;"></i> <?php echo $log['unit']; ?></td>
                                <td><?php echo $log['event']; ?></td>
                                <td style="color: var(--text-muted);"><?php echo $log['location']; ?></td>
                                <td>
                                    <?php 
                                        if($log['status'] == 'Resolved') echo '<span class="badge badge-green">Resolved</span>';
                                        elseif($log['status'] == 'En Route' || $log['status'] == 'Active') echo '<span class="badge badge-blue">'.$log['status'].'</span>';
                                        elseif($log['status'] == 'Rerouting') echo '<span class="badge badge-red">Rerouting</span>';
                                        else echo '<span class="badge badge-gray">'.$log['status'].'</span>';
                                    ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <script>
        // Global Chart Defaults
        Chart.defaults.color = '#94a3b8'; 
        Chart.defaults.font.family = "'Poppins', sans-serif";
        const gridColor = 'rgba(255, 255, 255, 0.05)';
        const primaryColor = '<?php echo $ui_hex; ?>';

        // -------------------------------------------------------------
        // 1. LINE CHART: Most Asked Time (Volume by Hour)
        // -------------------------------------------------------------
        const ctxTime = document.getElementById('timeVolumeChart').getContext('2d');
        new Chart(ctxTime, {
            type: 'line',
            data: {
                labels: ['00:00', '04:00', '08:00', '12:00', '16:00', '20:00', '24:00'],
                datasets: [{
                    label: 'Call Volume',
                    data: [15, 8, 45, 60, 85, 110, 35],
                    borderColor: primaryColor,
                    backgroundColor: 'rgba(<?php echo hexdec(substr($ui_hex, 1, 2)); ?>, <?php echo hexdec(substr($ui_hex, 3, 2)); ?>, <?php echo hexdec(substr($ui_hex, 5, 2)); ?>, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true,
                    pointBackgroundColor: '#0b1320',
                    pointBorderColor: primaryColor,
                    pointBorderWidth: 2,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { grid: { color: gridColor }, beginAtZero: true },
                    x: { grid: { display: false } }
                }
            }
        });

        // -------------------------------------------------------------
        // 2. BAR CHART: Most Common Cases
        // -------------------------------------------------------------
        const ctxCase = document.getElementById('caseTypeChart').getContext('2d');
        new Chart(ctxCase, {
            type: 'bar',
            data: {
                labels: ['Collisions', 'Medical', 'Fire', 'Assault', 'Hazmat'],
                datasets: [{
                    label: 'Incidents',
                    data: [320, 450, 150, 90, 30],
                    backgroundColor: [primaryColor, '#10b981', '#ef4444', '#f59e0b', '#8b5cf6'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { grid: { color: gridColor }, beginAtZero: true },
                    x: { grid: { display: false }, ticks: { font: { size: 11 } } }
                }
            }
        });

        // -------------------------------------------------------------
        // 3. DOUGHNUT CHART: Most Dangerous Locations (Kalyani Hotspots)
        // -------------------------------------------------------------
        const ctxHotspot = document.getElementById('hotspotChart').getContext('2d');
        new Chart(ctxHotspot, {
            type: 'doughnut',
            data: {
                labels: ['ITI More', 'Buddha Park', 'Kalyani Expy', 'A-Block Route', 'Central Park'],
                datasets: [{
                    data: [35, 20, 25, 10, 10],
                    backgroundColor: ['#ef4444', '#f59e0b', primaryColor, '#10b981', '#8b5cf6'],
                    borderWidth: 0,
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false, cutout: '70%',
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 10, padding: 15, font: { size: 11 } } }
                }
            }
        });

        // -------------------------------------------------------------
        // 4. POLAR AREA CHART: Most Used Vehicles (Utilization)
        // -------------------------------------------------------------
        const ctxVehicle = document.getElementById('vehicleUtilChart').getContext('2d');
        new Chart(ctxVehicle, {
            type: 'polarArea',
            data: {
                labels: ['UNIT-04 (Interceptor)', 'UNIT-09 (Sedan)', 'UNIT-12 (Rescue)', 'UNIT-01 (Command)'],
                datasets: [{
                    data: [85, 65, 40, 25],
                    backgroundColor: [
                        'rgba(239, 68, 68, 0.6)', 
                        'rgba(14, 165, 233, 0.6)', 
                        'rgba(245, 158, 11, 0.6)', 
                        'rgba(16, 185, 129, 0.6)'
                    ],
                    borderColor: '#0b1320',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                scales: { r: { grid: { color: 'rgba(255,255,255,0.05)' }, ticks: { display: false } } },
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 10, padding: 15, font: { size: 11 } } }
                }
            }
        });
    </script>
</body>
</html>
<?php ob_end_flush(); ?>