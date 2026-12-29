<?php
require_once __DIR__ . '/config.php';

function pColor($im, $r, $g, $b) { return imagecolorallocate($im, $r, $g, $b); }

function pText($im, $text, $x, $y, $size, $color, $bold = true, $maxWidth = 0, $maxLines = 2) {
    $font = $bold ? FONT_BOLD : FONT_REGULAR;
    $text = trim((string)$text);
    if ($text === '') return;
    $words = preg_split('/\s+/u', $text);
    $lines = array(); $line = '';
    foreach ($words as $word) {
        $candidate = $line === '' ? $word : $line . ' ' . $word;
        $box = imagettfbbox($size, 0, $font, $candidate);
        if ($maxWidth > 0 && abs($box[2] - $box[0]) > $maxWidth && $line !== '') {
            $lines[] = $line; $line = $word;
        } else $line = $candidate;
    }
    if ($line !== '') $lines[] = $line;
    $lines = array_slice($lines, 0, $maxLines);
    foreach ($lines as $i => $ln) imagettftext($im, $size, 0, $x, $y + (int)($i * $size * 1.22), $color, $font, $ln);
}

function pCover($im, $source, $x, $y, $w, $h, $focus = 0.5) {
    $sw = imagesx($source); $sh = imagesy($source);
    $scale = max($w / $sw, $h / $sh);
    $rw = (int)ceil($sw * $scale); $rh = (int)ceil($sh * $scale);
    $tmp = imagecreatetruecolor($rw, $rh);
    imagecopyresampled($tmp, $source, 0, 0, 0, 0, $rw, $rh, $sw, $sh);
    $cx = max(0, (int)(($rw - $w) * $focus)); $cy = max(0, (int)(($rh - $h) / 2));
    imagecopy($im, $tmp, $x, $y, $cx, $cy, $w, $h);
    imagedestroy($tmp);
}

function pCoverSmart($im, $source, $x, $y, $w, $h, $focus = 0.5) {
    $sw = imagesx($source); $sh = imagesy($source);
    $sourceRatio = $sw / $sh;
    $targetRatio = $w / $h;
    $ratioDiff = abs($sourceRatio - $targetRatio) / $targetRatio;

    if ($ratioDiff < 0.14) {
        pCover($im, $source, $x, $y, $w, $h, $focus);
        return;
    }

    $bgScale = max($w / $sw, $h / $sh);
    $bgW = (int)ceil($sw * $bgScale); $bgH = (int)ceil($sh * $bgScale);
    $bg = imagecreatetruecolor($bgW, $bgH);
    imagecopyresampled($bg, $source, 0, 0, 0, 0, $bgW, $bgH, $sw, $sh);
    if (function_exists('imagefilter')) imagefilter($bg, IMG_FILTER_GAUSSIAN_BLUR);
    $bgX = max(0, (int)(($bgW - $w) * $focus));
    $bgY = max(0, (int)(($bgH - $h) / 2));
    imagecopy($im, $bg, $x, $y, $bgX, $bgY, $w, $h);
    imagedestroy($bg);

    $overlay = imagecolorallocatealpha($im, 12, 12, 20, 42);
    imagefilledrectangle($im, $x, $y, $x + $w - 1, $y + $h - 1, $overlay);

    $fitScale = min($w / $sw, $h / $sh);
    $fitW = (int)round($sw * $fitScale); $fitH = (int)round($sh * $fitScale);
    $fitX = $x + (int)(($w - $fitW) / 2); $fitY = $y + (int)(($h - $fitH) / 2);
    $fit = imagecreatetruecolor($fitW, $fitH);
    imagealphablending($fit, true);
    imagecopyresampled($fit, $source, 0, 0, 0, 0, $fitW, $fitH, $sw, $sh);
    imagecopy($im, $fit, $fitX, $fitY, 0, 0, $fitW, $fitH);
    imagedestroy($fit);
}

