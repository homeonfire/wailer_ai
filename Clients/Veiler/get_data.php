<?php

//Скрипт должен получить данные и отдать в Charts.php

use AI_seller\Config;
use GuzzleHttp\Client;

DB::$user = '$user';
DB::$password = '$password';
DB::$dbName = 'ai_seller';
DB::$encoding = 'utf8mb4';

$start = $_GET['start'] ?? date('Y-m-d', strtotime('-7 days'));
$end = $_GET['end'] ?? date('Y-m-d');
$client = new Client();
$project_id = 'proj_KpvSkEJN1tXrLpHg9Q7cYKiT';

$messages = DB::query(
    "SELECT DATE(created_at) as date, COUNT(*) as count
     FROM veiler__messages
     WHERE created_at >= %s
       AND created_at <= DATE_ADD(%s, INTERVAL 2 DAY)
       AND role = 'user'
     GROUP BY DATE(created_at)
     ORDER BY DATE(created_at)",
    $start, $end
);

$unique_user_messages = DB::query(
    "SELECT DATE(created_at) AS date, COUNT(DISTINCT user_id) AS count
     FROM veiler__messages
     WHERE created_at >= %s
       AND created_at <= DATE_ADD(%s, INTERVAL 2 DAY)
     GROUP BY DATE(created_at)
     ORDER BY date",
    $start, $end
);

$stages = DB::query(
    "SELECT name, COUNT(*) AS people_count 
    FROM lists 
    WHERE project = 'veiler' 
        AND name != 'stop' 
        AND name != 'closer' 
        AND date >= '2025-09-21 00:00:00'
    GROUP BY name ORDER BY FIELD(name, 'Приветствие', 'Запрос', 'Характер', 'Задача', 'Потенциал', 'Основной', 'Продажа', 'Возражения')");

$response = [
    'messages' => [
        'labels' => array_column($messages, 'date') ?? [],
        'values' => array_column($messages, 'count') ?? [],
    ],
    'unique_user_messages' => [
        'labels' => array_column($unique_user_messages, 'date') ?? [],
        'values' => array_column($unique_user_messages, 'count') ?? [],
    ],
    'stages' => [
        'labels' => array_column($stages, 'name') ?? [],
        'values' => array_column($stages, 'people_count') ?? [],
    ],
    'costs' => $costs ?? [],
];

header('Content-Type: application/json');
echo json_encode($response);