<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public contact channels
    |--------------------------------------------------------------------------
    */

    'whatsapp_number' => env('CONTACT_WHATSAPP_NUMBER', '994559514715'),

    'telegram_username' => env('CONTACT_TELEGRAM_USERNAME', 'FirdausParfums_bot'),

    /*
    |--------------------------------------------------------------------------
    | Automatic admin notifications (optional)
    |--------------------------------------------------------------------------
    |
    | Telegram: create a bot via @BotFather, send /start to it from your
    | account, then set TELEGRAM_ADMIN_CHAT_ID to the chat id you receive.
    |
    | WhatsApp: register at https://www.callmebot.com/blog/free-api-whatsapp-messages/
    | and set CALLMEBOT_WHATSAPP_API_KEY after activating your number.
    |
    */

    'telegram_bot_token' => env('TELEGRAM_BOT_TOKEN'),

    'telegram_admin_chat_id' => env('TELEGRAM_ADMIN_CHAT_ID'),

    'whatsapp_callmebot_api_key' => env('CALLMEBOT_WHATSAPP_API_KEY'),

];
