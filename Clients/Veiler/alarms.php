<?php

//На каждое обращение пользователя создавали "будильник". Если пользователь перестал общаться с ботом "будили его"
// заранее написанным сообщением. Отключили по просьбе заказчика

//use AI_seller\MySQL;
//use AI_seller\Radist;
//use Veiler\Config;
//
//$db = new MySQL();
//$radist = new Radist(Config::RADIST_API_KEY, Config::RADIST_COMPANY_ID);
//
//$alarms = $db->get_alarms(Config::PROJECT_NAME);
//foreach ($alarms as $alarm) {
//    $user = $db->get_user(Config::PROJECT_NAME, $alarm['user_id']);
//    if (!isset(Config::ALARMS[$user['stage']][$alarm['name']])){
//        $db->delete_alarm(Config::PROJECT_NAME, $alarm['user_id'], $alarm['_id']);
//        continue;
//    }
//    $radist->send_message($user['connection_id'], $user['chat_id'], Config::ALARMS[$user['stage']][$alarm['name']]);
//    $db->delete_alarm(Config::PROJECT_NAME, $alarm['user_id'], $alarm['_id']);
//}