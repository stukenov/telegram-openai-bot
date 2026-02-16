# Telegram OpenAI Bot

A simple Telegram bot that integrates with OpenAI's GPT models to provide intelligent conversational responses via webhook.

## Features

- Webhook-based Telegram bot integration
- OpenAI GPT-4o integration via Responses API
- Secure webhook verification
- Typing indicator for better UX
- Comprehensive error logging
- Fallback response handling for different API formats

## Tech Stack

- **Language**: PHP 7.4+
- **APIs**:
  - Telegram Bot API
  - OpenAI Responses API
- **Dependencies**: cURL extension

## Setup

### Prerequisites

- PHP 7.4 or higher with cURL extension
- Telegram Bot Token (from [@BotFather](https://t.me/botfather))
- OpenAI API Key
- Web server with HTTPS support (required for Telegram webhooks)

### Installation

1. Clone the repository:
```bash
git clone https://github.com/stukenov/telegram-openai-bot.git
cd telegram-openai-bot
```

2. Copy the example environment file and configure it:
```bash
cp .env.example .env
```

3. Edit `.env` and add your credentials:
```env
TELEGRAM_BOT_TOKEN=your_telegram_bot_token
TELEGRAM_WEBHOOK_SECRET=your_random_secret_string
OPENAI_API_KEY=your_openai_api_key
```

4. Load environment variables in your server configuration or use a library like `vlucas/phpdotenv`.

5. Set up the Telegram webhook:
```bash
curl -X POST "https://api.telegram.org/bot<YOUR_BOT_TOKEN>/setWebhook" \
  -H "Content-Type: application/json" \
  -d '{
    "url": "https://yourdomain.com/path/to/SakenGPT_bot/index.php",
    "secret_token": "your_webhook_secret"
  }'
```

## Configuration

The bot configuration is managed through environment variables loaded via `config.php`:

- `TELEGRAM_BOT_TOKEN`: Your Telegram bot token
- `TELEGRAM_WEBHOOK_SECRET`: Secret token for webhook verification
- `OPENAI_API_KEY`: Your OpenAI API key

## Usage

Once configured, simply send messages to your Telegram bot. The bot will:
1. Receive the message via webhook
2. Show a typing indicator
3. Send the message to OpenAI GPT-4o
4. Return the AI response to the user

## Project Structure

```
.
├── SakenGPT_bot/
│   ├── index.php      # Main bot webhook handler
│   └── config.php     # Configuration loader
├── .env.example       # Example environment variables
├── .gitignore        # Git ignore rules
├── LICENSE           # MIT License
└── README.md         # This file
```

## Error Handling

The bot includes comprehensive error handling:
- Webhook verification failures
- Missing message or chat ID
- OpenAI API errors
- Telegram API errors

All errors are logged to `bot_log.txt` with timestamps.

## Security

- Webhook requests are verified using secret tokens
- API keys are stored in environment variables
- All external API calls use HTTPS
- Input validation for Telegram updates

## License

MIT License - see [LICENSE](LICENSE) file for details.

## Author

Saken Tukenov

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.
