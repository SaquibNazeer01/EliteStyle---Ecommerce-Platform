<?php
// test-json.php
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => 'This is a valid JSON response'
]);
exit();