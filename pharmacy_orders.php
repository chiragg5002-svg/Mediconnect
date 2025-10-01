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
    die(json_encode(["success" => false, "message" => "Database connection failed: " . $conn->connect_error]));
}

// Get the action parameter
$action = $_GET['action'] ?? '';

if ($action === 'create') {
    // Create new pharmacy order
    $user_id = $_POST['user_id'] ?? '';
    $pharmacy_name = $_POST['pharmacy_name'] ?? '';
    $pharmacy_address = $_POST['pharmacy_address'] ?? '';
    $customer_name = $_POST['customer_name'] ?? '';
    $customer_phone = $_POST['customer_phone'] ?? '';
    $delivery_address = $_POST['delivery_address'] ?? '';
    $medicine_details = $_POST['medicine_details'] ?? '';
    
    if (empty($user_id) || empty($pharmacy_name) || empty($customer_name) || empty($customer_phone) || empty($delivery_address) || empty($medicine_details)) {
        echo json_encode(["success" => false, "message" => "All fields are required"]);
        exit;
    }
    
    // Handle file upload if present
    $prescription_file = '';
    if (isset($_FILES['prescription']) && $_FILES['prescription']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'uploads/prescriptions/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_extension = pathinfo($_FILES['prescription']['name'], PATHINFO_EXTENSION);
        $file_name = 'prescription_' . time() . '_' . $user_id . '.' . $file_extension;
        $file_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['prescription']['tmp_name'], $file_path)) {
            $prescription_file = $file_path;
        }
    }
    
    $stmt = $conn->prepare("INSERT INTO pharmacy_orders (user_id, pharmacy_name, pharmacy_address, customer_name, customer_phone, delivery_address, medicine_details, prescription_file) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("isssssss", $user_id, $pharmacy_name, $pharmacy_address, $customer_name, $customer_phone, $delivery_address, $medicine_details, $prescription_file);
    
    if ($stmt->execute()) {
        echo json_encode([
            "success" => true, 
            "message" => "Medicine order placed successfully",
            "order_id" => $stmt->insert_id
        ]);
    } else {
        echo json_encode(["success" => false, "message" => "Failed to place order"]);
    }
    
    $stmt->close();
} elseif ($action === 'get_user_orders') {
    // Get pharmacy orders for a user
    $user_id = $_GET['user_id'] ?? '';
    
    if (empty($user_id)) {
        echo json_encode(["success" => false, "message" => "User ID is required"]);
        exit;
    }
    
    $stmt = $conn->prepare("SELECT id, pharmacy_name, pharmacy_address, customer_name, customer_phone, delivery_address, medicine_details, prescription_file, status, created_at FROM pharmacy_orders WHERE user_id = ? ORDER BY created_at DESC");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $orders = [];
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
    
    echo json_encode($orders);
    
    $stmt->close();
} elseif ($action === 'cancel') {
    // Cancel pharmacy order
    $order_id = $_POST['order_id'] ?? '';
    $user_id = $_POST['user_id'] ?? '';
    
    if (empty($order_id) || empty($user_id)) {
        echo json_encode(["success" => false, "message" => "Order ID and User ID are required"]);
        exit;
    }
    
    $stmt = $conn->prepare("UPDATE pharmacy_orders SET status = 'cancelled' WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $order_id, $user_id);
    
    if ($stmt->execute()) {
        if ($stmt->affected_rows > 0) {
            echo json_encode(["success" => true, "message" => "Order cancelled successfully"]);
        } else {
            echo json_encode(["success" => false, "message" => "Order not found or you don't have permission to cancel it"]);
        }
    } else {
        echo json_encode(["success" => false, "message" => "Failed to cancel order"]);
    }
    
    $stmt->close();
} else {
    echo json_encode(["success" => false, "message" => "Invalid action"]);
}

$conn->close();
?>