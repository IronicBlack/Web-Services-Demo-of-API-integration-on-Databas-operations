<?php
require_once 'config.php';

header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

function sendResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

function sendError($message, $statusCode = 400) {
    sendResponse(['error' => $message, 'success' => false], $statusCode);
}

function getRequestBody() {
    $input = file_get_contents('php://input');
    return json_decode($input, true);
}

function validateContactData($data) {
    $errors = [];
    
    if (empty(trim($data['name'] ?? ''))) {
        $errors[] = "Name is required";
    }
    
    if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }
    
    return $errors;
}

$method = $_SERVER['REQUEST_METHOD'];
$path = $_SERVER['REQUEST_URI'];

try {
    $pdo = getPDO();
    
    if (preg_match('#/api\.php/contacts/(\d+)#', $path, $matches)) {
        $id = $matches[1];
        $endpoint = 'single';
    } elseif (strpos($path, '/api.php/contacts') !== false) {
        $id = null;
        $endpoint = 'collection';
    } else {
        sendError('Endpoint not found. Use /api.php/contacts', 404);
    }

    switch ($method) {
        case 'GET':
            if ($endpoint === 'single') {
                $stmt = $pdo->prepare("SELECT * FROM contacts WHERE id = ?");
                $stmt->execute([$id]);
                $contact = $stmt->fetch();
                
                if ($contact) {
                    sendResponse([
                        'success' => true,
                        'data' => $contact
                    ]);
                } else {
                    sendError('Contact not found', 404);
                }
            } else {
                $stmt = $pdo->query("SELECT * FROM contacts ORDER BY created_at DESC");
                $contacts = $stmt->fetchAll();
                sendResponse([
                    'success' => true,
                    'data' => $contacts,
                    'count' => count($contacts)
                ]);
            }
            break;
            
        case 'POST':
            if ($endpoint !== 'collection') {
                sendError('Method not allowed', 405);
            }
            
            $data = getRequestBody();
            if (!$data) {
                sendError('Invalid JSON data', 400);
            }
            
            $errors = validateContactData($data);
            if (!empty($errors)) {
                sendError(implode(', ', $errors), 422);
            }
            
            $stmt = $pdo->prepare("INSERT INTO contacts (name, email, phone, address) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                trim($data['name']),
                !empty($data['email']) ? trim($data['email']) : null,
                !empty($data['phone']) ? trim($data['phone']) : null,
                !empty($data['address']) ? trim($data['address']) : null
            ]);
            
            $newId = $pdo->lastInsertId();
            $stmt = $pdo->prepare("SELECT * FROM contacts WHERE id = ?");
            $stmt->execute([$newId]);
            $newContact = $stmt->fetch();
            
            sendResponse([
                'success' => true,
                'message' => 'Contact created successfully',
                'data' => $newContact
            ], 201);
            break;
            
        case 'PUT':
            if ($endpoint !== 'single') {
                sendError('Contact ID is required', 400);
            }
            
            $data = getRequestBody();
            if (!$data) {
                sendError('Invalid JSON data', 400);
            }
            
            $errors = validateContactData($data);
            if (!empty($errors)) {
                sendError(implode(', ', $errors), 422);
            }
            
            $checkStmt = $pdo->prepare("SELECT id FROM contacts WHERE id = ?");
            $checkStmt->execute([$id]);
            
            if (!$checkStmt->fetch()) {
                sendError('Contact not found', 404);
            }
            
            $stmt = $pdo->prepare("UPDATE contacts SET name = ?, email = ?, phone = ?, address = ? WHERE id = ?");
            $stmt->execute([
                trim($data['name']),
                !empty($data['email']) ? trim($data['email']) : null,
                !empty($data['phone']) ? trim($data['phone']) : null,
                !empty($data['address']) ? trim($data['address']) : null,
                $id
            ]);
            
            $stmt = $pdo->prepare("SELECT * FROM contacts WHERE id = ?");
            $stmt->execute([$id]);
            $updatedContact = $stmt->fetch();
            
            sendResponse([
                'success' => true,
                'message' => 'Contact updated successfully',
                'data' => $updatedContact
            ]);
            break;
            
        case 'DELETE':
            if ($endpoint !== 'single') {
                sendError('Contact ID is required', 400);
            }
            
            $checkStmt = $pdo->prepare("SELECT id FROM contacts WHERE id = ?");
            $checkStmt->execute([$id]);
            
            if (!$checkStmt->fetch()) {
                sendError('Contact not found', 404);
            }
            
            $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
            $stmt->execute([$id]);
            
            sendResponse([
                'success' => true,
                'message' => 'Contact deleted successfully'
            ]);
            break;
            
        default:
            sendError('Method not allowed', 405);
            break;
    }
    
} catch (PDOException $e) {
    sendError('Database error: ' . $e->getMessage(), 500);
} catch (Exception $e) {
    sendError('Server error: ' . $e->getMessage(), 500);
}
?>