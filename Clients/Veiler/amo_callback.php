<?php

//Коллбек от AmoCRM для остановки пользователя и добавление в блок. Чтобы и менеджер и нейронка не общались
// одновременно

use AI_seller\AMOcrm;
use AI_seller\MySQL;
use Veiler\Config;

$sql = new MySQL();
$amo = new AMOcrm(Config::AMO_DOMAIN, Config::AMO_LONG_LIVE_TOKEN);

foreach ($_REQUEST['leads']['update'] as $lead) {
    foreach ($lead['custom_fields'] as $field) {
        if ($field['name'] == 'Стоп') {
            $stop = $field['values'][0]['value'];
        }
    }

    if ($stop) {
        $links = $amo->get_links($lead['id']);
        foreach ($links as $link) {
            if ($link->getToEntityType() == 'contacts') {
                $contact = $amo->get_contact_by_id($link->getToEntityId())->toArray();
                foreach ($contact['custom_fields_values'] as $field) {
                    if ($field['field_code'] == 'RADIST_TELEGRAM_USER_ID') {
                        $user_id = $field['values'][0]['value'];
                    }
                    else if ($field['field_code'] == 'PHONE') {
                        $user_id = str_replace('+', '', $field['values'][0]['value']) . '@c.us';
                    }
                }
            }
        }

        if ($user_id) {
            $sql->add_list('veiler', 'stop', $user_id);
        }
    }
}