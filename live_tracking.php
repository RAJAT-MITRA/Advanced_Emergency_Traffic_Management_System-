<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | Live Tracking</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>
    <aside class="sidebar">
        <a href="dashboard.php" class="brand"><i class="fas fa-truck-medical"></i> AETMS</a>
        <ul class="nav-menu">
            <li class="nav-item"><a href="dashboard.php" class="nav-link"><i class="fas fa-border-all"></i> Command Center</a></li>
            <li class="nav-item"><a href="fleet_management.php" class="nav-link"><i class="fas fa-ambulance"></i> Fleet Management</a></li>
            <li class="nav-item"><a href="live_tracking.php" class="nav-link active"><i class="fas fa-map-location-dot"></i> Live Tracking</a></li>
            <li class="nav-item"><a href="analytics.php" class="nav-link"><i class="fas fa-chart-line"></i> Analytics & Logs</a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> System Settings</a></li>
            <li class="nav-item" style="margin-top: 40px;"><a href="gateway.php" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Terminate Session</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div class="search-bar" style="color: var(--text-muted);"><i class="fas fa-satellite" style="margin-right: 10px;"></i> Telemetry Active</div>
            <div class="org-profile">
                <div class="org-info" style="text-align: right;"><h4>Metro General Hospital</h4><span>EMS Division</span></div>
                <div class="org-avatar">MH</div>
            </div>
        </header>

        <div class="dashboard-container">
            <div class="content-grid" style="grid-template-columns: 3fr 1fr;">
                <div class="panel" style="padding: 0; overflow: hidden; display: flex; flex-direction: column;">
                    <div class="panel-title" style="padding: 24px 24px 0 24px;">Global Intersection Grid</div>
                    <div class="map-placeholder" style="flex: 1; border: none; background: url('https://images.unsplash.com/photo-1524661135-423995f22d0b?auto=format&fit=crop&w=1200&q=80') center/cover; position: relative;">
                        <div style="position: absolute; top:0; left:0; width:100%; height:100%; background: rgba(3, 6, 10, 0.85);"></div>
                        
                        <div style="z-index: 1; text-align: center;">
                            <i class="fas fa-map-marked-alt" style="font-size: 50px; color: var(--neon-blue); margin-bottom: 15px;"></i>
                            <h3 style="color: white;">Map Interface Standby</h3>
                            <p style="color: var(--text-muted); font-size: 14px;">Insert Google Maps JS API snippet here.</p>
                        </div>
                    </div>
                </div>

                <div class="panel" style="max-height: calc(100vh - 160px); overflow-y: auto;">
                    <div class="panel-title">Live Node Pings</div>
                    
                    <div style="border-left: 2px solid rgba(14, 165, 233, 0.2); padding-left: 15px; margin-top: 20px;">
                        <div style="margin-bottom: 20px;">
                            <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">Just Now</div>
                            <div style="color: var(--neon-red); font-weight: 500;"><i class="fas fa-broadcast-tower"></i> Preemption Triggered</div>
                            <div style="font-size: 13px; color: #fff;">Intersection #402 (Main & 5th)</div>
                            <div style="font-size: 12px; color: var(--text-muted);">Source: MED-04</div>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">2 min ago</div>
                            <div style="color: var(--success-green); font-weight: 500;"><i class="fas fa-check-circle"></i> Intersection Cleared</div>
                            <div style="font-size: 13px; color: #fff;">Intersection #399 (Elm St)</div>
                            <div style="font-size: 12px; color: var(--text-muted);">Restored to normal traffic logic.</div>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <div style="font-size: 12px; color: var(--text-muted); margin-bottom: 4px;">5 min ago</div>
                            <div style="color: var(--neon-blue); font-weight: 500;"><i class="fas fa-truck-medical"></i> Dispatch Authorized</div>
                            <div style="font-size: 13px; color: #fff;">Code 3 Response initiated.</div>
                            <div style="font-size: 12px; color: var(--text-muted);">Driver ID: #9912-B</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>