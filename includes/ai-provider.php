<?php

function ai_completion(array $messages, float $temperature = 0.4, int $maxTokens = 1200, int $timeout = 50): string {
    if (!AI_API_KEY) throw new RuntimeException('AI is not configured yet. Add AI_API_KEY to the server environment configuration.');
    $ch = curl_init(AI_API_URL);
    if ($ch === false) throw new RuntimeException('AI service connection failed. Please try again later.');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . AI_API_KEY,
        ],
        CURLOPT_POSTFIELDS => json_encode([
            'model' => AI_MODEL,
            'messages' => $messages,
            'temperature' => $temperature,
            'max_tokens' => $maxTokens,
        ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
        CURLOPT_TIMEOUT => $timeout,
    ]);
    $response = curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);
    if ($response === false) {
        error_log('SkillSphere AI request failed: ' . $curlError);
        throw new RuntimeException('AI service connection failed. Please try again later.');
    }
    if ($status < 200 || $status >= 300) {
        error_log('SkillSphere AI provider returned HTTP ' . $status);
        throw new RuntimeException('AI provider returned an error. Check server configuration and provider usage.');
    }
    $data = json_decode($response, true);
    $answer = is_array($data) ? ($data['choices'][0]['message']['content'] ?? null) : null;
    if (!is_string($answer) || trim($answer) === '') {
        error_log('SkillSphere AI provider returned an invalid response.');
        throw new RuntimeException('AI returned an empty or invalid response. Please try again.');
    }
    return trim($answer);
}
