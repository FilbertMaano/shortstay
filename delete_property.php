<?php
session_start();
require_once 'db.php';
require_once 'helper.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'host') {
    header('Location: login.php');
    exit;
}

$host_id = $_SESSION['user_id'];

$property_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($property_id <= 0) {
    header('Location: host.php');
    exit;
}

try {
    // check if property can be deleted by host
    $stmt = $pdo->prepare("SELECT property_id FROM property WHERE property_id = ? AND host_id = ?");
    $stmt->execute([$property_id, $host_id]);
    if ($stmt->rowCount() === 0) {
        header('Location: host.php');
        exit;
    }
    // delete the property
    $delete_stmt = $pdo->prepare("DELETE FROM property WHERE property_id = ? AND host_id = ?");
    $delete_stmt->execute([$property_id, $host_id]);
    // delete the img
    $imagePath = 'images/properties/' . $property_id . '.png';
    if (file_exists($imagePath)) {
        unlink($imagePath);
    }
    // delete the amenities and rules from json
    if (file_exists($json_path)) {
        $json_data = file_get_contents($json_path);
        $data = json_decode($json_data, true);
        if (isset($data[$property_id])) {
            unset($data[$property_id]);
            file_put_contents($json_path, json_encode($data, JSON_PRETTY_PRINT), LOCK_EX);
        }
    }
} catch (Exception $e) {;
} finally {
    header('Location: host.php');
    exit;
}
