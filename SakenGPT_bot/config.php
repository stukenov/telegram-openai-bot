<?php
// Configuration file - load from environment variables
return [
    'telegram_token' => getenv('TELEGRAM_BOT_TOKEN') ?: '',
    'openai_key' => getenv('OPENAI_API_KEY') ?: '',
    'webhook_secret' => getenv('TELEGRAM_WEBHOOK_SECRET') ?: '',
    'log_file' => __DIR__ . '/bot_log.txt',
];
