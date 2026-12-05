<?php
// Public page: anyone can check a certificate ID.
require_once dirname(__DIR__).'/backend/bootstrap.php';

$code = strtoupper(trim((string)($_GET['id'] ?? '')));
$cert = $code !== '' ? ly_find_certificate($code) : null;
if ($code !== '' && !$cert) http_response_code(404);

ly_render('public/certificate', [
    'pageTitle' => 'Verify a Certificate',
    'pageDescription' => 'Check that a Laughter Yogi course completion certificate is genuine by entering its certificate ID.',
    'noindex' => true,
    'code' => $code,
    'cert' => $cert,
]);
