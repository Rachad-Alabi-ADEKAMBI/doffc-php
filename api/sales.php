<?php
require_once 'db.php';
//require_once 'auth.php';
//authenticate();

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'GET') {
    $stmt = $pdo->query("SELECT sales.*, clients.name as client_name FROM sales JOIN clients ON sales.client_id = clients.id");
    echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

if ($method == 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $action = $data['action'] ?? null;
    if (!$action) {
        echo json_encode(["success" => false, "error" => "Action required"]);
        exit;
    }

    switch ($action) {
        case 'create':
            $client_id = $data['client_id'] ?? null;
            $date = $data['date'] ?? date('Y-m-d');
            $comment = $data['comment'] ?? null;
            $amount = $data['amount'] ?? null;
            if (!$client_id || !$amount) {
                echo json_encode(["success" => false, "error" => "Client and amount required"]);
                exit;
            }
            $stmt = $pdo->prepare("INSERT INTO sales (client_id,date,comment,amount) VALUES (?,?,?,?)");
            $stmt->execute([$client_id, $date, $comment, $amount]);
            echo json_encode(["success" => true, "message" => "Sale created"]);
            break;

        case 'update':
            $id = $data['id'] ?? null;
            $client_id = $data['client_id'] ?? null;
            $date = $data['date'] ?? null;
            $comment = $data['comment'] ?? null;
            $amount = $data['amount'] ?? null;
            if (!$id || !$client_id || !$date || !$amount) {
                echo json_encode(["success" => false, "error" => "All fields required"]);
                exit;
            }
            $stmt = $pdo->prepare("UPDATE sales SET client_id=?, date=?, comment=?, amount=? WHERE id=?");
            $stmt->execute([$client_id, $date, $comment, $amount, $id]);
            echo json_encode(["success" => true, "message" => "Sale updated"]);
            break;

        case 'delete':
            $id = $data['id'] ?? null;
            if (!$id) {
                echo json_encode(["success" => false, "error" => "ID required"]);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM sales WHERE id=?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true, "message" => "Sale deleted"]);
            break;

        default:
            echo json_encode(["success" => false, "error" => "Invalid action"]);
    }
}
