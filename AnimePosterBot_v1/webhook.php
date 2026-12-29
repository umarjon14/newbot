<?php
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/poster.php';
require_once __DIR__ . '/templates.php';

@mkdir(STORAGE_DIR, 0755, true);
@mkdir(POSTERS_DIR, 0755, true);

try {
    $update = json_decode(file_get_contents('php://input'), true);
    if (!$update) exit('OK');

    if (isset($update['callback_query'])) {
        $cb = $update['callback_query'];
        $chatId = $cb['message']['chat']['id'];
        tgRequest('answerCallbackQuery', array('callback_query_id' => $cb['id']));
        if (strpos($cb['data'], 'template_') === 0) {
            $state = getState($chatId);
            if (!$state || empty($state['image'])) {
                sendText($chatId, 'Avval rasm yuboring: /start');
            } else {
                $template = substr($cb['data'], 9);
                $allowed = array('classic','dark','cyber','manga','fantasy','minimal','vintage','action','magazine');
                if (!in_array($template, $allowed, true)) {
                    sendText($chatId, 'Bu shablon topilmadi. Qaytadan tanlang.');
                } else {
                    $state['template'] = $template;
                    $state['step'] = 'title';
                    setState($chatId, $state);
                    sendText($chatId, '✅ Shablon tanlandi. Posterning asosiy sarlavhasini yuboring.');
                }
            }
        }
        exit('OK');
    }

    if (empty($update['message'])) exit('OK');
    $m = $update['message'];
    $chatId = $m['chat']['id'];
    $text = isset($m['text']) ? trim($m['text']) : '';
    $state = getState($chatId);

    if ($text === '/start' || $text === '/cancel') {
        clearState($chatId);
        sendText($chatId, "🎨 Anime Poster Maker Bot\n\nPoster yaratish uchun anime rasmini yuboring. 9 ta professional shablondan birini tanlashingiz mumkin.\nBekor qilish: /cancel");
        exit('OK');
    }

    if (!empty($m['photo'])) {
        $photos = $m['photo'];
        $photo = end($photos);
        $path = STORAGE_DIR . '/photo_' . $chatId . '_' . time() . '.jpg';
        downloadTelegramPhoto($photo['file_id'], $path);
        $state = array('step' => 'template', 'image' => $path);
        setState($chatId, $state);
        sendText($chatId, 'Rasm qabul qilindi. Poster shablonini tanlang:', getTemplateKeyboard());
        exit('OK');
    }

    if (!$state) {
        sendText($chatId, 'Poster boshlash uchun avval anime rasmini yuboring. /start');
        exit('OK');
    }

    $step = $state['step'];
    $prompts = array(
        'title' => 'Asosiy sarlavhani yuboring.',
        'subtitle' => 'Qo‘shimcha sarlavhani yuboring. Kerak bo‘lmasa - yuboring.',
        'description' => 'Anime haqida qisqa tavsif yuboring.',
        'genres' => 'Janrlarni vergul bilan yozing. Masalan: Drama, Romantika.',
        'year' => 'Chiqqan yilini yozing. Masalan: 2024. Noma’lum bo‘lsa - yuboring.'
    );

    if ($step === 'template') {
        sendText($chatId, 'Shablonni yuqoridagi tugma orqali tanlang.');
        exit('OK');
    }

    $state[$step] = ($text === '-') ? '' : $text;
    $order = array('title', 'subtitle', 'description', 'genres', 'year');
    $index = array_search($step, $order, true);
    if ($index !== false && isset($order[$index + 1])) {
        $next = $order[$index + 1];
        $state['step'] = $next;
        setState($chatId, $state);
        sendText($chatId, $prompts[$next]);
        exit('OK');
    }

    $state['step'] = 'done';
    setState($chatId, $state);
    $out = POSTERS_DIR . '/poster_' . $chatId . '_' . time() . '.png';
    createPoster($state, $out);
    sendPhotoFile($chatId, $out, '✅ Poster tayyor! Yana poster yaratish uchun yangi rasm yuboring.');
    clearState($chatId);
    @unlink($state['image']);
    @unlink($out);
} catch (Exception $e) {
    if (isset($chatId)) sendText($chatId, 'Xatolik: ' . $e->getMessage());
}
echo 'OK';
