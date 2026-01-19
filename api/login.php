<?php
header("Content-Type: application/json");
require_once "db.php";

$data = json_decode(file_get_contents("php://input"), true);

$identifier = $data['identifier'] ?? null;
$password   = $data['password'] ?? null;

if (!$identifier || !$password) {
    echo json_encode([
        "success" => false,
        "error" => "Tous les champs sont obligatoires"
    ]);
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
$stmt->execute([$identifier, $identifier]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user || !password_verify($password, $user['password'])) {
    echo json_encode([
        "success" => false,
        "error" => "Identifiants incorrects"
    ]);
    exit;
}

$token = bin2hex(random_bytes(32));

$pdo->prepare("UPDATE users SET api_token = ? WHERE id = ?")
    ->execute([$token, $user['id']]);

session_start();
$_SESSION['user_id'] = $user['id'];
$_SESSION['api_token'] = $token;

echo json_encode([
    "success" => true,
    "message" => "Connexion réussie, redirection en cours"
]);
