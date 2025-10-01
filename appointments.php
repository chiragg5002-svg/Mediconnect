<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Database configuration
$servername = "sql106.infinityfree.com";
$username = "if0_40052549";
$password = "QHG6ihnefw";
$dbname = "if0_40052549_mediconnect";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    die(json_encode(["success" => false, "message" => "Database connection failed"]));
}

// Get the action parameter
$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET' && !$action) {
    // Get appointments for a user
    $user_id = $_GET['user_id'] ?? '';
    
    if (empty($user_id)) {
        echo json_encode(["success" => false, "message" => "User ID is required"]);
        exit;
    }
    
    $stmt = $conn->prepare("SELECT * FROM appointments WHERE user_id = ? ORDER BY date, time");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $appointments = [];
    while ($row = $result->fetch_assoc()) {
        $appointments[] = $row;
    }
    
    echo json_encode($appointments);
    $stmt->close();
} elseif ($action === 'create') {
    // Create new appointment
    $user_id = $_POST['user_id'] ?? '';
    $doctor_name = $_POST['doctor_name'] ?? '';
    $specialty = $_POST['specialty'] ?? '';
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';
    $reason = $_POST['reason'] ?? '';
    
    if (empty($user_id) || empty($doctor_name) || empty($date) || empty($time)) {
        echo json_encode(["success" => false, "message" => "Required fields are missing"]);
        exit;
    }
    
    $stmt = $conn->prepare("INSERT INTO appointments (user_id, doctor_name, specialty, date, time, reason) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssss", $user_id, $doctor_name, $specialty, $date, $time, $reason);
    
    if ($stmt->execute()) {
        echo json_encode([
            "success" => true, 
            "message" => "Appointment created successfully",
            "appointment_id" => $stmt->insert_id
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to create appointment"]);
    }
    
    $stmt->close();
} elseif ($action === 'update') {
    // Update appointment
    $id = $_POST['id'] ?? '';
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';
    $status = $_POST['status'] ?? '';
    
    if (empty($id)) {
        echo json_encode(["success" => false, "message" => "Appointment ID is required"]);
        exit;
    }
    
    $updates = [];
    $params = [];
    $types = "";
    
    if (!empty($date)) {
        $updates[] = "date = ?";
        $params[] = $date;
        $types .= "s";
    }
    
    if (!empty($time)) {
        $updates[] = "time = ?";
        $params[] = $time;
        $types .= "s";
    }
    
    if (!empty($status)) {
        $updates[] = "status = ?";
        $params[] = $status;
        $types .= "s";
    }
    
    if (empty($updates)) {
        echo json_encode(["success" => false, "message" => "No fields to update"]);
        exit;
    }
    
    $params[] = $id;
    $types .= "i";
    
    $sql = "UPDATE appointments SET " . implode(", ", $updates) . " WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Appointment updated successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to update appointment"]);
    }
    
    $stmt->close();
} elseif ($action === 'cancel') {
    // Cancel appointment
    $id = $_POST['id'] ?? '';
    
    if (empty($id)) {
        echo json_encode(["success" => false, "message" => "Appointment ID is required"]);
        exit;
    }
    
    $stmt = $conn->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
    $stmt->bind_param("i", $id);
    
    if ($stmt->execute()) {
        echo json_encode(["success" => true, "message" => "Appointment cancelled successfully"]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to cancel appointment"]);
    }
    
    $stmt->close();
} else {
    echo json_encode(["success" => false, "message" => "Invalid action"]);
}

$conn->close();
?>