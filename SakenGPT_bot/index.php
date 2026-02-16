<?php
// Load configuration
$config = require __DIR__ . '/config.php';

$tgToken   = $config['telegram_token'];
$openaiKey = $config['openai_key'];
$secret    = $config['webhook_secret'];

// ---------- Верификация Telegram вебхука ----------
if (!hash_equals($secret, $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '')) {
    logToFile("Webhook verification failed.");
    http_response_code(403);
    exit('forbidden');
}

// ---------- Читаем апдейт ----------
$input  = file_get_contents('php://input');
$update = json_decode($input, true);
$msg    = $update['message']['text'] ?? null;
$chatId = $update['message']['chat']['id'] ?? null;

if (!$msg || !$chatId) { 
    logToFile("No message or chat ID found.");
    http_response_code(200); 
    exit('ok'); 
}

// Show typing indicator for better UX
tg('sendChatAction', ['chat_id' => $chatId, 'action' => 'typing']);

// Request to OpenAI Responses API
$payload = [
  "model" => "gpt-4o",
  "input" => [
    ["role" => "system", "content" => "You are a helpful assistant."],
    ["role" => "user",   "content" => $msg],
  ],
  "max_output_tokens" => 800,
];

[$ok, $answer] = openai_responses($openaiKey, $payload);

if (!$ok) {
    logToFile("Failed to get a response from OpenAI.");
}

// Send response to user
tg('sendMessage', [
  "chat_id" => $chatId,
  "text"    => $answer ?: "Sorry, could not get a response. Please try again.",
  "parse_mode" => "HTML"
]);

http_response_code(200);
echo 'ok';

// ===================== helpers =====================

function openai_responses(string $key, array $payload): array {
  $ch = curl_init("https://api.openai.com/v1/responses");
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_HTTPHEADER => [
      "Authorization: Bearer {$key}",
      "Content-Type: application/json",
    ],
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
    CURLOPT_TIMEOUT => 20,
  ]);
  $raw  = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  $err  = curl_error($ch);
  curl_close($ch);

  if ($code !== 200 || !$raw) {
    error_log("OpenAI error: HTTP {$code} {$err} RAW={$raw}");
    logToFile("OpenAI error: HTTP {$code} {$err} RAW={$raw}");
    return [false, null];
  }

  $data = json_decode($raw, true);

  // Normal path: Responses API provides convenient output_text field
  if (isset($data['output_text']) && is_string($data['output_text'])) {
    return [true, trim($data['output_text'])];
  }

  // Fallback path: collect text from output[*].content[*].text array
  if (isset($data['output']) && is_array($data['output'])) {
    $buf = '';
    foreach ($data['output'] as $item) {
      if (!isset($item['content']) || !is_array($item['content'])) continue;
      foreach ($item['content'] as $part) {
        if (($part['type'] ?? null) === 'output_text' && isset($part['text'])) {
          $buf .= $part['text'];
        } elseif (isset($part['text'])) {
          $buf .= $part['text'];
        }
      }
    }
    if ($buf !== '') return [true, trim($buf)];
  }

  // Final fallback: chat.completions format (for proxy/compatibility layers)
  if (isset($data['choices'][0]['message']['content'])) {
    return [true, trim($data['choices'][0]['message']['content'])];
  }

  return [false, null];
}

function tg(string $method, array $params) {
  global $tgToken;
  $url = "https://api.telegram.org/bot{$tgToken}/{$method}";
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_HTTPHEADER => ["Content-Type: application/json"],
    CURLOPT_POSTFIELDS => json_encode($params, JSON_UNESCAPED_UNICODE),
    CURLOPT_TIMEOUT => 10,
  ]);
  $raw = curl_exec($ch);
  $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
  curl_close($ch);
  if ($code !== 200) {
    error_log("Telegram {$method} error {$code}: {$raw}");
    logToFile("Telegram {$method} error {$code}: {$raw}");
  }
}

function logToFile($message) {
  global $config;
  $logFile = $config['log_file'] ?? __DIR__ . '/bot_log.txt';
  $timestamp = date('Y-m-d H:i:s');
  file_put_contents($logFile, "[{$timestamp}] {$message}\n", FILE_APPEND);
}
