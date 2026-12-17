<?php
// WhatsApp group invite: admin saves the group link in Admin > Marketing Live Pages (with a QR code for posters).
// After a free live-class booking on a marketing page, the visitor sees a "Join our WhatsApp group" button + QR code,
// and the booking email has the same button. Empty link = nothing is shown.

const LY_WA_GROUP_KEY = 'whatsapp_group_link';

// Accepts a WhatsApp group invite link and returns it cleaned (https://chat.whatsapp.com/CODE), or '' if not valid.
function ly_clean_whatsapp_group_link(string $link): string {
    $link = trim($link);
    if (!preg_match('#^(?:https?://)?chat\.whatsapp\.com/(?:invite/)?([A-Za-z0-9]{10,40})/?(?:[?\#].*)?$#i', $link, $m)) return '';
    return 'https://chat.whatsapp.com/'.$m[1];
}

function ly_whatsapp_group_link(): string {
    static $link = null;
    if ($link === null) $link = ly_clean_whatsapp_group_link((string)(ly_settings([LY_WA_GROUP_KEY])[LY_WA_GROUP_KEY] ?? ''));
    return $link;
}

// Admin save/remove (form=whatsapp). Redirects on success; returns [error, typed value] when the link is not valid.
function ly_admin_save_whatsapp_group(string $back): array {
    $raw = trim((string)($_POST['whatsapp_group_link'] ?? ''));
    $clean = ly_clean_whatsapp_group_link($raw);
    if (($_POST['action'] ?? '') === 'remove' || $raw === '') {
        ly_save_settings([LY_WA_GROUP_KEY => '']);
        $_SESSION['wa_notice'] = 'WhatsApp group link removed. Free bookings will not show the join button.';
        ly_redirect($back.'#whatsapp');
    }
    if ($clean === '') return ['Please paste a WhatsApp group invite link, like https://chat.whatsapp.com/AbCd1234…', $raw];
    ly_save_settings([LY_WA_GROUP_KEY => $clean]);
    $_SESSION['wa_notice'] = 'WhatsApp group link saved.';
    ly_redirect($back.'#whatsapp');
}
