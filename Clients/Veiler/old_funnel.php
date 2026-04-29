<?php

//"Старая воронка", которая изначально работала только в ТГ с другими промптами. Перестали платить за Radist,
// поэтому пришлось переделать на обычном ТГ

use AI_seller\CometAPI;
use AI_seller\MySQL;
use Veiler\Config;
use TelegramBot\Api\Client;
use TelegramBot\Api\Types\Message;
use TelegramBot\Api\Types\Update;

header("HTTP/1.1 200 OK");

http_response_code(200);
echo "OK";

try {
    $bot = new Client('8371390822:AAGK0lTx9b9a4zqkyUfsB0IjS1XA9uR52PY');
    $db = new MySQL();
    $comet = new CometAPI(Config::COMET_TOKEN);

    //Handle /start command
    $bot->command('start', function (Message $message) use ($bot, $db) {
        $message_text = 'Привет';

    });

    //Handle /next command
    $bot->command('next', function (Message $message) use ($bot, $db, $comet) {
    });

    //Handle regular messages
    $bot->on(function (Update $update) use ($bot, $db, $comet) {
        $data = json_decode(file_get_contents('php://input'), true);

        $user_id = $data['message']['from']['id'];
        $message_text = $data['message']['text'] ?? '';

        $user = $db->get_user(Config::PROJECT_NAME, $user_id);

        if (strtolower($message_text) == 'сброс') {
            $db->delete_chat_history(Config::PROJECT_NAME, $user_id);
            $message_text = 'Привет';
        }

        $codes = $db->get_var('veiler', 'codes', $user_id);

        $prompt = $db->get_prompt('veiler__prompt_old', 'Деконструктор');

        $vars = [
            'user_message' => $message_text,
            'date' => date('d.m.Y H:i:s'),
            'codes' => $codes,
            'user_id' => $user_id,
        ];
        $user_prompt = simple_template($prompt['user'], $vars);

        if ($message_text != '') {
            $db->add_message('veiler', $user_id, 'user', $user_prompt);
        }
        $rows = $db->get_chat_history('veiler', $user_id);
        $history = get_history($rows);
        try {
            $deconstruct = $comet->generate($prompt['system'], $history, 'gpt-4.1', 0.3);
        } catch (Throwable $e) {
            exit();
        }

        $deconstruct = trim(str_replace('`', '', $deconstruct));
        $deconstruct = trim(str_replace('\n', '', $deconstruct));
        $deconstruct = trim(str_replace('\"', '"', $deconstruct));
        $deconstruct = trim(str_replace('json', '', $deconstruct));

        if (!json_validate($deconstruct)){
            $deconstruct = $comet->generate($prompt['system'], $history, 'gpt-4.1', 0.3);
            $deconstruct = trim(str_replace('`', '', $deconstruct));
            $deconstruct = trim(str_replace('\n', '', $deconstruct));
            $deconstruct = trim(str_replace('\"', '"', $deconstruct));
            $deconstruct = trim(str_replace('json', '', $deconstruct));
        }


        $lines = explode("\n", trim($deconstruct));
        $deconstruct_data = [];

        foreach ($lines as $line) {
            // Разделяем строку по первому двоеточию
            if (str_contains($line, ':')) {
                [$key, $value] = explode(':', $line, 2);
                $deconstruct_data[trim($key)] = trim($value);
            }
        }

//        $deconstruct_data = json_decode($deconstruct, true);
        if ($deconstruct_data['Дата рождения'] and !$codes) {
            $codes = get_numerology_codes($deconstruct_data['Дата рождения'], $deconstruct_data['Запрос клиента']);
            $db->set_var('veiler', 'codes', $user_id, $codes);
        }

        $prompt_name = $deconstruct_data['Этап'];
        $prompt = $db->get_prompt('veiler__prompt_old', $prompt_name);

        $source = $db->get_var('veiler', 'source', $user_id);
        $vars = [
            'user_message' => $message_text,
            'date' => date('d.m.Y H:i:s'),
            'stage' => $deconstruct_data['Этап'],
            'utm' => $source,
            'user_id' => $user_id,
        ];
//        $user_prompt = simple_template($prompt['user'], $vars);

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

        $db->update_user(Config::PROJECT_NAME, $user_id, ['stage' => $deconstruct_data['Этап']]);

        try {
//            $seller = GPT::generate($prompt['system'] . "
//
//            Обязательная дополнительная информация на которую нужно опираться если она есть: $code_info",
//                $history, $model, Config::GPT_TOKEN);
            $seller = $comet->generate($prompt['system'] . "
    
            Обязательная дополнительная информация на которую нужно опираться если она есть: $code_info",
                $history, 'chatgpt-4o-latest', 0.3);
        } catch (Throwable $e) {
            exit();
        }

        $seller = simple_template($seller, $vars);

        $db->add_message('veiler', $user_id, 'assistant', $seller);

        $bot->sendMessage($user_id, $seller);

        unset($db);

        return true;
    }, function ($update) {
        return true;
    });

    $bot->run();

} catch (\TelegramBot\Api\Exception $e) {
} catch (Exception $e) {
}

function check_stop($sql, $user_id): bool
{
    $stop = $sql->check_list('nutrition', 'stop', $user_id);
    if ($stop) {
        return true;
    }
    return false;
}

function check_utm_source($sql, $user_id, $text): void
{
    $source = $sql->get_var('nutrition', 'source', $user_id);
    if (!$source) {
        $sql->check_and_set_var('nutrition', 'source', $user_id, $text);
    }
}

function get_add_user_info($user)
{
    $result = "\n\nДополнительная информация о текущем положении клиента в воронке: " . $user['stage'];
    $result .= "\n\nВыбранное время вебинара: " . $user['webinar_time'];

    return $result;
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