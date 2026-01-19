<?php
require_once 'db.php';
require_once 'headers.php';
require_once 'auth.php';
authenticate();

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'GET') {
    $stmt = $pdo->query("SELECT claims_payments.*, claims.id as claim_id, clients.name as client_name 
                         FROM claims_payments 
                         JOIN claims ON claims_payments.claim_id = claims.id 
                         JOIN clients ON claims.client_id = clients.id");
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
            $claim_id = $data['claim_id'] ?? null;
            $amount = $data['amount'] ?? null;
            if (!$claim_id || !$amount) {
                echo json_encode(["success" => false, "error" => "Claim and amount required"]);
                exit;
            }
            $stmt = $pdo->prepare("INSERT INTO claims_payments (claim_id, amount) VALUES (?,?)");
            $stmt->execute([$claim_id, $amount]);
            echo json_encode(["success" => true, "message" => "Claim payment created"]);
            break;

        case 'update':
            $id = $data['id'] ?? null;
            $claim_id = $data['claim_id'] ?? null;
            $amount = $data['amount'] ?? null;
            if (!$id || !$claim_id || !$amount) {
                echo json_encode(["success" => false, "error" => "All fields required"]);
                exit;
            }
            $stmt = $pdo->prepare("UPDATE claims_payments SET claim_id=?, amount=? WHERE id=?");
            $stmt->execute([$claim_id, $amount, $id]);
            echo json_encode(["success" => true, "message" => "Claim payment updated"]);
            break;

        case 'delete':
            $id = $data['id'] ?? null;
            if (!$id) {
                echo json_encode(["success" => false, "error" => "ID required"]);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM claims_payments WHERE id=?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true, "message" => "Claim payment deleted"]);
            break;

        default:
            echo json_encode(["success" => false, "error" => "Invalid action"]);
    }
}
