<?php
// authors.php
header("Content-Type: application/json");

// Path to data file
$dataFile = __DIR__ . "/authors_data.json";

// Helper: Load data from file
function loadData($file) {
    if (!file_exists($file)) {
        return [];
    }
    $json = file_get_contents($file);
    return json_decode($json, true) ?? [];
}

// Helper: Save data to file
function saveData($file, $data) {
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
}

// Load current authors
$authors = loadData($dataFile);

// Request info
$method = $_SERVER['REQUEST_METHOD'];
$request = explode('/', trim($_SERVER['PATH_INFO'] ?? '', '/'));
$resource = array_shift($request);
$id = array_shift($request);

// Ensure only /authors is used
if ($resource !== 'authors') {
    http_response_code(404);
    echo json_encode(["error" => "Resource not found"]);
    exit;
}

switch ($method) {
    case 'GET':
        if ($id) {
            foreach ($authors as $author) {
                if ($author['id'] == $id) {
                    echo json_encode($author);
                    exit;
                }
            }
            http_response_code(404);
            echo json_encode(["error" => "Author not found"]);
        } else {
            echo json_encode($authors);
        }
        break;

    case 'POST':
        $input = json_decode(file_get_contents("php://input"), true);
        if (!$input) {
            http_response_code(400);
            echo json_encode(["error" => "Invalid input"]);
            exit;
        }
        $input["id"] = rand(200, 999); // generate fake ID
        $authors[] = $input;
        saveData($dataFile, $authors);
        http_response_code(201);
        echo json_encode($input);
        break;

    case 'PUT':
        if (!$id) {
            http_response_code(400);
            echo json_encode(["error" => "ID required"]);
            exit;
        }
        $input = json_decode(file_get_contents("php://input"), true);
        $found = false;
        foreach ($authors as &$author) {
            if ($author['id'] == $id) {
                $author = array_merge($author, $input);
                $found = true;
                break;
            }
        }
        if ($found) {
            saveData($dataFile, $authors);
            echo json_encode($author);
        } else {
            http_response_code(404);
            echo json_encode(["error" => "Author not found"]);
        }
        break;

    case 'DELETE':
        if (!$id) {
            http_response_code(400);
            echo json_encode(["error" => "ID required"]);
            exit;
        }
        $found = false;
        foreach ($authors as $index => $author) {
            if ($author['id'] == $id) {
                unset($authors[$index]);
                $found = true;
                break;
            }
        }
        if ($found) {
            $authors = array_values($authors); // reindex array
            saveData($dataFile, $authors);
            http_response_code(204); // No Content
        } else {
            http_response_code(404);
            echo json_encode(["error" => "Author not found"]);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(["error" => "Method not allowed"]);
        break;
}
