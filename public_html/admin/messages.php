<?php
// Send a reminder email to the leads selected on the Contact leads page.
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();
$csrf = ly_csrf('lead_message_csrf');

$selected = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['lead_ids'] ?? [])))));
$notice = $noticeClass = '';

if (isset($_POST['send_campaign'])) {
    $subject = trim((string)($_POST['email_subject'] ?? ''));
    $body = trim((string)($_POST['email_body'] ?? ''));
    $link = trim((string)($_POST['email_link'] ?? ''));
    $buttonText = trim((string)($_POST['button_text'] ?? ''));

    if (!ly_csrf_valid('lead_message_csrf', $_POST['csrf_token'] ?? '')) { $notice = 'Session expired. Refresh and try again.'; $noticeClass = 'error'; }
    elseif (!$selected || $subject === '' || $body === '') { $notice = 'Select leads and enter the email subject and message.'; $noticeClass = 'error'; }
    elseif (mb_strlen($subject) > 150 || mb_strlen($buttonText) > 40) { $notice = 'Subject (max 150) or button text (max 40) is too long.'; $noticeClass = 'error'; }
    elseif ($link !== '' && (!filter_var($link, FILTER_VALIDATE_URL) || stripos($link, 'https://') !== 0)) { $notice = 'Please enter a valid full link beginning with https://'; $noticeClass = 'error'; }
    elseif (count($selected) > 200) { $notice = 'Please send to no more than 200 leads at one time.'; $noticeClass = 'error'; }
    else {
        $sent = $failed = 0;
        foreach ($selected as $id) {
            $lead = ly_find_lead($id);
            if (!$lead || !filter_var($lead['email'], FILTER_VALIDATE_EMAIL)) { $failed++; continue; }
            $html = ly_email_template($subject, 'Hello '.$lead['name'].',', nl2br(htmlspecialchars($body, ENT_QUOTES, 'UTF-8')), $link !== '' ? ($buttonText ?: 'Open link') : '', $link);
            if (ly_send_email($lead['email'], $subject, $html)) $sent++; else $failed++;
        }
        $notice = 'Email sent to '.$sent.' lead'.($sent === 1 ? '' : 's').'.'.($failed ? ' '.$failed.' failed.' : '');
        $noticeClass = $failed ? 'error' : 'success';
    }
}

$groups = ly_grouped_leads('id,name,email,phone,subject', $selected);
$hasLeads = false;
foreach ($groups as $group) if ($group['rows']) $hasLeads = true;

ly_render('admin/messages', [
    'csrf' => $csrf,
    'notice' => $notice,
    'noticeClass' => $noticeClass,
    'groups' => $groups,
    'hasLeads' => $hasLeads,
    'defaultSubject' => 'Sunday Free Laughter Camp Reminder',
    'defaultBody' => "Namaste!\n\nThis is a joyful reminder for our Sunday Free Laughter Camp at 8 AM IST.\n\nWe look forward to laughing and practising with you.\n\nWith joy,\nLaughter Yogi",
], null);
