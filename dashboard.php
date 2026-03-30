<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AETMS | Command Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="dashboard.css">
</head>
<body>

    <aside class="sidebar">
        <a href="dashboard.php" class="brand">
            <i class="fas fa-truck-medical"></i> AETMS
        </a>
        
        <ul class="nav-menu">
            <li class="nav-item">
                <a href="dashboard.php" class="nav-link active"><i class="fas fa-border-all"></i> Command Center</a>
            </li>
            <li class="nav-item">
                <a href="fleet_management.php" class="nav-link"><i class="fas fa-ambulance"></i> Fleet Management</a>
            </li>
            <li class="nav-item">
                <a href="live_tracking.php" class="nav-link"><i class="fas fa-map-location-dot"></i> Live Tracking</a>
            </li>
            <li class="nav-item">
                <a href="analytics.php" class="nav-link"><i class="fas fa-chart-line"></i> Analytics & Logs</a>
            </li>
            <li class="nav-item">
                <a href="settings.php" class="nav-link"><i class="fas fa-cog"></i> System Settings</a>
            </li>
            
            <li class="nav-item" style="margin-top: auto; padding-top: 40px;">
                <a href="gateway.php" class="nav-link logout-btn"><i class="fas fa-sign-out-alt"></i> Terminate Session</a>
            </li>
        </ul>
    </aside>

    <main class="main-content">
        
        <header class="top-header">
            <div class="search-bar" style="color: var(--text-muted);">
                <i class="fas fa-search" style="margin-right: 10px;"></i> Search node ID or driver...
            </div>
            
            <div class="org-profile">
                <div class="org-info" style="text-align: right;">
                    <h4>Metro General Hospital</h4>
                    <span>Emergency Medical Services (EMS)</span>
                </div>
                <div class="org-avatar">MH</div>
            </div>
        </header>

        <div class="dashboard-container">
            
            <div class="section-header">
                <h2>Active Operations Grid</h2>
                <p>System is online. Traffic preemption nodes are armed and monitoring.</p>
            </div>

            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-info">
                        <h3>Ongoing Dispatches</h3>
                        <div class="value">03</div>
                        <div class="sub-text"><span style="color: var(--neon-red);"><i class="fas fa-arrow-up"></i> Priority 1</span> Active</div>
                    </div>
                    <div class="metric-icon icon-red"><i class="fas fa-siren-on"></i></div>
                </div>

                <div class="metric-card">
                    <div class="metric-info">
                        <h3>Fleet Availability</h3>
                        <div class="value">12 <span style="font-size: 20px; color: var(--text-muted);">/ 15</span></div>
                        <div class="sub-text">Drivers on Standby</div>
                    </div>
                    <div class="metric-icon icon-green"><i class="fas fa-clipboard-check"></i></div>
                </div>

                <div class="metric-card">
                    <div class="metric-info">
                        <h3>Avg. Traffic Delay</h3>
                        <div class="value">+4.2<span style="font-size: 20px; color: var(--text-muted);"> min</span></div>
                        <div class="sub-text">Downtown Sector (Congested)</div>
                    </div>
                    <div class="metric-icon icon-yellow"><i class="fas fa-car-side"></i></div>
                </div>

                <div class="metric-card">
                    <div class="metric-info">
                        <h3>Grid Connectivity</h3>
                        <div class="value">98%</div>
                        <div class="sub-text">2 Intersection Nodes Offline</div>
                    </div>
                    <div class="metric-icon icon-blue"><i class="fas fa-network-wired"></i></div>
                </div>
            </div>

            <div class="content-grid">
                
                <div class="panel">
                    <div class="panel-title">
                        Active Fleet & Driver Status
                        <a href="fleet_management.php" style="font-size: 14px; color: var(--neon-blue); text-decoration: none;">View All</a>
                    </div>
                    
                    <div style="overflow-x: auto;">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Driver Identity</th>
                                    <th>Vehicle ID (EVOM)</th>
                                    <th>Status</th>
                                    <th>Current Location / ETA</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <div class="driver-profile">
                                            <div class="driver-avatar"><i class="fas fa-user"></i></div>
                                            <div>
                                                <div style="font-weight: 500; color: #fff;">Marcus Johnson</div>
                                                <div style="font-size: 12px; color: var(--text-muted);">RFID: #8472-A</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>MED-04</td>
                                    <td><span class="badge badge-active">Dispatched - Code 3</span></td>
                                    <td>Approaching 5th Ave (ETA: 2m)</td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="driver-profile">
                                            <div class="driver-avatar"><i class="fas fa-user"></i></div>
                                            <div>
                                                <div style="font-weight: 500; color: #fff;">Sarah Connor</div>
                                                <div style="font-size: 12px; color: var(--text-muted);">RFID: #9912-B</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>MED-09</td>
                                    <td><span class="badge badge-active">Dispatched - Code 3</span></td>
                                    <td>Crossing Main St. (ETA: 4m)</td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="driver-profile">
                                            <div class="driver-avatar"><i class="fas fa-user"></i></div>
                                            <div>
                                                <div style="font-weight: 500; color: #fff;">David Chen</div>
                                                <div style="font-size: 12px; color: var(--text-muted);">RFID: #3321-C</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>MED-02</td>
                                    <td><span class="badge badge-standby">Standby (Base)</span></td>
                                    <td>HQ - Bay 2</td>
                                </tr>
                                <tr>
                                    <td>
                                        <div class="driver-profile">
                                            <div class="driver-avatar" style="background: rgba(148, 163, 184, 0.2);"><i class="fas fa-user-slash" style="color: var(--text-muted);"></i></div>
                                            <div>
                                                <div style="font-weight: 500; color: #fff;">Unassigned</div>
                                                <div style="font-size: 12px; color: var(--text-muted);">N/A</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>MED-11</td>
                                    <td><span class="badge badge-offline">Maintenance</span></td>
                                    <td>HQ - Garage</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel">
                    <div class="panel-title">Live Grid Telemetry</div>
                    <div class="map-placeholder">
                        <i class="fas fa-satellite-dish" style="font-size: 40px; color: var(--neon-blue); margin-bottom: 15px; opacity: 0.5;"></i>
                        <p style="text-align: center; font-size: 14px;">AETMS Map Interface Offline.<br>Awaiting Google Maps API Key.</p>
                        <a href="settings.php" class="btn btn-outline" style="margin-top: 20px; font-size: 12px; padding: 10px 20px;">Connect Map</a>
                    </div>
                </div>
            </div>

            <div class="panel" style="margin-top: 24px;">
                <div class="panel-title" style="margin-bottom: 5px;">
                    <div>
                        <i class="fas fa-id-card" style="color: var(--neon-blue); margin-right: 10px;"></i>
                        Driver Identity & Credential Management
                    </div>
                </div>
                <p style="color: var(--text-muted); font-size: 14px; margin-bottom: 20px;">Register new personnel, update official credentials, and assign hardware RFID tags to drivers.</p>
                
                <form action="#" method="POST" class="dashboard-form">
                    <div class="form-group">
                        <label class="form-label">Full Legal Name</label>
                        <input type="text" name="driver_name" class="form-input" placeholder="e.g. Marcus Johnson">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Personal Contact No.</label>
                        <input type="tel" name="driver_phone" class="form-input" placeholder="+91 xxxxx xxxxx">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Official Email</label>
                        <input type="email" name="driver_email" class="form-input" placeholder="driver@hospital.org">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Driving License No.</label>
                        <input type="text" name="driver_dl" class="form-input" placeholder="DL-XX-XXXXXXX">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Aadhar Card No.</label>
                        <input type="text" name="driver_aadhar" class="form-input" placeholder="XXXX XXXX XXXX">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Assign Hardware RFID Tag</label>
                        <select name="driver_rfid" class="form-input" style="appearance: none; cursor: pointer; background-color: rgba(0,0,0,0.4);">
                            <option value="" style="color: #94a3b8;">Select available RFID...</option>
                            <option value="8472-A" style="color: black;">#8472-A (Available)</option>
                            <option value="9912-B" style="color: black;">#9912-B (Available)</option>
                        </select>
                    </div>
                    
                    <div class="form-actions">
                        <button type="reset" class="btn btn-outline" style="padding: 12px 24px; font-size: 14px; border: 1px solid var(--border-color); background: transparent; color: var(--text-main);">Clear Fields</button>
                        <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Update Driver Record</button>
                    </div>
                </form>
            </div>

        </div>
    </main>

</body>
</html>