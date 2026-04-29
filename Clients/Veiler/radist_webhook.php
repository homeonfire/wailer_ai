<?php

//Хук к провайдеру https://radist.online/. Объединяет все мессенджеры под единый интерфейс. Включая серый ТГ, серый
// WA, белый WA, белый ТГ бот, белый ТГ премиум профиль и так далее

use AI_seller\MySQL;
use AI_seller\Radist;
use Veiler\Config;

http_response_code(200);

$db = new MySQL();

$raw_data = file_get_contents('php://input');
$data = json_decode($raw_data, true);
$user_id = $data['event']['message']['chat_id'];

if (!isset($data['event']['message']['text']['text'])){
    exit();
}

if ($data['event']['message']['text']['text'] == 'сброс') {
    $db->remove_list('veiler', 'closer', $user_id);
    $db->delete_chat_history('veiler', $data['event']['message']['chat_id']);
    $text = 'привет';
    $data['event']['message']['text']['text'] = 'привет';
}

if ($data['event']['message']['direction'] == 'inbound'
    and !empty($data['event']['message']['text']['text'])) {

    $user_id = $data['event']['message']['chat_id'];
    if (str_contains($user_id, '@')) {
        $user_id = (int)$user_id;
    }
    $stop = check_stop($db, $user_id);
    if ($stop) {
        exit();
    }

    $user = $db->get_user(Config::PROJECT_NAME, $user_id);
    if (!$user) {
        $channel = match ($data['event']['connection_id']) {
            67375, 70005 => 'telegram',
            67374 => 'whatsapp',
            default => 'undefined',
        };

        $user = [
            'user_id' => $user_id,
            'short_name' => $data['event']['chat']['profile_link'],
            'name' => $data['event']['chat']['name'],
            'contact_id' => $data['event']['contact_id'],
            'chat_id' => $data['event']['chat']['id'],
            'channel' => $channel,
            'stage' => 'Приветствие',
            'create_at' => date('Y-m-d', time()),
            'connection_id' => $data['event']['connection_id'],
            'TTL' => time() + Seconds::DAY,
        ];

        $db->create_user(Config::PROJECT_NAME, $user);
    }
    else {
        $db->update_user(Config::PROJECT_NAME, $user_id, ['TTL' => time() + Seconds::DAY]);
    }

    $text = $data['event']['message']['text']['text'];
    if (str_contains($text, 'клоузер')) {
        $db->add_list('veiler', 'closer', $user_id);
        $db->delete_chat_history('veiler', $data['event']['message']['chat_id']);
        $data['event']['message']['text']['text'] = 'привет';
    }

    if ($text == 'Будильник') {
        $alarm = Config::ALARMS[$user['stage']]['30 минут'];
        if (!$alarm) {
            exit();
        }
        $radist = new Radist(Config::RADIST_API_KEY, Config::RADIST_COMPANY_ID);
        $radist->send_message($data['event']['connection_id'], $data['event']['chat']['id'], $alarm);
        exit();
    }

    if ($text == 'Будильник2') {
        $alarm = Config::ALARMS[$user['stage']]['3 часа'];
        if (!$alarm) {
            exit();
        }
        $radist = new Radist(Config::RADIST_API_KEY, Config::RADIST_COMPANY_ID);
        $radist->send_message($data['event']['connection_id'], $data['event']['chat']['id'], $alarm);
        exit();
    }

    $closer = $db->check_list('veiler', 'closer', $user_id);
    if ($closer) {
        $prompt_table = 'veiler__closer_prompt';
    }
    else {
        $prompt_table = 'veiler__prompt';
    }

    check_utm_source($db, $user_id, $data['event']['message']['text']['text']);

    $redis = new Predis\Client();

    $text = $redis->hget("veiler_message:$user_id", 'text');
    if ($text) {
        $text = $text . "\n" . $data['event']['message']['text']['text'];
    }
    else {
        $text = $data['event']['message']['text']['text'];
    }
    $delay = match ($user['stage']) {
        'Приветствие' => 20,
        'Запрос' => 10,
        default => 50,
    };
    if ($user_id == 548049679 or $user_id == 246036982 or $user_id == 2037515621) {
        $delay = 0;
    }
    $redis->hmset("veiler_message:$user_id",
        [
            'project' => 'veiler',
            'company_id' => $data['company_id'],
            'connection_id' => $data['event']['connection_id'],
            'contact_id' => $data['event']['contact_id'],
            'chat_id' => $data['event']['chat']['id'],
            'name' => $data['event']['chat']['name'],
            'user_id' => $user_id,
            'text' => $text,
            'TTL' => time() + $delay,
            'prompt_table' => $prompt_table
        ]);

    if ($user['channel'] == 'telegram') {
        $db->delete_alarms(Config::PROJECT_NAME, $user_id);
        $db->create_alarm(Config::PROJECT_NAME, $user_id, time() + Seconds::MINUTES * 30, '30 минут');
        $db->create_alarm(Config::PROJECT_NAME, $user_id, time() + Seconds::HOUR * 3, '3 часа');
    }
    return true;
}

function check_stop($sql, $user_id): bool
{
    $stop = $sql->check_list('veiler', 'stop', $user_id);
    if ($stop) {
        return true;
    }
    return false;
}

function check_utm_source($sql, $user_id, $text): void
{
    $source = $sql->get_var('veiler', 'source', $user_id);
    if (!$source) {
        $sql->check_and_set_var('veiler', 'source', $user_id, $text);
    }
}

function alarm($connection_id, $chat_id, $user_id): void
{
    $db = new MySQL();
    $prompt = $db->get_prompt('veiler__prompt', 'Будильник');
    $rows = $db->get_chat_history('veiler', $user_id);
    $history = get_history($rows);
    $seller = GPT::generate($prompt['system'], $history, 'gpt-4o', Config::GPT_TOKEN);

    $radist = new Radist(Config::RADIST_API_KEY, Config::RADIST_COMPANY_ID);
    $radist->send_message($connection_id, $chat_id, $seller);
}

function get_hystory($rows): array
{
    $history = [];
    foreach ($rows as $row) {
        $history[] = [
            'role' => $row['role'],
            'content' => $row['content'],
        ];
    }

    return $history;
}