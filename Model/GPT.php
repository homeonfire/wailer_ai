<?php

namespace AI_seller;
use OpenAI;

class GPT
{
    public static function generate($system_prompt, $history, $model, $token, $temperature = 1, $logit_bias = null)
    {
        $client = OpenAI::client($token);

        $messages = [['role' => 'system', 'content' => $system_prompt]];
        foreach ($history as $message) {
            $messages[] = $message; // Предполагается, что $message — это ['role' => ..., 'content' => ...]
        }

        $param = [
            'model' => $model,
            'messages' => $messages,
            'temperature' => $temperature,
        ];
        if ($logit_bias) {
            $param['logit_bias'] = $logit_bias;
        }

        $result = $client->chat()->create($param);

        return $result->choices[0]->message->content;
    }
}