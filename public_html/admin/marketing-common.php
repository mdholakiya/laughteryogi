<?php
if (function_exists('mysqli_report')) mysqli_report(MYSQLI_REPORT_OFF);
function ly_marketing_bootstrap(mysqli $conn) {
    @mysqli_query($conn,"CREATE TABLE IF NOT EXISTS marketing_pages(id INT AUTO_INCREMENT PRIMARY KEY,slug VARCHAR(160) UNIQUE,title VARCHAR(255),description TEXT,video_path VARCHAR(255),course_id INT NULL,page_type VARCHAR(20) DEFAULT 'course',base_price DECIMAL(10,2) NULL,offer_price DECIMAL(10,2) NULL,offer_minutes INT NULL,session_starts_at DATETIME NULL,join_url VARCHAR(500) NULL,booking_mode VARCHAR(10) NOT NULL DEFAULT 'paid',created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP)");
    @mysqli_query($conn,"ALTER TABLE marketing_pages MODIFY course_id INT NULL");
    @mysqli_query($conn,"ALTER TABLE marketing_pages ADD COLUMN page_type VARCHAR(20) NOT NULL DEFAULT 'course'");
    @mysqli_query($conn,"ALTER TABLE marketing_pages ADD COLUMN base_price DECIMAL(10,2) NULL");
    @mysqli_query($conn,"ALTER TABLE marketing_pages ADD COLUMN offer_price DECIMAL(10,2) NULL");
    @mysqli_query($conn,"ALTER TABLE marketing_pages ADD COLUMN offer_minutes INT NULL");
    @mysqli_query($conn,"ALTER TABLE marketing_pages ADD COLUMN session_starts_at DATETIME NULL");
    @mysqli_query($conn,"ALTER TABLE marketing_pages ADD COLUMN join_url VARCHAR(500) NULL");
    @mysqli_query($conn,"ALTER TABLE marketing_pages ADD COLUMN booking_mode VARCHAR(10) NOT NULL DEFAULT 'paid'");
    @mysqli_query($conn,"ALTER TABLE marketing_pages ADD COLUMN benefits_heading VARCHAR(255) NULL");
    @mysqli_query($conn,"ALTER TABLE marketing_pages ADD COLUMN benefits_subheading TEXT NULL");
    @mysqli_query($conn,"ALTER TABLE marketing_pages ADD COLUMN benefits_json LONGTEXT NULL");
}
function ly_marketing_upload_image($field, &$error) {
    if(empty($_FILES[$field])||(int)$_FILES[$field]['error']===UPLOAD_ERR_NO_FILE)return '';
    if((int)$_FILES[$field]['error']!==UPLOAD_ERR_OK){$error='Photo upload nahi ho paya.';return '';}
    if((int)$_FILES[$field]['size']>5*1024*1024){$error='Har photo adhiktam 5 MB ki ho sakti hai.';return '';}
    $allowed=array('image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp');$mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES[$field]['tmp_name']);
    if(!isset($allowed[$mime])){$error='Photo JPG, PNG ya WebP me upload karein.';return '';}
    $dir='../uploads/marketing/';if(!is_dir($dir)&&!mkdir($dir,0755,true)){$error='Photo folder nahi ban paya.';return '';}
    $name='benefit_'.time().'_'.bin2hex(random_bytes(6)).'.'.$allowed[$mime];
    if(!move_uploaded_file($_FILES[$field]['tmp_name'],$dir.$name)){$error='Photo upload nahi ho paya.';return '';}
    return 'uploads/marketing/'.$name;
}
function ly_marketing_slug($value) {
    $slug=trim(preg_replace('/-+/','-',preg_replace('/[^a-z0-9]+/','-',strtolower(trim((string)$value)))),'-');
    return $slug!==''?$slug:'page-'.time();
}
function ly_marketing_upload_video(&$error) {
    if(empty($_FILES['video'])||(int)$_FILES['video']['error']!==UPLOAD_ERR_OK){$error='MP4 या WebM video upload करना जरूरी है।';return '';}
    if((int)$_FILES['video']['size']>100*1024*1024){$error='Video अधिकतम 100 MB का हो सकता है।';return '';}
    $allowed=array('video/mp4'=>'mp4','video/webm'=>'webm');$mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES['video']['tmp_name']);
    if(!isset($allowed[$mime])){$error='केवल असली MP4 या WebM video upload करें।';return '';}
    $dir='../uploads/marketing/';if(!is_dir($dir)&&!mkdir($dir,0755,true)){$error='Video folder नहीं बन पाया।';return '';}
    $name='m_'.time().'_'.bin2hex(random_bytes(6)).'.'.$allowed[$mime];
    if(!move_uploaded_file($_FILES['video']['tmp_name'],$dir.$name)){$error='Video upload नहीं हो पाया।';return '';}
    return 'uploads/marketing/'.$name;
}
