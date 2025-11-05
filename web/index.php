<?php
// shortlink.php
$data_file = 'shortlinks.json';
$password = 'deadlysins123'; // Execution password

// Initialize JSON file if it doesn't exist
if (!file_exists($data_file)) {
    file_put_contents($data_file, json_encode([]));
}

// Get all shortlinks
function getShortlinks() {
    global $data_file;
    return json_decode(file_get_contents($data_file), true) ?: [];
}

// Save shortlinks to file
function saveShortlinks($shortlinks) {
    global $data_file;
    file_put_contents($data_file, json_encode($shortlinks, JSON_PRETTY_PRINT));
}

// Generate unique code
function generateCode($length = 6) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[rand(0, strlen($characters) - 1)];
    }
    return $code;
}

// Show fake 404 page
function show404() {
    header("HTTP/1.0 404 Not Found");
    echo "<!DOCTYPE html>
<html>
<head>
    <title>404 Not Found</title>
    <style>
        body { font-family: Arial, sans-serif; text-align: center; padding: 50px; }
        h1 { color: #d9534f; }
    </style>
</head>
<body>
    <h1>404 Not Found</h1>
    <p>The page you are looking for does not exist.</p>
</body>
</html>";
}

// Check password for execution actions
function checkPassword() {
    global $password;
    $provided_pwd = $_GET['pwd_execute'] ?? '';
    return $provided_pwd === $password;
}

// Handle GET parameters
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $action = $_GET['action'] ?? '';
    $code = $_GET['code'] ?? '';
    $url = $_GET['url'] ?? '';
    
    $shortlinks = getShortlinks();
    
    switch ($action) {
        case 'create':
            if (empty($url) || !checkPassword()) {
                show404();
                exit;
            }
            
            // Generate unique code
            do {
                $new_code = generateCode();
            } while (isset($shortlinks[$new_code]));
            
            $shortlinks[$new_code] = [
                'url' => $url,
                'created_at' => date('Y-m-d H:i:s'),
                'clicks' => 0
            ];
            
            saveShortlinks($shortlinks);
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'code' => $new_code, 'url' => $url]);
            break;
            
        case 'edit':
            if (empty($code) || empty($url) || !checkPassword()) {
                show404();
                exit;
            }
            
            if (!isset($shortlinks[$code])) {
                show404();
                exit;
            }
            
            $shortlinks[$code]['url'] = $url;
            $shortlinks[$code]['updated_at'] = date('Y-m-d H:i:s');
            
            saveShortlinks($shortlinks);
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'code' => $code, 'new_url' => $url]);
            break;
            
        case 'delete':
            if (empty($code) || !checkPassword()) {
                show404();
                exit;
            }
            
            if (!isset($shortlinks[$code])) {
                show404();
                exit;
            }
            
            unset($shortlinks[$code]);
            saveShortlinks($shortlinks);
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Shortlink deleted']);
            break;
            
        case 'list':
            if (!checkPassword()) {
                show404();
                exit;
            }
            header('Content-Type: application/json');
            echo json_encode($shortlinks, JSON_PRETTY_PRINT);
            break;
            
        default:
            // Redirect if code is provided without action (no password needed for redirects)
            if (!empty($code)) {
                if (isset($shortlinks[$code])) {
                    // Increment click counter
                    $shortlinks[$code]['clicks']++;
                    saveShortlinks($shortlinks);
                    
                    // Redirect to the URL
                    header("Location: " . $shortlinks[$code]['url']);
                    exit;
                } else {
                    show404();
                }
            } else {
                // Show 404 instead of usage message
                show404();
            }
            break;
    }
} else {
    show404();
}
?>