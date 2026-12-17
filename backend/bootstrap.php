<?php
// Shared start-up file. Every page in public_html loads this first (backend/bootstrap.php).

define('LY_BACKEND_DIR', __DIR__);

// Visitors never see PHP errors or server file paths; they still go to the server error log.
if (PHP_SAPI !== 'cli') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}
define('LY_FRONTEND_DIR', dirname(__DIR__).'/frontend');
define('LY_PUBLIC_DIR', dirname(__DIR__).'/public_html');

require_once __DIR__.'/core/env.php';
require_once __DIR__.'/core/db.php';
require_once __DIR__.'/core/helpers.php';
require_once __DIR__.'/core/session.php';
require_once __DIR__.'/core/view.php';
require_once __DIR__.'/core/auth.php';

require_once __DIR__.'/services/rate-limit.php';
require_once __DIR__.'/services/email.php';
require_once __DIR__.'/services/razorpay.php';
require_once __DIR__.'/services/login-otp.php';
require_once __DIR__.'/services/payment-claim.php';
require_once __DIR__.'/services/uploads.php';
require_once __DIR__.'/services/marketing-uploads.php';
require_once __DIR__.'/services/checkout.php';
require_once __DIR__.'/services/certificate.php';
require_once __DIR__.'/services/qr.php';

require_once __DIR__.'/repositories/settings.php';
require_once __DIR__.'/repositories/courses.php';
require_once __DIR__.'/repositories/leads.php';
require_once __DIR__.'/repositories/marketing.php';
require_once __DIR__.'/repositories/users.php';
require_once __DIR__.'/repositories/learning.php';
require_once __DIR__.'/repositories/payments.php';
require_once __DIR__.'/repositories/reviews.php';
require_once __DIR__.'/repositories/reels.php';
require_once __DIR__.'/repositories/whatsapp-group.php';
