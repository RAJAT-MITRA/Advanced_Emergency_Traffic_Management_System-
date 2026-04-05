<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

// Connect to your database
$mysqli = new mysqli("localhost", "root", "", "aenamts");
if ($mysqli->connect_error) {
    echo json_encode(["status" => "error", "message" => "DB Connection Failed"]);
    exit();
}

// ---------------------------------------------------------
// 1. GET: Python App asking "Do I have a dispatch?"
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['action']) && $_GET['action'] == 'get_dispatch') {
    $callsign = $mysqli->real_escape_string($_GET['callsign']);
    
    $stmt = $mysqli->prepare("SELECT incident_type, severity, location_desc, lat, lng, status FROM Incidents WHERE assigned_unit = ? AND status IN ('Active', 'Clearance Requested') ORDER BY created_at DESC LIMIT 1");
    $stmt->bind_param("s", $callsign);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($row = $res->fetch_assoc()) {
        echo json_encode(["status" => "success", "data" => $row]);
    } else {
        echo json_encode(["status" => "none"]);
    }
    $stmt->close();
    exit();
}

// ---------------------------------------------------------
// 2. POST: Python App sending its Live GPS Speed/Location
// ---------------------------------------------------------
$data = json_decode(file_get_contents("php://input"), true);
if ($data) {
    if (isset($data['action']) && $data['action'] == 'update_telemetry') {
        $callsign = $mysqli->real_escape_string($data['callsign']);
        $lat = floatval($data['lat']);
        $lng = floatval($data['lng']);
        $speed = intval($data['speed']);
        
        $stmt = $mysqli->prepare("UPDATE Vehicles SET lat=?, lng=?, speed=?, status='Deployed' WHERE callsign=? AND status != 'On Scene'");
        $stmt->bind_param("ddis", $lat, $lng, $speed, $callsign);
        if ($stmt->execute()) { echo json_encode(["status" => "success"]); } 
        else { echo json_encode(["status" => "error"]); }
        $stmt->close();
    }

    if (isset($data['action']) && $data['action'] == 'preempt_light') {
        $light_id = $mysqli->real_escape_string($data['light_id']);
        $callsign = $mysqli->real_escape_string($data['callsign']);
        // Future hardware logic goes here!
        echo json_encode(["status" => "success", "message" => "Signal $light_id Preempted for $callsign!"]);
    }
}
?>