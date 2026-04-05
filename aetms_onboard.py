import sys
import json
import math
import requests
from PyQt5.QtWidgets import QApplication, QMainWindow, QVBoxLayout, QWidget, QPushButton, QLabel, QHBoxLayout
from PyQt5.QtWebEngineWidgets import QWebEngineView
from PyQt5.QtCore import QTimer

# --- CONFIGURATION ---
API_URL = "http://localhost/aetms/api_telemetry.php"
UNIT_CALLSIGN = "UNIT-04" # Change this to test different vehicles

# Updated Starting Location: JIS College of Engineering, Kalyani
HQ_COORDS = [22.9552, 88.4411] 

# Hardcoded Traffic Lights (In production, fetch from DB)
TRAFFIC_LIGHTS = [
    {"id": "TL-KLY-01", "name": "ITI More Junction", "lat": 22.9750, "lng": 88.4325, "preempted": False},
    {"id": "TL-KLY-02", "name": "Central Park", "lat": 22.9780, "lng": 88.4325, "preempted": False}
]

class MDTApp(QMainWindow):
    def __init__(self):
        super().__init__()
        self.setWindowTitle(f"AETMS Tactical Terminal - {UNIT_CALLSIGN}")
        self.setGeometry(100, 100, 1200, 800)
        self.setStyleSheet("background-color: #020617; color: #f8fafc; font-family: 'Segoe UI';")

        # --- STATE VARIABLES ---
        self.current_pos = HQ_COORDS.copy()
        self.target_pos = None
        self.route_coords = []
        self.route_index = 0
        self.system_state = "STANDBY" # STANDBY, DISPATCHED, EN_ROUTE, ON_SCENE

        self.init_ui()
        self.generate_standby_map()

        # Polling Timer (Checks for HQ Dispatches every 3 seconds)
        self.poll_timer = QTimer()
        self.poll_timer.timeout.connect(self.check_hq_dispatch)
        self.poll_timer.start(3000)

        # GPS Movement Timer
        self.gps_timer = QTimer()
        self.gps_timer.timeout.connect(self.gps_loop)

    def init_ui(self):
        central_widget = QWidget()
        self.setCentralWidget(central_widget)
        layout = QVBoxLayout(central_widget)
        layout.setContentsMargins(20, 20, 20, 20)

        # Top HUD
        hud_layout = QHBoxLayout()
        
        self.lbl_unit = QLabel(f"UNIT: {UNIT_CALLSIGN}")
        self.lbl_unit.setStyleSheet("font-size: 24px; font-weight: 900; color: #0ea5e9;")
        
        self.lbl_status = QLabel("STATUS: POLLING HQ...")
        self.lbl_status.setStyleSheet("font-size: 20px; font-weight: bold; color: #94a3b8;")
        
        self.lbl_target = QLabel("DESTINATION: N/A")
        self.lbl_target.setStyleSheet("font-size: 16px; color: #cbd5e1;")

        hud_layout.addWidget(self.lbl_unit)
        hud_layout.addWidget(self.lbl_status)
        hud_layout.addWidget(self.lbl_target)
        layout.addLayout(hud_layout)

        # Map View
        self.browser = QWebEngineView()
        self.browser.setStyleSheet("border-radius: 12px; border: 2px solid #1e293b;")
        layout.addWidget(self.browser)

        # Controls
        control_layout = QHBoxLayout()
        
        self.lbl_telemetry = QLabel("SPEED: 0 km/h | SIGNAL: CLEAR")
        self.lbl_telemetry.setStyleSheet("font-size: 18px; font-weight: bold; color: #10b981;")
        
        self.btn_start = QPushButton("ACTIVATE SIRENS & RESPOND")
        self.btn_start.setStyleSheet("background-color: #334155; color: #94a3b8; padding: 20px; font-size: 18px; font-weight: bold; border-radius: 8px;")
        self.btn_start.setEnabled(False)
        self.btn_start.clicked.connect(self.start_response)
        
        control_layout.addWidget(self.lbl_telemetry)
        control_layout.addStretch()
        control_layout.addWidget(self.btn_start)
        layout.addLayout(control_layout)

    def check_hq_dispatch(self):
        """Polls the PHP API to see if HQ assigned an incident to this unit."""
        if self.system_state != "STANDBY": 
            return # Don't poll if already handling an incident

        try:
            res = requests.get(f"{API_URL}?action=get_dispatch&callsign={UNIT_CALLSIGN}", timeout=2).json()
            if res['status'] == 'success':
                data = res['data']
                print(f"🚨 DISPATCH RECEIVED: {data['incident_type']} at {data['location_desc']}")
                
                # Update State
                self.system_state = "DISPATCHED"
                self.target_pos = [float(data['lat']), float(data['lng'])]
                
                # Update UI
                self.lbl_status.setText(f"STATUS: DISPATCHED ({data['severity']})")
                self.lbl_status.setStyleSheet("font-size: 20px; font-weight: bold; color: #ff3b3b;")
                self.lbl_target.setText(f"DEST: {data['location_desc']}")
                
                self.btn_start.setEnabled(True)
                self.btn_start.setStyleSheet("background-color: #ff3b3b; color: white; padding: 20px; font-size: 18px; font-weight: bold; border-radius: 8px;")
                
                # Calculate Route
                self.get_route_from_osrm()
        except Exception as e:
            pass # Fails silently if no connection

    def get_route_from_osrm(self):
        """Fetches real road routes to the exact DB coordinates"""
        url = f"http://router.project-osrm.org/route/v1/driving/{self.current_pos[1]},{self.current_pos[0]};{self.target_pos[1]},{self.target_pos[0]}?geometries=geojson"
        try:
            response = requests.get(url).json()
            if 'routes' in response:
                coords = response['routes'][0]['geometry']['coordinates']
                self.route_coords = [[c[1], c[0]] for c in coords]
                self.generate_active_map()
        except Exception as e:
            print("Routing Error:", e)

    def generate_standby_map(self):
        """Generates a blank map centered on JIS College"""
        html = f"""
        <!DOCTYPE html>
        <html><head>
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
            <style>body, html, #map {{ margin: 0; padding: 0; height: 100%; background: #020617; }}</style>
        </head><body>
            <div id="map"></div>
            <script>
                var map = L.map('map', {{ zoomControl: false }}).setView({self.current_pos}, 15);
                L.tileLayer('https://{{s}}.basemaps.cartocdn.com/dark_all/{{z}}/{{x}}/{{y}}{{r}}.png').addTo(map);
                
                var hqIcon = L.divIcon({{className: '', html: '<div style="color:#94a3b8; font-size:24px;"><i class="fas fa-building"></i></div>', iconSize: [24,24]}});
                L.marker({self.current_pos}, {{icon: hqIcon}}).addTo(map).bindPopup('JIS College of Engineering (Base)');

                var unitIcon = L.divIcon({{className: '', html: '<div style="background:#0ea5e9; width:16px; height:16px; border-radius:50%; border:2px solid #fff; box-shadow: 0 0 15px #0ea5e9;"></div>', iconSize: [16,16]}});
                L.marker({self.current_pos}, {{icon: unitIcon}}).addTo(map);
            </script>
        </body></html>
        """
        self.browser.setHtml(html)

    def generate_active_map(self):
        """Generates the map with the routing line to the target"""
        route_json = json.dumps(self.route_coords)
        html = f"""
        <!DOCTYPE html>
        <html><head>
            <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
            <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
            <style>body, html, #map {{ margin: 0; padding: 0; height: 100%; background: #020617; }}</style>
        </head><body>
            <div id="map"></div>
            <script>
                var map = L.map('map', {{ zoomControl: false }}).setView({self.current_pos}, 15);
                L.tileLayer('https://{{s}}.basemaps.cartocdn.com/dark_all/{{z}}/{{x}}/{{y}}{{r}}.png').addTo(map);
                
                var hqIcon = L.divIcon({{className: '', html: '<div style="color:#94a3b8; font-size:24px;"><i class="fas fa-building"></i></div>', iconSize: [24,24]}});
                L.marker({self.current_pos}, {{icon: hqIcon}}).addTo(map);

                // Draw Route
                var route = {route_json};
                var polyline = L.polyline(route, {{color: '#ff3b3b', weight: 5, opacity: 0.7}}).addTo(map);
                map.fitBounds(polyline.getBounds(), {{padding: [50, 50]}});
                
                // Target Marker
                var targetIcon = L.divIcon({{className: '', html: '<div style="color:#ff3b3b; font-size:30px; text-shadow: 0 0 10px red;"><i class="fas fa-map-marker-alt"></i></div>', iconSize: [30,30]}});
                L.marker({self.target_pos}, {{icon: targetIcon}}).addTo(map);

                // Vehicle Marker
                var unitIcon = L.divIcon({{className: '', html: '<div style="background:#0ea5e9; width:20px; height:20px; border-radius:50%; border:3px solid #fff; box-shadow: 0 0 20px #0ea5e9;"></div>', iconSize: [20,20]}});
                var marker = L.marker({self.current_pos}, {{icon: unitIcon}}).addTo(map);

                function updateMarker(lat, lng) {{
                    marker.setLatLng([lat, lng]);
                    map.panTo([lat, lng]);
                }}
            </script>
        </body></html>
        """
        self.browser.setHtml(html)

    def start_response(self):
        if not self.route_coords: return
        self.system_state = "EN_ROUTE"
        self.lbl_status.setText("STATUS: EN ROUTE (CODE 3)")
        self.lbl_status.setStyleSheet("font-size: 20px; font-weight: bold; color: #f59e0b;")
        
        self.btn_start.setText("RESPONDING...")
        self.btn_start.setStyleSheet("background-color: #f59e0b; color: black; padding: 20px; font-size: 18px; font-weight: bold; border-radius: 8px;")
        self.btn_start.setEnabled(False)
        
        self.gps_timer.start(1000) # Move vehicle every 1 second

    def gps_loop(self):
        """Simulates driving along the route"""
        if self.route_index < len(self.route_coords) - 1:
            self.route_index += 1
            self.current_pos = self.route_coords[self.route_index]
            speed_kmh = 65 

            # Update UI Map
            self.lbl_telemetry.setText(f"SPEED: {speed_kmh} km/h | SIGNAL: CLEAR")
            self.browser.page().runJavaScript(f"updateMarker({self.current_pos[0]}, {self.current_pos[1]});")

            # 1. Sync with HQ Dashboard Database
            self.sync_telemetry(speed_kmh)

            # 2. Check Traffic Light Preemption
            self.check_preemption()
        else:
            self.gps_timer.stop()
            self.system_state = "ON_SCENE"
            self.lbl_status.setText("STATUS: ARRIVED ON SCENE")
            self.lbl_status.setStyleSheet("font-size: 20px; font-weight: bold; color: #10b981;")
            self.lbl_telemetry.setText(f"SPEED: 0 km/h | SIGNAL: SECURE")
            self.btn_start.setText("AWAITING HQ CLEARANCE...")
            self.sync_telemetry(0) # Final sync at 0 speed

    def sync_telemetry(self, speed):
        """Sends Live GPS to PHP Dashboard"""
        payload = {
            "action": "update_telemetry",
            "callsign": UNIT_CALLSIGN,
            "lat": self.current_pos[0],
            "lng": self.current_pos[1],
            "speed": speed
        }
        try:
            requests.post(API_URL, json=payload, timeout=2)
        except:
            pass 

    def check_preemption(self):
        """Calculates distance to traffic lights"""
        for light in TRAFFIC_LIGHTS:
            if not light['preempted']:
                dist = self.haversine(self.current_pos[0], self.current_pos[1], light['lat'], light['lng'])
                if dist < 400: # Within 400m
                    self.trigger_traffic_light(light)

    def trigger_traffic_light(self, light):
        light['preempted'] = True
        self.lbl_telemetry.setText(f"SPEED: 65 km/h | PREEMPTION: {light['name']} (GREEN)")
        self.lbl_telemetry.setStyleSheet("font-size: 18px; font-weight: bold; color: #ef4444;")
        
        payload = {"action": "preempt_light", "light_id": light['id'], "callsign": UNIT_CALLSIGN}
        try:
            requests.post(API_URL, json=payload, timeout=2)
        except:
            pass

    def haversine(self, lat1, lon1, lat2, lon2):
        R = 6371000
        phi1, phi2 = math.radians(lat1), math.radians(lat2)
        dphi = math.radians(lat2 - lat1)
        dlambda = math.radians(lon2 - lon1)
        a = math.sin(dphi/2)**2 + math.cos(phi1) * math.cos(phi2) * math.sin(dlambda/2)**2
        return 2 * R * math.atan2(math.sqrt(a), math.sqrt(1 - a))

if __name__ == "__main__":
    app = QApplication(sys.argv)
    window = MDTApp()
    window.show()
    sys.exit(app.exec_())