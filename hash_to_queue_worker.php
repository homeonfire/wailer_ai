<?php

//Суть была в чем. Кладем все сообщения от пользователя в хеш. Когда хэш протухает - пихаем его в очередь на
// формирование ответа. Чтобы не вел себя как чат-бот вопрос-ответ. У пользователя было "окно" примерно 90 секунд, в
// которое он мог продолжать писать сообщения, мы их склеивали и отвечали на все сразу, единым блоком. Каждое
// сообщение продлевало срок жизни хеша до тех же самых 90 секунд

use AI_seller\MySQL;

date_default_timezone_set('Europe/Moscow');
$redis = new Predis\Client();

$projects = ['veiler'];

while (true) {
    foreach ($projects as $project) {
        $hashes = get_all_hashes_by_pattern($redis, "{$project}_message:*");//получает хеши
        foreach ($hashes as $key => $value) {
            if ($value['TTL'] < time()) {//проверка времени жизни
                $redis->rpush( $project . '_queue', json_encode($value));//пуш в очередь
                $redis->del($key);//удаление хеша
            }
        }
    }

    sleep(5);
}

function get_all_hashes_by_pattern(Predis\Client $redis, string $pattern): array
{
    $cursor = 0;
    $result = [];

    do {
        [$cursor, $keys] = $redis->scan($cursor, ['MATCH' => $pattern]);

        foreach ($keys as $key) {
            $hash_data = $redis->hgetall($key);
            $result[$key] = $hash_data;
        }
    } while ($cursor != 0);

    return $result;
}