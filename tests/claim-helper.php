<?php
// Used by run.php: runs the real "grant access after verified payment" code with a simulated session.
// php tests/claim-helper.php <order_id> <claim_token> <user_id>   -> prints 1 (granted) or 0
$_SESSION = [];
require dirname(__DIR__).'/backend/bootstrap.php';
$_SESSION['verified_payment'] = ['order_id' => $argv[1], 'claim_token' => $argv[2]];
echo ly_claim_verified_payment(ly_db(), (int) $argv[3]) ? '1' : '0';
