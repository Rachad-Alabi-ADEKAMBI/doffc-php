<?php
require_once 'db.php';
require_once 'headers.php';
//require_once 'auth.php';
//authenticate();

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'GET') {
    $stmt = $pdo->query("SELECT * FROM clients");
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
            $name = $data['name'] ?? null;
            $phone = $data['phone'] ?? null;

            // Vérification du nom obligatoire
            if (!$name) {
                echo json_encode([
                    "success" => false,
                    "error" => "Name is required"
                ]);
                exit;
            }

            // Insertion du client
            $stmt = $pdo->prepare("INSERT INTO clients (name, phone) VALUES (?, ?)");
            $stmt->execute([$name, $phone]); // phone peut être null

            // Récupération de l'ID du client créé
            $clientId = $pdo->lastInsertId();

            // Préparer le client à renvoyer
            $client = [
                "id" => $clientId,
                "name" => $name,
                "phone" => $phone
            ];

            // Réponse JSON
            echo json_encode([
                "success" => true,
                "message" => "Client created",
                "client" => $client
            ]);
            break;



        case 'update':
            $id = $data['id'] ?? null;
            $name = $data['name'] ?? null;
            $phone = $data['phone'] ?? null;
            if (!$id || !$name || !$phone) {
                echo json_encode(["success" => false, "error" => "ID, Name and phone required"]);
                exit;
            }
            $stmt = $pdo->prepare("UPDATE clients SET name=?, phone=? WHERE id=?");
            $stmt->execute([$name, $phone, $id]);
            echo json_encode(["success" => true, "message" => "Client updated"]);
            break;

        case 'delete':
            $id = $data['id'] ?? null;
            if (!$id) {
                echo json_encode(["success" => false, "error" => "ID required"]);
                exit;
            }
            $stmt = $pdo->prepare("DELETE FROM clients WHERE id=?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true, "message" => "Client deleted"]);
            break;

        default:
            echo json_encode(["success" => false, "error" => "Invalid action"]);
    }
}
