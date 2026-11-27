<?php
// Outgoing mail through the studio's SMTP server.
// Credentials live in wp-config.php (never in the theme), e.g.:
//   define('SP_SMTP_HOST', 'mail1.acxent.it');
//   define('SP_SMTP_PORT', 587);
//   define('SP_SMTP_USER', '...');
//   define('SP_SMTP_PASS', '...');
// Without them WordPress falls back to PHP mail().

define('SP_MAIL_FROM', 'info@studiospira.com');

add_filter('wp_mail_from', fn() => SP_MAIL_FROM);
add_filter('wp_mail_from_name', fn() => 'Studio Spira');

add_action('phpmailer_init', function ($phpmailer) {
    if (!defined('SP_SMTP_HOST') || !defined('SP_SMTP_USER') || !defined('SP_SMTP_PASS')) {
        return;
    }

    $port = defined('SP_SMTP_PORT') ? (int) SP_SMTP_PORT : 587;

    $phpmailer->isSMTP();
    $phpmailer->Host = SP_SMTP_HOST;
    $phpmailer->Port = $port;
    $phpmailer->SMTPSecure = $port === 465 ? 'ssl' : 'tls';
    $phpmailer->SMTPAuth = true;
    $phpmailer->Username = SP_SMTP_USER;
    $phpmailer->Password = SP_SMTP_PASS;
    // envelope sender matches From, so bounces go to info@
    $phpmailer->Sender = SP_MAIL_FROM;
});
