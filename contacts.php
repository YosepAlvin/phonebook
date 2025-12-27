<?php
header('Content-Type: application/json');
$filename = 'contacts.json';

function loadData($filename) {
    if (file_exists($filename)) {
        $content = file_get_contents($filename);
        return json_decode($content, true) ?: [];
    }
    return [];
}

function saveData($filename, $contacts) {
    file_put_contents($filename, json_encode($contacts, JSON_PRETTY_PRINT));
}

$contacts = loadData($filename);
$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? ($_GET['action'] ?? 'list');

if ($action === 'list') {
    echo json_encode($contacts);
    exit;
}

if ($action === 'add' || $action === 'update') {
    $new_contact = $input['contact'];
    $id = (int)($new_contact['id'] ?? time() * 1000);
    
    $found = false;
    foreach ($contacts as &$c) {
        if ((int)$c['id'] === $id) {
            $c = array_merge($c, $new_contact);
            $found = true;
            break;
        }
    }
    
    if (!$found) {
        $contacts[] = $new_contact;
    }
    
    saveData($filename, $contacts);
    echo json_encode(['status' => 'success', 'contact' => $new_contact]);
    exit;
}

if ($action === 'delete') {
    $id = (int)($input['id'] ?? $_GET['id']);
    $contacts = array_values(array_filter($contacts, function($c) use ($id) {
        return (int)$c['id'] !== $id;
    }));
    saveData($filename, $contacts);
    echo json_encode(['status' => 'success']);
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action']);
?>