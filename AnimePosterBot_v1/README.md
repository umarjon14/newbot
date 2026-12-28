# Anime Poster Maker Bot — v1

## Talablar
- PHP 7.4 yoki yangiroq
- cURL extension
- GD extension, FreeType bilan
- HTTPS webhook

## O‘rnatish
1. `config.php` ichidagi `PASTE_YOUR_BOT_TOKEN_HERE` o‘rniga BotFather tokenini yozing.
2. `fonts/` ichida DejaVuSans.ttf va DejaVuSans-Bold.ttf bo‘lishi kerak.
3. `storage/` papkalariga PHP yozish huquqini bering.
4. Fayllarni hostingga yuklang.
5. Webhookni o‘rnating:
   `https://api.telegram.org/botTOKEN/setWebhook?url=https://SIZNING-DOMEN/webhook.php`

## Muhim
- Bu MVP: hozircha bitta Classic shablon.
- Poster 1280×720 PNG formatida yaratiladi.
- Matnlar qo‘lda kiritiladi.
- Rasmni yuklash va poster yaratish hosting resurslariga bog‘liq.
- `storage/` papkasiga web orqali to‘g‘ridan-to‘g‘ri kirishni `.htaccess` bilan cheklang.
- Tokenni hech kimga yubormang.
