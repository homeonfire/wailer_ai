<?php

namespace AI_seller;

use MeekroDB;

class MySQL
{
    public MeekroDB $db;

    public function __construct()
    {
        $config_file = file_get_contents("config.json");
        $config = json_decode($config_file, true);

        [
            'host' => $host,
            'user' => $user,
            'password' => $password,
            'port' => $port,
            'dbname' => $dbname,
            'encoding' => $encoding
        ] = $config['mysql'];
        $this->db = new MeekroDB($host, $user, $password, $dbname, $port, $encoding);
    }

    public function __destruct()
    {
        $this->db->disconnect();
    }

    public function create_log($table_name, $data, $deconstructor, $seller): void
    {
        $this->db->insert($table_name, [
            'contact_id' => $data['contact_id'],
            'chat_id' => $data['chat_id'],
            'name' => $data['name'],
            'user_id' => $data['user_id'],
            'text' => 200,
            'date' => date('Y-m-d H:i:s'),
            'deconstructor' => $deconstructor,
            'seller' => $seller,
        ]);
    }

    public function get_var($project, $name, $user_id)
    {
        $var = $this->db->queryFirstRow("SELECT value FROM vars WHERE project = '$project' AND name = '$name' AND user_id = '$user_id' LIMIT 1");
        if ($var) {
            return $var['value'];
        }
        return null;
    }

    public function get_vars($project, $user_id)
    {
        $vars = $this->db->query("SELECT name, value FROM vars WHERE project = '$project' AND user_id = '$user_id' LIMIT 1");
        if ($vars) {
            return $vars;
        }
        return null;
    }

    public function set_var($project, $name, $user_id, $value)
    {
        return $this->db->insertUpdate('vars',
            [
                'project' => $project,
                'name' => $name,
                'user_id' => $user_id,
                'value' => $value,
                'date' => date('Y-m-d H:i:s')
            ],
        );
    }

    public function check_and_set_var($project, $name, $user_id, $value): void
    {
        if (!$this->get_var($project, $name, $user_id)) {
            $this->set_var($project, $name, $user_id, $value);
        }
    }

    public function check_list($project, $name, $user_id): bool
    {
        $list = $this->db->queryFirstRow("SELECT * FROM lists WHERE project = '$project' AND name = '$name' AND user_id = '$user_id' LIMIT 1");
        if ($list) {
            return true;
        }
        return false;
    }

    public function add_list($project, $name, $user_id): void
    {
        $this->db->insertUpdate('lists', ['project' => $project, 'name' => $name, 'user_id' => $user_id, 'date' => date('Y-m-d H:i:s')]);;
    }

    public function remove_list($project, $name, $user_id): void
    {
        $this->db->delete('lists', ['project' => $project, 'name' => $name, 'user_id' => $user_id]);
    }

    public function get_lists($project, $user_id)
    {
        return $this->db->query("SELECT name FROM lists WHERE project = '$project' AND user_id = '$user_id'");
    }

    public function get_prompt($table_name, $promt_name)
    {
        return $this->db->queryFirstRow("SELECT * FROM $table_name WHERE name = '$promt_name'");
    }

    public function update_promt($table_name, $promt_name, $value)
    {
        return $this->db->update($table_name, ['value' => $value], ['name' => $promt_name]);
    }

    public function get_client($name)
    {
        return $this->db->queryFirstRow("SELECT * FROM clients WHERE name = '$name' LIMIT 1");
    }

    public function add_message(string $project, string $user_id, string $role, string $content, $channel = null): void
    {
        $this->db->insert($project . '__messages', [
            'user_id' => $user_id,
            'role' => $role,
            'content' => $content,
            'created_at' => date('Y-m-d H:i:s'),
            'channel' => $channel,
        ]);
    }

    function get_chat_history(string $project, string $user_id, int $limit = 20, $channel = null): array
    {
        $table_name = $project . '__messages';

        $query = "SELECT _id, role, content
         FROM $table_name
         WHERE user_id = '$user_id'";

        $query .= " ORDER BY _id DESC LIMIT {$limit}";

        $result = $this->db->query($query);

        return array_reverse($result);
    }

    function delete_chat_history(string $project, string $user_id): void
    {
        $table_name = $project . '__messages';
        $this->db->delete($table_name, ['user_id' => $user_id]);
    }

    public function get_user($project, mixed $user_id)
    {
        $table_name = $project . '__users';
        return $this->db->queryFirstRow("SELECT * FROM $table_name WHERE user_id = '$user_id' LIMIT 1");
    }

