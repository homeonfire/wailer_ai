<?php

use AI_seller\CometAPI;
use AI_seller\MySQL;
use AI_seller\Radist;
use Predis\Client;
use Veiler\Config;

date_default_timezone_set('Europe/Moscow');
$redis = new Predis\Client();
$comet = new CometAPI(Config::COMET_TOKEN);

while (true) {
    try {
        $task = $redis->lpop('veiler_queue');
        if (!$task) {
            sleep(2);
            continue;
        }
        $data = json_decode($task, true);

        $db = new MySQL();
        $radist = new Radist(Config::RADIST_API_KEY, Config::RADIST_COMPANY_ID);
        $codes = $db->get_var('veiler', 'codes', $data['contact_id']);

        $prompt = $db->get_prompt($data['prompt_table'], 'Деконструктор');

        $vars = [
            'user_message' => $data['text'],
            'date' => date('d.m.Y H:i:s'),
            'codes' => $codes,
            'user_id' => $data['user_id'],
        ];
        $user_prompt = simple_template($prompt['user'], $vars);
        if ($data['text'] != '') {
            $db->add_message('veiler', $data['user_id'], 'user', $data['text']);
        }
        $rows = $db->get_chat_history('veiler', $data['user_id']);
        $history = get_history($rows);
        try {
            $deconstruct = GPT::generate($prompt['system'], $history, 'gpt-4o', Config::GPT_TOKEN);
        } catch (Throwable $e) {
            back_to_queue($task, $redis);
            continue;
        }
        if (!$deconstruct) {
            back_to_queue($data, $redis);
        }

        $deconstruct = trim(str_replace('`', '', $deconstruct));
        $deconstruct = trim(str_replace('\n', '', $deconstruct));
        $deconstruct = trim(str_replace('\"', '"', $deconstruct));
        $deconstruct = trim(str_replace('json', '', $deconstruct));

        if (!json_validate($deconstruct)){
//            $deconstruct = GPT::generate($prompt['system'], $history, 'gpt-4o', Config::GPT_TOKEN);
            $deconstruct = $comet->generate($prompt['system'], $history, 'gpt-5');
            $deconstruct = trim(str_replace('`', '', $deconstruct));
            $deconstruct = trim(str_replace('\n', '', $deconstruct));
            $deconstruct = trim(str_replace('\"', '"', $deconstruct));
            $deconstruct = trim(str_replace('json', '', $deconstruct));
        }

        $deconstruct_data = json_decode($deconstruct, true);
        if ($data['user_id'] == 246036982 or $data['user_id'] == 548049679) {
            $radist->send_message($data['connection_id'], $data['chat_id'], $deconstruct);
        }
        if ($deconstruct_data['Дата рождения'] and !$codes) {
            $codes = get_numerology_codes($deconstruct_data['Дата рождения'], $deconstruct_data['Запрос клиента']);
            $db->set_var('veiler', 'codes', $data['contact_id'], $codes);
        }

        $prompt_name = $deconstruct_data['Этап'];
        $prompt = $db->get_prompt($data['prompt_table'], $prompt_name);

        $source = $db->get_var('veiler', 'source', $data['contact_id']);
        $vars = [
            'user_message' => $data['text'],
            'date' => date('d.m.Y H:i:s'),
            'stage' => $deconstruct_data['Этап'],
            'source' => $source,
            'user_id' => $data['user_id'],
        ];
        $user_prompt = simple_template($prompt['user'], $vars);

        $code_info = '';
        if ($codes) {
            $codes_array = codes_to_array($codes);
            $stage = $deconstruct_data['Этап'] ?? '';
            if (str_contains($stage, 'Характер') or
                str_contains($stage, 'Задача') or
                $stage == 'Потенциал' or
                $stage == 'Отношения' or
                $stage == 'Предназначение' or
                $stage == 'Деньги') {

                if (str_contains($stage, 'Задача')) {
                    $stage = 'Задача';
                }
                if (str_contains($stage, 'Характер')) {
                    $stage = 'Характер';
                }

                $code_id = $codes_array[$stage] ?? '';
                $code_info = $db->db->queryFirstRow("SELECT * FROM veiler__about WHERE code_name = '$stage' AND code_id = '$code_id'")['value'];
            }
        }

        switch ($deconstruct_data['Этап']) {
            case "Приветствие":
                $db->add_list('veiler', 'Приветствие', $data['user_id']);
                break;
            case "Запрос":
                $db->add_list('veiler', 'Запрос', $data['user_id']);
                break;
            case "Характер положительный":
                $db->add_list('veiler', 'Характер', $data['user_id']);
                break;
            case "Задача положительная":
                $db->add_list('veiler', 'Задача', $data['user_id']);
                break;
            case "Потенциал":
                $db->add_list('veiler', 'Потенциал', $data['user_id']);
                break;
            case "Основной":
                $db->add_list('veiler', 'Основной', $data['user_id']);
                break;
            case "Продажа":
            case "Продажа_1":
                $db->add_list('veiler', 'Продажа', $data['user_id']);
                break;
            case "Отработка возражений":
                $db->add_list('veiler', 'Возражения', $data['user_id']);
                break;
            case "Бесплатник":
                $db->add_list('veiler', 'Бесплатник', $data['user_id']);
                break;
            case "Отказник":
                $db->add_list('veiler', 'Отказник', $data['user_id']);
                break;
        }
        $db->update_user(Config::PROJECT_NAME, $data['user_id'], ['stage' => $deconstruct_data['Этап']]);

        if ($data['prompt_table'] == 'veiler__closer_prompt'){
            $model = 'chatgpt-4o-latest';
        }
        else {
            $model = 'gpt-4o';
        }

        try {
            $seller = GPT::generate($prompt['system'] . "

            Обязательная дополнительная информация на которую нужно опираться если она есть: $code_info",
                $history, $model, Config::GPT_TOKEN);
        } catch (Throwable $e) {
            back_to_queue($task, $redis);
            continue;
        }

        if (!$seller) {
            back_to_queue($task, $redis);
        }

        $seller = simple_template($seller, $vars);

        $db->add_message('veiler', $data['user_id'], 'assistant', $seller);

        if ($deconstruct_data['Этап'] == 'Продажа_1') {
            $messages = split_text_by_paragraphs($seller);
            foreach ($messages as $message) {
                $radist->send_message($data['connection_id'], $data['chat_id'], $message);
            }
            continue;
        }

        $radist->send_message($data['connection_id'], $data['chat_id'], $seller);

        if (str_contains($seller, 'к негативным сторонам.') or str_contains($seller, 'задача не выполнена.')) {
            $user_id = $data['user_id'];
            $redis->hmset("veiler_message:$user_id",
                [
                    'project' => 'veiler',
                    'company_id' => $data['company_id'],
                    'connection_id' => $data['connection_id'],
                    'contact_id' => $data['contact_id'],
                    'chat_id' => $data['chat_id'],
                    'name' => $data['name'],
                    'user_id' => $data['user_id'],
                    'text' => '',
                    'TTL' => time() + 50,
                    'prompt_table' => $data['prompt_table']
                ]);
        }

        unset($db);
    } catch (\Exception $e) {
    }
}

