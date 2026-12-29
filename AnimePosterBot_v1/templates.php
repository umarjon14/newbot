<?php
function getTemplateKeyboard() {
    $items = array(
        array('classic','HIKARI Classic'),
        array('dark','🌑 Dark Cinema'),
        array('cyber','⚡ Cyberpunk'),
        array('manga','📖 Manga Style'),
        array('fantasy','✨ Epic Fantasy'),
        array('minimal','◻️ Minimal Pro'),
        array('vintage','🎞 Vintage'),
        array('action','🔥 Action Impact'),
        array('magazine','📰 Magazine')
    );
    $rows = array(); $row = array();
    foreach ($items as $item) {
        $row[] = array('text'=>$item[1], 'callback_data'=>'template_'.$item[0]);
        if (count($row) === 2) { $rows[]=$row; $row=array(); }
    }
    if ($row) $rows[]=$row;
    return array('inline_keyboard'=>$rows);
}
