<?php
$token = trim(`php scripts/test_login.php`);
// Extract token from JSON
$resp = json_decode(`php scripts/test_login.php`, true);
$token = $resp['token'] ?? '';
$options = [
    'http' => [
        'header' => "Authorization: Bearer $token\r\n",
        'method' => 'GET',
        'ignore_errors' => true,
    ],
];
$context = stream_context_create($options);
$result = file_get_contents('http://127.0.0.1:8000/api/teacher/classes', false, $context);
echo $result;