function calculate_22(int $num): int
{
    while ($num > 22) {
        $num -= 22;
    }
    return $num;
}

function reduce_to_single(int $num): int
{
    while ($num >= 10) {
        $digits = str_split((string)$num);
        $sum = 0;
        foreach ($digits as $d) {
            $sum += (int)$d;
        }
        $num = $sum;
    }
    return $num;
}

function get_numerology_codes(string $date_str, ?string $zapros = null): string
{
    // Проверка формата
    if (!preg_match('/^(\d{1,2})\.(\d{1,2})\.(\d{4})$/', $date_str, $m)) {
        throw new InvalidArgumentException('Неверный формат даты. Ожидается dd.mm.yyyy');
    }

    $day = (int)$m[1];
    $month = (int)$m[2];
    $year = (int)$m[3];

    // Возраст
    $birth = DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('%04d-%02d-%02d', $year, $month, $day));
    if ($birth === false) {
        throw new InvalidArgumentException('Не удалось разобрать дату рождения');
    }
    $today = new DateTimeImmutable('today');
    $age = (int)$birth->diff($today)->y;

    // Код 1: день по правилу 22
    $code_1 = calculate_22($day);
    // Код 2: месяц
    $code_2 = $month;
    // Код 3: сумма цифр года по правилу 22, если возраст ≥ 45
    $sum_year_digits = array_sum(str_split((string)$year));
    $code_3 = ($age >= 45) ? calculate_22($sum_year_digits) : null;
    // Код 4: (code_1 + code_2) по правилу 22
    $code_4 = calculate_22($code_1 + $code_2);

    // Новый код relation: день, сведённый в однозначное
    $code_relation = reduce_to_single($day);

    // Новый код money: день + месяц + 3 по правилу 22
    $code_money = calculate_22($day + $month + 3);

    // Новый код purpose: reducedDay + month + sumYearDigits → сведение к однозначному
    $purpose_sum = $code_relation + $month + $sum_year_digits;
    $code_purpose = reduce_to_single($purpose_sum);

    return "Характер: $code_1
Задача: $code_2
Потенциал: $code_4
Запрос: $zapros
Отношения: $code_relation
Деньги: $code_money
Предназначение: $code_purpose
Возраст: $age";
}

function codes_to_array($codes)
{
    $data = [];
    foreach (preg_split('/\R/u', $codes) as $line) {
        if (preg_match('/^(.+?):\s*(.+)$/u', $line, $matches)) {
            $data[trim($matches[1])] = trim($matches[2]);
        }
    }

    return $data;
}

function split_text_by_paragraphs($string)
{
    // Убираем пробелы в начале и конце
    $string = trim($string);

    // Разбиваем по двойному переносу строки (один абзац = блок текста)
    $paragraphs = preg_split("/\n\s*\n/", $string);

    // Чистим от пустых абзацев
    $paragraphs = array_filter($paragraphs, fn($p) => trim($p) !== '');

    // Разбиваем массив на части по 2
    $chunks = array_chunk($paragraphs, 2);

    // Склеиваем каждый кусок обратно в строку
    return array_map(fn($chunk) => implode("\n\n", $chunk), $chunks);
}

function back_to_queue($task, Client $redis)
{
    if (!isset($task['retry'])) {
        $task['retry'] = 1;
    }
    else {
        $task['retry']++;
    }

    $delay = \AI_seller\Config::RETRY_MAP[$task['retry']];
    if (!$delay) {
        throw new Exception('Ошибка обработки задачи 8 раз подряд', '555');
    }
    $task['TTL'] = time() + $delay;

    $user_id = $task['user_id'];
    $redis->rpush("veiler_queue:$user_id", $task);
}