function pGradient($im, $x, $y, $w, $h, $from, $to, $horizontal = false) {
    for ($i = 0; $i < ($horizontal ? $w : $h); $i++) {
        $t = ($horizontal ? $w : $h) > 1 ? $i / (($horizontal ? $w : $h) - 1) : 0;
        $c = imagecolorallocatealpha($im,
            (int)($from[0] * (1-$t) + $to[0] * $t),
            (int)($from[1] * (1-$t) + $to[1] * $t),
            (int)($from[2] * (1-$t) + $to[2] * $t), 12);
        if ($horizontal) imageline($im, $x+$i, $y, $x+$i, $y+$h, $c);
        else imageline($im, $x, $y+$i, $x+$w, $y+$i, $c);
    }
}

function pFrame($im, $color, $thick = 3, $inset = 24) {
    for ($i=0; $i<$thick; $i++) imagerectangle($im, $inset+$i, $inset+$i, 1280-$inset-$i, 720-$inset-$i, $color);
}

function pApplyWatermark($im, $settings) {
    if (!is_array($settings) || empty($settings['enabled'])) return;
    $text = trim((string)$settings['text']);
    if ($text === '') return;
    $style = isset($settings['style']) ? $settings['style'] : 'diagonal';
    $position = isset($settings['position']) ? $settings['position'] : 'center';
    $opacity = max(8, min(70, (int)(isset($settings['opacity']) ? $settings['opacity'] : 28)));
    $alpha = (int)(127 - ($opacity * 127 / 100));
    $color = imagecolorallocatealpha($im, 255, 255, 255, $alpha);
    $size = 24;

    if ($style === 'diagonal') {
        $box = imagettfbbox($size, 0, FONT_BOLD, $text);
        $textW = abs($box[2] - $box[0]); $textH = abs($box[1] - $box[7]);
        $tileW = max(220, $textW + 180); $tileH = max(150, $textH + 130);
        for ($y = -$tileH; $y < 720 + $tileH; $y += $tileH) {
            for ($x = -$tileW; $x < 1280 + $tileW; $x += $tileW) {
                imagettftext($im, $size, -28, $x, $y + $tileH, $color, FONT_BOLD, $text);
            }
        }
        return;
    }

    $size = $style === 'corner' ? 18 : 20;
    $box = imagettfbbox($size, 0, FONT_BOLD, $text);
    $textW = abs($box[2] - $box[0]); $textH = abs($box[1] - $box[7]);
    if ($position === 'top') { $x = 62; $y = 58 + $textH; }
    elseif ($position === 'bottom') { $x = 1280 - $textW - 62; $y = 720 - 48; }
    else { $x = (1280 - $textW) / 2; $y = 720 - 48; }
    if ($style === 'bottom') { $x = (1280 - $textW) / 2; $y = 720 - 38; }
    imagettftext($im, $size, 0, (int)$x, (int)$y, $color, FONT_BOLD, $text);
}

