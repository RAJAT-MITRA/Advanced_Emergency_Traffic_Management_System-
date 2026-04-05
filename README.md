# AETMS: Advance Emergency Traffic Management System 🚨

AETMS is a comprehensive, real-time SaaS command center and onboard vehicle system designed to optimize emergency response times. It bridges the gap between HQ Dispatchers and First Responders (Police, Fire, EMS) by providing live telemetry, computer-aided dispatch (CAD), and automated traffic light preemption.

## 🌟 Key Features

* **Global Command Dashboard:** Real-time metrics, analytics (Chart.js), and a live map showing fleet positions and perimeter traffic.
* **CAD Dispatch Console:** * Interactive tactical map with reverse geocoding (OpenStreetMap/Nominatim).
  * Automated fleet and personnel assignment based on availability.
  * Department-specific incident types and virtual backup units (e.g., SWAT, Medevac).
* **Live Fleet Tracking:** Real-time vehicle positions updated seamlessly via REST API.
* **Master Database Management:** Full CRUD operations for managing agencies, vehicles, and personnel records.
* **Onboard Mobile Data Terminal (MDT):** A standalone Python desktop application for vehicles featuring:
  * Live GPS routing (OSRM API) to the target incident.
  * Automated background polling for new dispatches.
  * Proximity-based traffic light preemption (requests green lights automatically when within 400m of an intersection).

## 🛠️ Technology Stack

**Web Application (HQ Command Center):**
* **Backend:** PHP 8+, MySQL
* **Frontend:** HTML5, CSS3, JavaScript
* **Mapping & Visuals:** Leaflet.js, Chart.js, FontAwesome

**Vehicle Terminal (MDT):**
* **Core:** Python 3.10+
* **UI Framework:** PyQt5, PyQtWebEngine
* **APIs:** OSRM (Routing), Requests

## ⚙️ Installation & Setup

### 1. Web Dashboard Setup
1. Clone this repository into your local web server environment (e.g., `E:\Apps\XAAMP\htdocs\aetms`).
2. Start **Apache** and **MySQL** via your XAMPP/WAMP control panel.
3. Open `phpMyAdmin` and create a database named `aenamts`.
4. The PHP scripts are designed to auto-create their required tables (`Incidents`, `Vehicles`, `Personnel`, `Users`) upon first load.
5. Navigate to `http://localhost/aetms/gateway.php` to log in.

### 2. Python MDT Setup
To run the vehicle terminal simulator, you need to set up a Python virtual environment.

Open your terminal in the project root directory and run:

```bash
# Create the virtual environment
python -m venv venv

# Activate the virtual environment
# On Windows:
venv\Scripts\activate
# On Mac/Linux:
source venv/bin/activate

# Install required dependencies
pip install PyQt5 PyQtWebEngine requests folium