    public function create_user($project, $data)
    {
        $table_name = $project . '__users';
        return $this->db->insert($table_name, $data);
    }

    public function update_user($project, $user_id, $data): void
    {
        $table_name = $project . '__users';
        $this->db->update($table_name, $data, ['user_id' => $user_id]);
    }

    public function get_mail($project, mixed $name)
    {
        $table_name = $project . '__mails';
        if (is_string($name)) {
            return $this->db->queryFirstRow("SELECT * FROM $table_name WHERE name = '$name' LIMIT 1")['text'];
        }
        elseif (is_int($name)) {
            return $this->db->queryFirstRow("SELECT * FROM $table_name WHERE _id = '$name' LIMIT 1");
        }
        return null;
    }

    public function get_mails(string $project)
    {
        $table_name = $project . '__mails';
        return $this->db->query("SELECT * FROM $table_name");
    }

    public function get_schedule(string $project)
    {
        $table_name = $project . '__mails';
        return $this->db->query("SELECT * FROM $table_name");
    }

    public function add_message_to_schedule(string $project, mixed $user_id, mixed $message_id, int $send_at)
    {
        $table_name = $project . '__schedule';
        $this->db->insert($table_name, [
            'user_id' => $user_id,
            'message_id' => $message_id,
            'send_at' => $send_at,
            'date_time' => date('Y-m-d H:i:s', $send_at),
        ]);
    }

    public function delete_messages_schedule(string $string, $user_id)
    {
        $table_name = $string . '__schedule';
        $this->db->delete($table_name, ['user_id' => $user_id]);
    }

    public function get_message_from_schedule($project, $user_id)
    {
        $table_name = $project . '__schedule';
        $message = $this->db->queryFirstRow("
            SELECT s._id, s.user_id, s.date_time, m.text , m.new_stage
            FROM $table_name s 
            JOIN berik__mails m ON s.message_id = m._id 
            WHERE user_id = '$user_id' 
            ORDER BY send_at ASC LIMIT 1");
        $this->db->delete($table_name, ['_id' => $message['_id']]);
        return $message;
    }

    public function log_error(string $error_type, string $message, ?string $file = null, ?int $line = null, ?string $stack_trace = null, $task_json = null): int
    {
        $insert_data = [
            'error_type' => $error_type,
            'message' => $message,
            'file' => $file,
            'line' => $line,
            'stack_trace' => $stack_trace,
            'task_json' => is_array($task_json) ? json_encode($task_json, JSON_UNESCAPED_UNICODE) : $task_json,
            'created_at' => date('Y-m-d H:i:s'),
        ];

        $this->db->insert('error_logs', $insert_data);
        return $this->db->insertId();
    }

    public function set_time($project, $user_id, $new_time): void
    {
        $this->db->update($project . '__users', ['webinar_time' => $new_time], ['user_id' => $user_id]);
    }

    public function get_messages_to_send(string $project)
    {
        $table_name = $project . '__schedule';
        $send_at = time();
        return $this->db->query("SELECT * FROM $table_name WHERE send_at < '$send_at'");
    }

    public function get_messages_id_to_send(string $project)
    {
        $table_name = $project . '__schedule';
        $send_at = time();
        return $this->db->query("SELECT distinct (message_id) FROM $table_name WHERE send_at < '$send_at'");
    }

    public function delete_message_to_send(string $project, $_id)
    {
        $table_name = $project . '__schedule';
        $this->db->delete($table_name, ['_id' => $_id]);
    }

    public function get_last_usage(string $name)
    {

    }

    public function create_alarm($project, $user_id, $alarm_at, $name)
    {
        $table_name = $project . '__alarms';

        return $this->db->insert($table_name, [
            'user_id' => $user_id,
            'alarm_at' => $alarm_at,
            'name' => $name
        ]);
    }

    public function delete_alarm($project, $user_id, $_id): void
    {
        $table_name = $project . '__alarms';
        $this->db->delete($table_name, ['user_id' => $user_id, '_id' => $_id]);
    }

    public function delete_alarms($project, $user_id): void
    {
        $table_name = $project . '__alarms';
        $this->db->delete($table_name, ['user_id' => $user_id]);
    }

    public function get_alarms($project)
    {
        $table_name = $project . '__alarms';
        $now = time();
        return $this->db->query("SELECT * FROM $table_name WHERE alarm_at < '$now'");
    }

    public function query($query)
    {
        return $this->db->query($query);
    }
}