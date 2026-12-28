<?php
// Birinchi versiyada bitta Classic shablon mavjud.
// Keyingi versiyada shu faylga boshqa dizaynlar qo‘shiladi.
function getTemplateKeyboard() {
    return array('inline_keyboard' => array(
        array(array('text' => 'HIKARI Classic', 'callback_data' => 'template_classic'))
    ));
}
