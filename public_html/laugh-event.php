<?php
// AJAX from the home page: records a completed Hold-to-Laugh / streak check-in and an optional mood check.
// Limited per visitor session so the counter stays honest.
require_once dirname(__DIR__).'/app/bootstrap.php';
ly_session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') ly_json(405, ['ok' => false, 'message' => 'Method not allowed']);
if (empty($_SESSION['public_form_token']) || !hash_equals($_SESSION['public_form_token'], (string)($_POST['form_token'] ?? ''))) {
    ly_json(403, ['ok' => false, 'message' => 'Please refresh the page.']);
}

$kind = (string)($_POST['kind'] ?? '');
if (!in_array($kind, LY_LAUGH_KINDS, true)) ly_json(422, ['ok' => false, 'message' => 'Unknown event']);

// Hold-to-Laugh counts at most once per 10 minutes, streak check-in once per day, per session.
$limits = ['hold' => 600, 'streak' => 86400];
$last = (int)($_SESSION['laugh_events'][$kind] ?? 0);
$counted = false;
if (time() - $last >= $limits[$kind]) {
    $counted = ly_record_laugh($kind);
    if ($counted) $_SESSION['laugh_events'][$kind] = time();
}

$before = (int)($_POST['mood_before'] ?? 0);
$after = (int)($_POST['mood_after'] ?? 0);
if ($kind === 'hold' && $before && $after && empty($_SESSION['mood_recorded'])) {
    if (ly_record_mood($before, $after)) $_SESSION['mood_recorded'] = time();
}

ly_json(200, ['ok' => true, 'counted' => $counted, 'laughs' => ly_laughs_this_week()]);
