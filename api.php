
<?php
header("Content-Type: application/json; charset=UTF-8");

require_once 'db.php';

$action = $_GET['action'] ?? '';
$input = json_decode(file_get_contents('php://input'), true) ?? [];

try {
    switch ($action) {

        // 1. Dynamic menu according to selected role
        case 'get_menu':
            $role = $_GET['role'] ?? 'user';

            $rolesAllowed = ['user'];

            if ($role === 'editor') {
                $rolesAllowed = ['user', 'editor'];
            } elseif ($role === 'admin') {
                $rolesAllowed = ['user', 'editor', 'admin'];
            }

            $placeholders = implode(
                ',',
                array_fill(0, count($rolesAllowed), '?')
            );

            $stmt = $pdo->prepare(
                "SELECT title, link FROM menu_items
                 WHERE min_role IN ($placeholders)"
            );

            $stmt->execute($rolesAllowed);

            echo json_encode([
                'status' => 'success',
                'data' => $stmt->fetchAll()
            ]);
            break;

        // 2. Read all items
        case 'read':
            $stmt = $pdo->query(
                "SELECT * FROM items ORDER BY id DESC"
            );

            echo json_encode([
                'status' => 'success',
                'data' => $stmt->fetchAll()
            ]);
            break;

        // 3. Create an item
        case 'create':
            if (
                !empty($input['name']) &&
                !empty($input['category']) &&
                isset($input['price']) &&
                is_numeric($input['price']) &&
                $input['price'] >= 0
            ) {
                $stmt = $pdo->prepare(
                    "INSERT INTO items (name, category, price)
                     VALUES (?, ?, ?)"
                );

                $stmt->execute([
                    trim($input['name']),
                    trim($input['category']),
                    $input['price']
                ]);

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Item created successfully'
                ]);
            } else {
                http_response_code(400);

                echo json_encode([
                    'status' => 'error',
                    'message' => 'Enter a valid name, category and price.'
                ]);
            }
            break;

        // 4. Update an item
        case 'update':
            if (
                !empty($input['id']) &&
                !empty($input['name']) &&
                !empty($input['category']) &&
                isset($input['price']) &&
                is_numeric($input['price']) &&
                $input['price'] >= 0
            ) {
                $stmt = $pdo->prepare(
                    "UPDATE items
                     SET name = ?, category = ?, price = ?
                     WHERE id = ?"
                );

                $stmt->execute([
                    trim($input['name']),
                    trim($input['category']),
                    $input['price'],
                    $input['id']
                ]);

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Item updated successfully'
                ]);
            } else {
                http_response_code(400);

                echo json_encode([
                    'status' => 'error',
                    'message' => 'Invalid data provided.'
                ]);
            }
            break;

        // 5. Delete an item
        case 'delete':
            if (!empty($input['id'])) {
                $stmt = $pdo->prepare(
                    "DELETE FROM items WHERE id = ?"
                );

                $stmt->execute([$input['id']]);

                echo json_encode([
                    'status' => 'success',
                    'message' => 'Item deleted successfully'
                ]);
            } else {
                http_response_code(400);

                echo json_encode([
                    'status' => 'error',
                    'message' => 'Item ID required'
                ]);
            }
            break;

        default:
            http_response_code(400);

            echo json_encode([
                'status' => 'error',
                'message' => 'Invalid action'
            ]);
            break;
    }
} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        'status' => 'error',
        'message' => 'A database operation failed.'
    ]);
}
?>
