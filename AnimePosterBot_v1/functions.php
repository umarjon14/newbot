<?php
require_once __DIR__ . '/config.php';

function tgRequest($method, $params = array()) {
    $ch = curl_init(API_URL . $method);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $params,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 90
    ));
    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new Exception('Telegram API: ' . $error);
    }
    curl_close($ch);
    $data = json_decode($response, true);
    if (!is_array($data) || empty($data['ok'])) {
        throw new Exception('Telegram API javobi xato: ' . $response);
    }
    return $data['result'];
}

function sendText($chatId, $text, $keyboard = null) {
    $params = array('chat_id' => $chatId, 'text' => $text);
    if ($keyboard) {
        $params['reply_markup'] = json_encode($keyboard, JSON_UNESCAPED_UNICODE);
    }
    return tgRequest('sendMessage', $params);
}

function sendPhotoFile($chatId, $path, $caption = '') {
    return tgRequest('sendPhoto', array(
        'chat_id' => $chatId,
        'photo' => new CURLFile($path, 'image/png', basename($path)),
        'caption' => $caption
    ));
}

function loadStates() {
    if (!file_exists(STATE_FILE)) return array();
    $raw = file_get_contents(STATE_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : array();
}

function saveStates($states) {
    file_put_contents(STATE_FILE, json_encode($states, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

function setState($chatId, $state) {
    $states = loadStates();
    $states[(string)$chatId] = $state;
    saveStates($states);
}

function getState($chatId) {
    $states = loadStates();
    return isset($states[(string)$chatId]) ? $states[(string)$chatId] : null;
}

function clearState($chatId) {
    $states = loadStates();
    unset($states[(string)$chatId]);
    saveStates($states);
}

function loadWatermarks() {
    if (!file_exists(WATERMARK_FILE)) return array();
    $raw = file_get_contents(WATERMARK_FILE);
    $data = json_decode($raw, true);
    return is_array($data) ? $data : array();
}

function saveWatermarks($settings) {
    file_put_contents(WATERMARK_FILE, json_encode($settings, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
}

function getWatermarkSettings($chatId) {
    $settings = loadWatermarks();
    $defaults = array(
        'enabled' => false,
        'text' => 'DARKMORA',
        'style' => 'diagonal',
        'position' => 'center',
        'opacity' => 28
    );
    $saved = isset($settings[(string)$chatId]) && is_array($settings[(string)$chatId])
        ? $settings[(string)$chatId]
        : array();
    return array_merge($defaults, $saved);
}

function setWatermarkSettings($chatId, $values) {
    $settings = loadWatermarks();
    $settings[(string)$chatId] = array_merge(getWatermarkSettings($chatId), $values);
    saveWatermarks($settings);
}

function getWatermarkKeyboard($chatId) {
    $s = getWatermarkSettings($chatId);
    $status = $s['enabled'] ? '✅ Yoniq' : '⭕️ O‘chiq';
    $style = $s['style'] === 'diagonal' ? 'Diagonal' : ($s['style'] === 'corner' ? 'Burchak' : 'Past');
    $position = ucfirst($s['position']);
    return array(
        'inline_keyboard' => array(
            array(
                array('text' => 'Suv belgisi: ' . $status, 'callback_data' => 'wm_toggle'),
                array('text' => 'Matn', 'callback_data' => 'wm_text')
            ),
            array(
                array('text' => 'Stil: ' . $style, 'callback_data' => 'wm_style'),
                array('text' => 'Joylashuv: ' . $position, 'callback_data' => 'wm_position')
            ),
            array(
                array('text' => 'Shaffoflik: ' . (int)$s['opacity'] . '%', 'callback_data' => 'wm_opacity'),
                array('text' => '✅ Tayyor', 'callback_data' => 'wm_done')
            )
        )
    );
}

function downloadTelegramPhoto($fileId, $destination) {
    $file = tgRequest('getFile', array('file_id' => $fileId));
    if (empty($file['file_path'])) throw new Exception('Telegram fayl manzili topilmadi.');
    $url = 'https://api.telegram.org/file/bot' . BOT_TOKEN . '/' . $file['file_path'];
    $ch = curl_init($url);
    $fp = fopen($destination, 'wb');
    curl_setopt_array($ch, array(CURLOPT_FILE => $fp, CURLOPT_FOLLOWLOCATION => true, CURLOPT_TIMEOUT => 90));
    $ok = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    fclose($fp);
    if (!$ok || $http !== 200 || !file_exists($destination) || filesize($destination) < 100) {
        @unlink($destination);
        throw new Exception('Rasmni yuklab olib bo‘lmadi.');
    }
    return $destination;
}
