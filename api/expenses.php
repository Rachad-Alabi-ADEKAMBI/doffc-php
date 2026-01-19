<?php
require_once 'db.php';
//require_once 'headers.php';
require_once 'auth.php';
//authenticate();

$method = $_SERVER['REQUEST_METHOD'];

if ($method == 'GET') {
    $stmt = $pdo->query("SELECT expenses.*, expense_types.name as type_name FROM expenses 
    JOIN expense_types ON expenses.type_id = expense_types.id ORDER BY date DESC");
    echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

if ($method == 'POST') {

    // LECTURE VIA $_POST (FormData)
    $action = $_POST['action'] ?? null;

    if (!$action) {
        echo json_encode(["success" => false, "error" => "Action required"]);
        exit;
    }

    switch ($action) {

        case 'create':
            $type_id = $_POST['type_id'] ?? null;
            $date = $_POST['date'] ?? date('Y-m-d');
            $comment = $_POST['comment'] ?? null;
            $amount = $_POST['amount'] ?? null;

            if (!$type_id || !$amount) {
                echo json_encode(["success" => false, "error" => "Type and amount required"]);
                exit;
            }

            // Gestion du fichier image
            $imageName = null;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $imageName = uniqid() . '.' . $ext;
                move_uploaded_file(
                    $_FILES['image']['tmp_name'],
                    __DIR__ . '/../public/images/' . $imageName
                );
            }

            $stmt = $pdo->prepare(
                "INSERT INTO expenses (type_id, date, comment, image, amount)
                 VALUES (?,?,?,?,?)"
            );
            $stmt->execute([$type_id, $date, $comment, $imageName, $amount]);

            $expenseId = $pdo->lastInsertId();

            echo json_encode([
                "success" => true,
                "message" => "Nouvelle dépense ajoutée",
                "expense" => [
                    "id" => $expenseId,
                    "type_id" => $type_id,
                    "date" => $date,
                    "comment" => $comment,
                    "amount" => $amount,
                    "image" => $imageName
                ]
            ]);
            break;

        case 'update':
            $id = $_POST['id'] ?? null;
            $type_id = $_POST['type_id'] ?? null;
            $date = $_POST['date'] ?? null;
            $comment = $_POST['comment'] ?? null;
            $amount = $_POST['amount'] ?? null;
            $existing_image = $_POST['existing_image'] ?? null;

            if (!$id || !$type_id || !$amount) {
                echo json_encode(["success" => false, "error" => "ID, Type and amount required"]);
                exit;
            }

            // Gestion du fichier image
            $imageName = $existing_image;
            if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
                $ext = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                $imageName = uniqid() . '.' . $ext;
                move_uploaded_file(
                    $_FILES['image']['tmp_name'],
                    __DIR__ . '/../public/images/' . $imageName
                );
            }

            $stmt = $pdo->prepare(
                "UPDATE expenses
                 SET type_id=?, date=?, comment=?, image=?, amount=?
                 WHERE id=?"
            );
            $stmt->execute([$type_id, $date, $comment, $imageName, $amount, $id]);

            echo json_encode([
                "success" => true,
                "message" => "Dépense mise à jour",
                "image" => $imageName
            ]);
            break;

        case 'delete':
            $id = $_POST['id'] ?? null;

            if (!$id) {
                echo json_encode(["success" => false, "error" => "ID required"]);
                exit;
            }

            $stmt = $pdo->prepare("DELETE FROM expenses WHERE id=?");
            $stmt->execute([$id]);

            echo json_encode([
                "success" => true,
                "message" => "Dépense suprrimée !"
            ]);
            break;

        default:
            echo json_encode(["success" => false, "error" => "Action non reconnue"]);
    }
}
