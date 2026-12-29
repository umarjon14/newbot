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
                $allowed = array('classic','dark','cyber','manga','fantasy','minimal','vintage','action','magazine','cinematic','editorial','aurora','midnight');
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
        if (strpos($cb['data'], 'wm_') === 0) {
            $action = substr($cb['data'], 3);
            $s = getWatermarkSettings($chatId);
            if ($action === 'toggle') setWatermarkSettings($chatId, array('enabled' => !$s['enabled']));
            if ($action === 'style') {
                $next = $s['style'] === 'diagonal' ? 'corner' : ($s['style'] === 'corner' ? 'bottom' : 'diagonal');
                setWatermarkSettings($chatId, array('style' => $next));
            }
            if ($action === 'position') {
                $next = $s['position'] === 'center' ? 'top' : ($s['position'] === 'top' ? 'bottom' : 'center');
                setWatermarkSettings($chatId, array('position' => $next));
            }
            if ($action === 'opacity') {
                $next = (int)$s['opacity'] >= 50 ? 18 : (int)$s['opacity'] + 10;
                setWatermarkSettings($chatId, array('opacity' => $next));
            }
            if ($action === 'text') {
                $state = getState($chatId);
                if (!is_array($state)) $state = array();
                $state['step'] = 'watermark_text';
                setState($chatId, $state);
                sendText($chatId, 'Suv belgisi matnini yuboring (masalan: @kanal yoki DARKMORA):');
                exit('OK');
            }
            if ($action === 'done') {
                clearState($chatId);
                sendText($chatId, '✅ Suv belgisi sozlamalari saqlandi. Poster yaratish uchun yangi rasm yuboring.');
                exit('OK');
            }
            tgRequest('editMessageReplyMarkup', array(
                'chat_id' => $chatId,
                'message_id' => $cb['message']['message_id'],
                'reply_markup' => json_encode(getWatermarkKeyboard($chatId), JSON_UNESCAPED_UNICODE)
            ));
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
        sendText($chatId, "🎨 Anime Poster Maker Bot\n\nPoster yaratish uchun rasm yoki sticker yuboring. 13 ta professional shablondan birini tanlang.\nSuv belgisi: /watermark\nBekor qilish: /cancel");
        exit('OK');
    }

    if ($text === '/watermark') {
        clearState($chatId);
        sendText($chatId, '💧 Poster suv belgisi sozlamalari:', getWatermarkKeyboard($chatId));
        exit('OK');
    }

    if ($state && isset($state['step']) && $state['step'] === 'watermark_text') {
        if ($text !== '') {
            setWatermarkSettings($chatId, array('text' => substr($text, 0, 80), 'enabled' => true));
            clearState($chatId);
            sendText($chatId, '✅ Suv belgisi matni saqlandi.', getWatermarkKeyboard($chatId));
        } else {
            sendText($chatId, 'Suv belgisi matnini oddiy xabar sifatida yuboring.');
        }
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

    if (!empty($m['sticker'])) {
        $sticker = $m['sticker'];
        $fileId = $sticker['file_id'];
        if (!empty($sticker['is_animated']) || !empty($sticker['is_video'])) {
            if (!empty($sticker['thumbnail']['file_id'])) {
                $fileId = $sticker['thumbnail']['file_id'];
            } elseif (!empty($sticker['thumb']['file_id'])) {
                $fileId = $sticker['thumb']['file_id'];
            }
        }
        $path = STORAGE_DIR . '/sticker_' . $chatId . '_' . time() . '.webp';
        downloadTelegramPhoto($fileId, $path);
        $state = array('step' => 'template', 'image' => $path);
        setState($chatId, $state);
        sendText($chatId, 'Sticker qabul qilindi. Poster shablonini tanlang:', getTemplateKeyboard());
        exit('OK');
    }

    if (!empty($m['document']) && !empty($m['document']['mime_type'])) {
        $mime = strtolower($m['document']['mime_type']);
        if (strpos($mime, 'image/') === 0) {
            $extension = $mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg');
            $path = STORAGE_DIR . '/document_' . $chatId . '_' . time() . '.' . $extension;
            downloadTelegramPhoto($m['document']['file_id'], $path);
            $state = array('step' => 'template', 'image' => $path);
            setState($chatId, $state);
            sendText($chatId, 'Rasm fayli qabul qilindi. Poster shablonini tanlang:', getTemplateKeyboard());
            exit('OK');
        }
    }

    if ($text === '/post') {
        sendText($chatId, 'Avval rasm yoki sticker yuboring.');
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
    $state['watermark'] = getWatermarkSettings($chatId);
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
