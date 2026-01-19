<?php
require_once 'db.php';
//require_once 'headers.php';

// Récupération du token depuis l’en-tête Authorization
$headers = getallheaders();
//$authHeader = $headers['Authorization'] ?? null;

if (!$user) {
    echo json_encode(["error" => "Invalid token"]);
    exit;
}

// Détruire la session
$_SESSION = [];
session_destroy();

// Rediriger vers la page de connexion
header("Location: ../login.php");
exit;
