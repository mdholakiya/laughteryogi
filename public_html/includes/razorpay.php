<?php
require_once dirname(__DIR__, 2).'/app/env.php';

class LyRazorpayException extends RuntimeException {
    public int $httpStatus;

    public function __construct(string $message, int $httpStatus = 500) {
        parent::__construct($message);
        $this->httpStatus = $httpStatus;
    }
}

function ly_razorpay_config(): array {
    static $config;
    if ($config === null) {
        $file = dirname(__DIR__).'/razorpay-config.php';
        $config = is_file($file) ? require $file : array();
    }
    return is_array($config) ? $config : array();
}

function ly_razorpay_is_configured(): bool {
    $config = ly_razorpay_config();
    return preg_match('/^rzp_(?:test|live)_[A-Za-z0-9]+$/', (string)($config['key_id'] ?? '')) === 1
        && strlen((string)($config['key_secret'] ?? '')) >= 16
        && strpos((string)$config['key_secret'], 'PASTE_') !== 0;
}

function ly_razorpay_request(string $method, string $path, ?array $payload = null): array {
    if (!ly_razorpay_is_configured()) throw new RuntimeException('Razorpay Live credentials are not configured.');
    if (!function_exists('curl_init')) throw new RuntimeException('PHP cURL is not enabled on this server.');
    $config = ly_razorpay_config();
    $curl = curl_init('https://api.razorpay.com/v1'.$path);
    $options = array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 25,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERPWD => $config['key_id'].':'.$config['key_secret'],
        CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
        CURLOPT_HTTPHEADER => array('Content-Type: application/json'),
        CURLOPT_CUSTOMREQUEST => strtoupper($method)
    );
    if ($payload !== null) $options[CURLOPT_POSTFIELDS] = json_encode($payload, JSON_UNESCAPED_SLASHES);
    curl_setopt_array($curl, $options);
    $body = curl_exec($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $error = curl_error($curl);
    curl_close($curl);
    $decoded = is_string($body) ? json_decode($body, true) : null;
    if ($status < 200 || $status >= 300 || !is_array($decoded)) {
        $message = is_array($decoded) ? (string)($decoded['error']['description'] ?? 'Razorpay request failed.') : ($error ?: 'Razorpay request failed.');
        throw new LyRazorpayException($message, $status === 401 ? 401 : 500);
    }
    return $decoded;
}

function ly_razorpay_bootstrap(mysqli $db): void {
    @mysqli_query($db, "CREATE TABLE IF NOT EXISTS razorpay_orders(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,razorpay_order_id VARCHAR(80) NOT NULL UNIQUE,user_id BIGINT UNSIGNED NULL,course_id BIGINT UNSIGNED NULL,marketing_page_id INT NULL,purchase_type VARCHAR(20) NOT NULL DEFAULT 'course',amount_paise INT UNSIGNED NOT NULL,currency CHAR(3) NOT NULL DEFAULT 'INR',title VARCHAR(190) NOT NULL,status VARCHAR(20) NOT NULL DEFAULT 'created',payment_id VARCHAR(100) NULL UNIQUE,claim_token CHAR(64) NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,paid_at DATETIME NULL)");
    @mysqli_query($db, "ALTER TABLE razorpay_orders MODIFY user_id BIGINT UNSIGNED NULL");
    @mysqli_query($db, "ALTER TABLE razorpay_orders ADD COLUMN claim_token CHAR(64) NULL AFTER payment_id");
    @mysqli_query($db, "ALTER TABLE razorpay_orders ADD COLUMN bundle_courses VARCHAR(255) NULL AFTER course_id");
    @mysqli_query($db, "ALTER TABLE payments MODIFY course_id BIGINT UNSIGNED NULL");
    @mysqli_query($db, "ALTER TABLE payments ADD COLUMN marketing_page_id INT NULL AFTER course_id");
    @mysqli_query($db, "ALTER TABLE payments ADD COLUMN purchase_type VARCHAR(20) NOT NULL DEFAULT 'course' AFTER marketing_page_id");
    @mysqli_query($db, "ALTER TABLE payments ADD COLUMN snapshot_title VARCHAR(190) NULL AFTER purchase_type");
}

function ly_razorpay_verify_signature(string $orderId, string $paymentId, string $signature): bool {
    $config = ly_razorpay_config();
    $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, (string)($config['key_secret'] ?? ''));
    return $signature !== '' && hash_equals($expected, $signature);
}
