<?php
$data = ['email' => 'teacher@daildew.com', 'password' => 'password123'];
$options = [
    'http' => [
        'header' => "Content-type: application/json\r\n",
        'method' => 'POST',
        'content' => json_encode($data),
        'ignore_errors' => true,
    ],
];
$context = stream_context_create($options);
$result = file_get_contents('http://127.0.0.1:8000/api/auth/login', false, $context);
echo $result;
