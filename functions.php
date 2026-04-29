<?php

function simple_template(string $template, array $vars): string {
    $placeholders = [];
    foreach ($vars as $key => $value) {
        $placeholders['$' . $key] = $value;
    }

    return strtr($template, $placeholders);
}

function get_history($rows): array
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