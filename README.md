
# 🚑 Advance Emergency Traffic Management System (AETMS) 🚦
*Securing the Right of Way. Saving Critical Seconds.*

## 📌 Overview
The **Advance Emergency Traffic Management System (AETMS)** is an integrated smart-city IoT and web solution designed to eliminate emergency response delays caused by urban traffic congestion. By utilizing long-range LoRa networks and real-time telemetry, AETMS dynamically preempts traffic signals—safely flushing cross-traffic and locking a green corridor *before* an emergency vehicle arrives at an intersection. 

This repository contains the **Central Command System (CCS)** web platform, serving as a B2B landing page, lead-generation tool, and secure registration portal for hospital and government fleets.

## ✨ Key Features
* **Preemptive Signal Override:** Coordinates with roadside nodes to temporarily switch traffic lights into "Emergency Mode," guaranteeing zero red-light stops.
* **Modern B2B Web Portal:** A fully responsive, dark-themed command center interface featuring glassmorphism, scroll-reveal animations, and interactive capability sliders.
* **Secure Fleet Registration:** Multi-step PHP backend system for registering new administrative nodes, driver details, and vehicle telemetry.
* **Database Management:** Uses prepared SQL statements to securely log partner inquiries, driver authentication (RFID/VUID), and fleet records.
* **Data-Driven Impact:** Engineered to reduce average emergency response times by up to 40% and mitigate intersection T-bone collisions.

## 🏗️ System Architecture
The complete AETMS ecosystem operates on a highly resilient V2I (Vehicle-to-Infrastructure) network:
1. **Emergency Vehicle Onboard Module (EVOM):** Installed directly into the fleet. Features Neo78N GPS tracking, RFID driver authentication, and an HC-12 LoRa Transceiver to broadcast priority status.
2. **Intersection Nodes (IN):** Roadside infrastructure powered by Raspberry Pi and Arduino. Detects approaching EVOMs, triggers physical high-intensity Blue LED alerts, and safely overrides local traffic light cycles.
3. **Central Command System (CCS):** The nerve center (this repository). Processes inquiries, registers nodes, and manages the administrative databases.

## 💻 Tech Stack
* **Frontend:** HTML5, CSS3, Vanilla JavaScript (Intersection Observers, Custom Carousels)
* **Backend:** PHP
* **Database:** MySQL
* **Hardware/IoT Core:** Raspberry Pi 3B+, Arduino Nano, HC-12 LoRa modules, Neo78N GPS (Logic detailed in technical writeups).

## 🚀 Setup & Installation (Local Server)
To run the Central Command System web portal locally, you will need a server environment like **XAMPP**.

1. **Clone the Repository:**
   ```bash
   git clone https://github.com/your-username/AETMS.git
   ```
2. **Move to Server Directory:**
   Move the `AETMS` folder into your XAMPP `htdocs` directory (e.g., `C:\xampp\htdocs\aetms`).
3. **Database Setup:**
   * Open the XAMPP Control Panel and start **Apache** and **MySQL**.
   * Navigate to `http://localhost/phpmyadmin` in your web browser.
   * Create a new database named **`aenamts`**.
   * Import the provided SQL structure to generate the required tables (`AdminDetails`, `DriverDetails`, `VehicleDetails`, `Login`, `PartnerInquiries`).
4. **Launch the Platform:**
   * Open your browser and navigate to `http://localhost/aetms/index.php`.

## 🤝 The Architects
Developed by the **Tech Defenders Community** at **JIS College of Engineering**, pioneering smart-city solutions for modern urban challenges.

* **System Architect:** Rajat Mitra
* **Hardware Lead:** Roshan Kumar
* **Routing Algorithms:** Sagar Shaw
* **Backend Development:** Bittu Roy
* **Infrastructure:** Ayan Sarkar