<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

require_once 'config.php';

// Get request method and endpoint
$method = $_SERVER['REQUEST_METHOD'];
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));
$endpoint = $request[0] ?? '';

// Simple authentication check
function checkAuth() {
    $headers = getallheaders();
    $token = $headers['Authorization'] ?? '';
    
    if ($token !== 'Bearer demo-token-2026') {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
}

// Response helper
function sendResponse($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

// Routes
switch ($endpoint) {
    
    case 'todos':
        checkAuth();
        
        switch ($method) {
            case 'GET':
                // Get all todos
                $id = $request[1] ?? null;
                
                if ($id) {
                    // Get single todo
                    $stmt = $pdo->prepare("SELECT * FROM todos WHERE id = ?");
                    $stmt->execute([$id]);
                    $todo = $stmt->fetch();
                    
                    if ($todo) {
                        sendResponse($todo);
                    } else {
                        sendResponse(['error' => 'Todo not found'], 404);
                    }
                } else {
                    // Get all todos
                    $status = $_GET['status'] ?? null;
                    
                    if ($status) {
                        $stmt = $pdo->prepare("SELECT * FROM todos WHERE completed = ? ORDER BY created_at DESC");
                        $stmt->execute([$status === 'completed' ? 1 : 0]);
                    } else {
                        $stmt = $pdo->query("SELECT * FROM todos ORDER BY created_at DESC");
                    }
                    
                    $todos = $stmt->fetchAll();
                    sendResponse(['todos' => $todos, 'count' => count($todos)]);
                }
                break;
                
            case 'POST':
                // Create todo
                if (!isset($input['title']) || empty($input['title'])) {
                    sendResponse(['error' => 'Title is required'], 400);
                }
                
                $stmt = $pdo->prepare("INSERT INTO todos (title, description, completed) VALUES (?, ?, ?)");
                $stmt->execute([
                    $input['title'],
                    $input['description'] ?? '',
                    0
                ]);
                
                $newId = $pdo->lastInsertId();
                $stmt = $pdo->prepare("SELECT * FROM todos WHERE id = ?");
                $stmt->execute([$newId]);
                $todo = $stmt->fetch();
                
                sendResponse(['message' => 'Todo created', 'todo' => $todo], 201);
                break;
                
            case 'PUT':
                // Update todo
                $id = $request[1] ?? null;
                
                if (!$id) {
                    sendResponse(['error' => 'Todo ID is required'], 400);
                }
                
                $updates = [];
                $values = [];
                
                if (isset($input['title'])) {
                    $updates[] = "title = ?";
                    $values[] = $input['title'];
                }
                
                if (isset($input['description'])) {
                    $updates[] = "description = ?";
                    $values[] = $input['description'];
                }
                
                if (isset($input['completed'])) {
                    $updates[] = "completed = ?";
                    $values[] = $input['completed'] ? 1 : 0;
                }
                
                if (empty($updates)) {
                    sendResponse(['error' => 'No fields to update'], 400);
                }
                
                $values[] = $id;
                $sql = "UPDATE todos SET " . implode(', ', $updates) . " WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($values);
                
                $stmt = $pdo->prepare("SELECT * FROM todos WHERE id = ?");
                $stmt->execute([$id]);
                $todo = $stmt->fetch();
                
                sendResponse(['message' => 'Todo updated', 'todo' => $todo]);
                break;
                
            case 'DELETE':
                // Delete todo
                $id = $request[1] ?? null;
                
                if (!$id) {
                    sendResponse(['error' => 'Todo ID is required'], 400);
                }
                
                $stmt = $pdo->prepare("DELETE FROM todos WHERE id = ?");
                $stmt->execute([$id]);
                
                sendResponse(['message' => 'Todo deleted']);
                break;
                
            default:
                sendResponse(['error' => 'Method not allowed'], 405);
        }
        break;
        
    case 'stats':
        checkAuth();
        
        // Get statistics
        $total = $pdo->query("SELECT COUNT(*) FROM todos")->fetchColumn();
        $completed = $pdo->query("SELECT COUNT(*) FROM todos WHERE completed = 1")->fetchColumn();
        $pending = $total - $completed;
        
        sendResponse([
            'total' => $total,
            'completed' => $completed,
            'pending' => $pending,
            'completion_rate' => $total > 0 ? round(($completed / $total) * 100, 2) : 0
        ]);
        break;
        
    case '':
        // API Info
        sendResponse([
            'name' => 'Todo API',
            'version' => '1.0.0',
            'author' => 'Kenza Foudali',
            'endpoints' => [
                'GET /todos' => 'Get all todos',
                'GET /todos/{id}' => 'Get single todo',
                'POST /todos' => 'Create todo',
                'PUT /todos/{id}' => 'Update todo',
                'DELETE /todos/{id}' => 'Delete todo',
                'GET /stats' => 'Get statistics'
            ],
            'authentication' => 'Bearer demo-token-2026'
        ]);
        break;
        
    default:
        sendResponse(['error' => 'Endpoint not found'], 404);
}
?>