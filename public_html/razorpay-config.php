<?php
// Credentials are loaded from the ignored and web-protected .env file.
return array(
    'key_id' => (string) getenv('RAZORPAY_KEY_ID'),
    'key_secret' => (string) getenv('RAZORPAY_KEY_SECRET')
);
