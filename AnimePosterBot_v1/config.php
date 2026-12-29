<?php
// Bot tokenini BotFather bergan token bilan almashtiring.
define('BOT_TOKEN', getenv('BOT_TOKEN') ?: '');
define('API_URL', 'https://api.telegram.org/bot' . BOT_TOKEN . '/');
define('BOT_DIR', __DIR__);
define('STORAGE_DIR', BOT_DIR . '/storage');
define('POSTERS_DIR', STORAGE_DIR . '/posters');
define('STATE_FILE', STORAGE_DIR . '/states.json');
define('WATERMARK_FILE', STORAGE_DIR . '/watermarks.json');
define('FONT_REGULAR', BOT_DIR . '/fonts/DejaVuSans.ttf');
define('FONT_BOLD', BOT_DIR . '/fonts/DejaVuSans-Bold.ttf');
