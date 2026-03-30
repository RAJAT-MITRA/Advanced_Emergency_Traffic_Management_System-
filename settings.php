<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | System Settings</title>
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
            <li class="nav-item"><a href="analytics.php" class="nav-link"><i class="fas fa-chart-line"></i> Analytics & Logs</a></li>
            <li class="nav-item"><a href="settings.php" class="nav-link active"><i class="fas fa-cog"></i> System Settings</a></li>
            <li class="nav-item" style="margin-top: 40px;"><a href="gateway.php" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Terminate Session</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <header class="top-header">
            <div class="search-bar" style="color: var(--text-muted);"><i class="fas fa-cog" style="margin-right: 10px;"></i> Configuration Menu</div>
            <div class="org-profile">
                <div class="org-info" style="text-align: right;"><h4>Metro General Hospital</h4><span>EMS Division</span></div>
                <div class="org-avatar">MH</div>
            </div>
        </header>

        <div class="dashboard-container">
            <div class="section-header">
                <h2>System Preferences</h2>
                <p>Configure API keys, notification rules, and organizational details.</p>
            </div>

            <div class="content-grid" style="grid-template-columns: 1fr;">
                
                <div class="panel">
                    <div class="panel-title">Organization Profile</div>
                    <form action="#" method="POST" class="dashboard-form">
                        <div class="form-group">
                            <label class="form-label">Agency / Hospital Name</label>
                            <input type="text" class="form-input" value="Metro General Hospital">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Division / Sector</label>
                            <input type="text" class="form-input" value="Emergency Medical Services (EMS)">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Primary Admin Email</label>
                            <input type="email" class="form-input" value="admin@metrohospital.org">
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn-submit">Save Profile Changes</button>
                        </div>
                    </form>
                </div>

                <div class="panel">
                    <div class="panel-title">API & Grid Integrations</div>
                    <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">Connect external services to the AETMS Command portal.</p>
                    
                    <form action="#" method="POST" class="dashboard-form">
                        <div class="form-group" style="grid-column: 1 / -1;">
                            <label class="form-label">Google Maps JavaScript API Key</label>
                            <input type="password" class="form-input" placeholder="AIzaSyBxxxxxxxxxxxxxxxxxxxxxxxxx" value="hidden_key_data">
                        </div>
                        <div class="form-group" style="grid-column: 1 / -1;">
                            <label class="form-label">City Traffic Grid Endpoint URL</label>
                            <input type="url" class="form-input" placeholder="https://api.citygrid.gov/v1/intersections" value="https://api.citygrid.gov/v1/intersections">
                        </div>
                        <div class="form-actions">
                            <button type="submit" class="btn-submit" style="background: var(--warning-yellow); color: #000;"><i class="fas fa-link"></i> Update Integrations</button>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </main>
</body>
</html>