function createPoster($data, $outputPath) {
    if (!extension_loaded('gd') || !function_exists('imagettftext')) throw new Exception('Hostingda GD va FreeType yoqilmagan.');
    $raw = @file_get_contents($data['image']);
    $source = $raw === false ? false : @imagecreatefromstring($raw);
    if (!$source) throw new Exception('Rasm formati o‘qilmadi.');
    $W=1280; $H=720; $im=imagecreatetruecolor($W,$H);
    imagealphablending($im,true);
    $white=pColor($im,255,255,255); $black=pColor($im,15,17,23);
    $title=trim(isset($data['title'])?$data['title']:'ANIME');
    $subtitle=trim(isset($data['subtitle'])?$data['subtitle']:'');
    $desc=trim(isset($data['description'])?$data['description']:'');
    $genres=trim(isset($data['genres'])?$data['genres']:'');
    $year=trim(isset($data['year'])?$data['year']:'');
    $template=isset($data['template'])?$data['template']:'classic';

    switch ($template) {
        case 'dark':
            pCoverSmart($im,$source,0,0,$W,$H,0.5);
            pGradient($im,0,0,$W,$H,array(5,8,18),array(5,8,18),true);
            // left-to-right dark overlay
            for($x=0;$x<850;$x+=2){$a=(int)(8+($x/850)*75);$c=imagecolorallocatealpha($im,4,7,15,min(115,$a));imageline($im,$x,0,$x,720,$c);}
            $gold=pColor($im,231,190,105); $muted=pColor($im,220,220,225);
            imageline($im,72,95,230,95,$gold);
            pText($im,'HIKARI ORIGINAL',72,75,18,$gold,true,500,1);
            pText($im,$title,72,260,64,$white,true,650,2);
            if($subtitle) pText($im,$subtitle,76,390,27,$gold,false,600,2);
            pText($im,$desc,76,500,19,$muted,false,570,4);
            pText($im,strtoupper($genres).'  •  '.$year,76,660,15,$gold,true,650,1);
            pFrame($im,$gold,2,28);
            break;

        case 'cyber':
            pCoverSmart($im,$source,0,0,$W,$H,0.58);
            imagefilledrectangle($im,0,0,1280,720,imagecolorallocatealpha($im,5,5,20,38));
            $cyan=pColor($im,0,245,255); $pink=pColor($im,255,40,170); $dark=imagecolorallocatealpha($im,4,8,28,18);
            imagefilledpolygon($im,array(0,0,550,0,410,720,0,720),4,$dark);
            for($i=0;$i<8;$i++) imageline($im,0,100+$i*75,520,100+$i*75,imagecolorallocatealpha($im,0,220,255,82));
            pText($im,'NEON / ANIME FILE',55,78,17,$cyan,true,450,1);
            pText($im,$title,55,245,58,$white,true,490,2);
            if($subtitle) pText($im,$subtitle,58,360,25,$pink,true,460,2);
            pText($im,$desc,58,470,18,$white,false,430,4);
            pText($im,strtoupper($genres).'  |  '.$year,58,660,14,$cyan,true,450,1);
            imageline($im,525,0,390,720,$cyan); imageline($im,540,0,405,720,$pink);
            break;

        case 'manga':
            pCoverSmart($im,$source,330,0,950,720,0.5);
            imagefilledrectangle($im,0,0,1280,720,imagecolorallocatealpha($im,255,255,255,24));
            $red=pColor($im,220,25,45); $ink=pColor($im,15,15,18);
            imagefilledpolygon($im,array(0,0,510,0,390,720,0,720),4,$white);
            imageline($im,500,0,380,720,$ink); imageline($im,515,0,395,720,$red);
            pText($im,'THE ANIME CHRONICLE',45,70,17,$red,true,420,1);
            pText($im,$title,45,235,58,$ink,true,420,3);
            if($subtitle) pText($im,$subtitle,48,405,23,$red,true,400,2);
            pText($im,$desc,48,500,17,$ink,false,390,4);
            pText($im,strtoupper($genres).' / '.$year,48,665,14,$ink,true,390,1);
            imagefilledrectangle($im,1010,35,1238,82,$red);
            pText($im,'SPECIAL EDITION',1028,66,14,$white,true,200,1);
            break;

        case 'fantasy':
            pCoverSmart($im,$source,0,0,$W,$H,0.5);
            for($y=0;$y<720;$y+=3){$c=imagecolorallocatealpha($im,10,7,25,70);imageline($im,0,$y,1280,$y,$c);}
            $gold=pColor($im,255,216,139); $cream=pColor($im,255,246,224);
            pFrame($im,$gold,3,30);
            imagefilledrectangle($im,70,60,1210,660,imagecolorallocatealpha($im,10,8,20,68));
            pText($im,'✦  AN EPIC STORY  ✦',100,125,18,$gold,true,1000,1);
            pText($im,$title,100,300,66,$cream,true,1080,2);
            if($subtitle) pText($im,$subtitle,105,405,27,$gold,false,1000,2);
            pText($im,$desc,105,515,19,$cream,false,1000,3);
            pText($im,strtoupper($genres).'     •     '.$year,105,625,15,$gold,true,1000,1);
            break;

        case 'minimal':
            $bg=pColor($im,242,240,234); imagefill($im,0,0,$bg);
            pCoverSmart($im,$source,600,0,680,720,0.5);
            $ink=pColor($im,25,28,32); $accent=pColor($im,180,65,67); $gray=pColor($im,95,95,95);
            imagefilledrectangle($im,0,0,600,720,$bg);
            imagefilledrectangle($im,70,95,145,101,$accent);
            pText($im,'HIKARI  /  POSTER SERIES',70,78,15,$gray,true,470,1);
            pText($im,$title,70,265,58,$ink,true,470,3);
            if($subtitle) pText($im,$subtitle,73,430,23,$accent,false,450,2);
            pText($im,$desc,73,525,17,$gray,false,450,4);
            pText($year.'  •  '.strtoupper($genres),73,670,13,$ink,true,470,1);
            break;

        case 'vintage':
            pCoverSmart($im,$source,0,0,$W,$H,0.5);
            $overlay=imagecolorallocatealpha($im,45,25,10,48); imagefilledrectangle($im,0,0,1280,720,$overlay);
            $cream=pColor($im,245,224,180); $rust=pColor($im,145,55,35);
            imagefilledrectangle($im,45,40,1235,680,imagecolorallocatealpha($im,30,18,12,48));
            pFrame($im,$cream,4,35);
            pText($im,'A HIKARI PICTURE',90,115,20,$cream,true,1100,1);
            imageline($im,90,140,1190,140,$cream);
            pText($im,$title,90,330,68,$cream,true,1080,2);
            if($subtitle) pText($im,$subtitle,95,430,27,$cream,false,1000,2);
            pText($im,$desc,95,535,18,$cream,false,1000,3);
            imagefilledrectangle($im,90,605,390,650,$rust);
            pText($im,$year.'  •  '.strtoupper($genres),108,635,14,$cream,true,260,1);
            break;

        case 'action':
            pCoverSmart($im,$source,0,0,$W,$H,0.5);
            $red=pColor($im,240,35,48); $white=pColor($im,255,255,255); $dark=imagecolorallocatealpha($im,5,5,8,48);
            imagefilledpolygon($im,array(0,0,720,0,500,720,0,720),4,$dark);
            imagefilledpolygon($im,array(0,585,750,450,700,720,0,720),4,$red);
            pText($im,'ACTION  /  EXCLUSIVE',55,82,17,$red,true,600,1);
            pText($im,$title,55,265,64,$white,true,650,2);
            if($subtitle) pText($im,$subtitle,60,390,25,$red,true,600,2);
            pText($im,$desc,60,485,18,$white,false,570,3);
            pText($im,strtoupper($genres).'  •  '.$year,60,660,14,$white,true,620,1);
            break;

        case 'magazine':
            $bg=pColor($im,247,246,242); imagefill($im,0,0,$bg);
            pCoverSmart($im,$source,500,100,780,620,0.5);
            $ink=pColor($im,22,24,30); $orange=pColor($im,240,85,35); $gray=pColor($im,80,80,80);
            imagefilledrectangle($im,0,0,1280,100,$ink);
            pText($im,'HIKARI',42,72,48,$white,true,350,1);
            pText($im,'ANIME CULTURE  /  SPECIAL ISSUE',900,60,16,$white,true,340,1);
            imagefilledrectangle($im,40,145,480,675,$bg);
            pText($im,'FEATURED TITLE',60,190,16,$orange,true,390,1);
            pText($im,$title,60,305,54,$ink,true,400,3);
            if($subtitle) pText($im,$subtitle,62,455,22,$orange,true,390,2);
            pText($im,$desc,62,535,17,$gray,false,390,4);
            pText($im,$year.'  /  '.strtoupper($genres),62,655,13,$ink,true,390,1);
            break;

        case 'cinematic':
            pCoverSmart($im,$source,520,0,760,720,0.5);
            $charcoal=pColor($im,12,15,20); $gold=pColor($im,211,174,102); $smoke=pColor($im,194,201,210);
            imagefilledpolygon($im,array(0,0,620,0,470,720,0,720),4,$charcoal);
            imageline($im,605,30,485,690,$gold);
            pText($im,'DARKMORA  /  CINEMA',52,76,16,$gold,true,430,1);
            pText($im,$title,52,250,60,$white,true,440,3);
            if($subtitle) pText($im,$subtitle,55,390,24,$gold,false,430,2);
            pText($im,$desc,55,490,17,$smoke,false,420,4);
            pText($im,strtoupper($genres).'  •  '.$year,55,650,14,$gold,true,430,1);
            break;

        case 'editorial':
            $paper=pColor($im,238,232,220); imagefill($im,0,0,$paper);
            pCoverSmart($im,$source,700,62,530,596,0.5);
            $ink=pColor($im,26,28,31); $red=pColor($im,177,55,46); $gray=pColor($im,92,88,82);
            pFrame($im,$ink,3,38);
            pText($im,'THE FRAME',58,72,18,$red,true,420,1);
            pText($im,$title,58,235,54,$ink,true,530,3);
            if($subtitle) pText($im,$subtitle,61,390,22,$red,false,520,2);
            pText($im,$desc,61,470,17,$gray,false,520,4);
            pText($im,$year.'  /  '.strtoupper($genres),61,630,14,$ink,true,520,1);
            break;

        case 'aurora':
            pCoverSmart($im,$source,0,0,$W,$H,0.5);
            $glass=imagecolorallocatealpha($im,8,18,38,20);
            imagefilledrectangle($im,0,0,$W,$H,$glass);
            $cyan=pColor($im,126,228,226); $violet=pColor($im,205,170,255); $cream=pColor($im,255,250,240);
            for($i=0;$i<4;$i++) imageline($im,760+$i*38,0,620+$i*38,720,imagecolorallocatealpha($im,126,228,226,70));
            imagefilledrectangle($im,72,62,1208,658,imagecolorallocatealpha($im,7,12,28,66));
            pFrame($im,$cyan,2,72);
            pText($im,'NIGHT  /  STORY',110,130,16,$cyan,true,900,1);
            pText($im,$title,110,330,62,$cream,true,1060,2);
            if($subtitle) pText($im,$subtitle,114,420,26,$violet,false,980,2);
            pText($im,$desc,114,520,18,$cream,false,980,3);
            pText($im,strtoupper($genres).'     •     '.$year,114,620,15,$cyan,true,980,1);
            break;

        case 'midnight':
            $night=pColor($im,20,21,33); imagefill($im,0,0,$night);
            pCoverSmart($im,$source,760,40,470,640,0.5);
            $pink=pColor($im,244,100,130); $blue=pColor($im,119,178,255); $cream=pColor($im,250,247,242);
            imagefilledrectangle($im,0,0,680,720,$night);
            pText($im,'DARKMORA ORIGINAL',58,75,16,$blue,true,520,1);
            pText($im,$title,58,250,58,$cream,true,560,3);
            if($subtitle) pText($im,$subtitle,61,390,24,$pink,false,520,2);
            pText($im,$desc,61,485,17,$cream,false,520,4);
            pText($im,strtoupper($genres).'  •  '.$year,61,650,14,$pink,true,520,1);
            break;

        default: // HIKARI Classic
            $bg=pColor($im,222,243,250); imagefill($im,0,0,$bg);
            pCoverSmart($im,$source,480,0,800,720,0.5);
            $panel=pColor($im,225,245,252); imagefilledrectangle($im,0,0,565,719,$panel);
            $navy=pColor($im,24,52,77); $pink=pColor($im,194,76,111); $muted=pColor($im,65,86,103);
            pText($im,'HIKARI CLASSIC',54,62,22,$navy,true,450,1);
            pText($im,$title,54,170,57,$navy,true,470,2);
            if($subtitle) pText($im,$subtitle,54,285,27,$pink,false,465,2);
            imagefilledrectangle($im,54,323,190,359,$navy);
            pText($im,$year!==''?$year:'ANIME',72,348,15,$white,true,110,1);
            imagefilledrectangle($im,40,385,525,625,$white);
            pText($im,$desc,60,425,18,$muted,false,440,7);
            if($genres) pText($im,strtoupper($genres),54,675,14,$navy,true,470,1);
            break;
    }

    if (!empty($data['watermark']) && is_array($data['watermark'])) {
        pApplyWatermark($im, $data['watermark']);
    }

    imagepng($im,$outputPath,6);
    imagedestroy($source); imagedestroy($im);
    return $outputPath;
}
