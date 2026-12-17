<?php
// Files uploaded by the admin under public_html/uploads/<folder>.

function ly_upload_dir(string $folder): string {
    $dir = LY_PUBLIC_DIR.'/uploads/'.$folder;
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    return $dir;
}

// Deletes uploads/<folder>/<filename>, refusing anything outside that folder.
function ly_delete_upload(string $folder, $filename): void {
    $filename = basename((string) $filename);
    $base = realpath(LY_PUBLIC_DIR.'/uploads/'.$folder);
    if (!$base || $filename === '') return;
    $target = realpath($base.DIRECTORY_SEPARATOR.$filename);
    if ($target && is_file($target) && strpos($target, $base.DIRECTORY_SEPARATOR) === 0) @unlink($target);
}

// Blocks direct web access to an uploads folder (its files are sent through PHP after a login check).
function ly_protect_upload_dir(string $folder): string {
    $dir = ly_upload_dir($folder);
    if (!is_file($dir.'/.htaccess')) @file_put_contents($dir.'/.htaccess', "Require all denied\n");
    return $dir;
}

// Largest upload the server accepts, in bytes (smaller of upload_max_filesize and post_max_size).
function ly_server_upload_limit(): int {
    $bytes = function (string $value): int {
        $value = trim($value);
        $number = (float)$value;
        switch (strtolower(substr($value, -1))) {
            case 'g': $number *= 1024;
            case 'm': $number *= 1024;
            case 'k': $number *= 1024;
        }
        return (int)$number;
    };
    $limits = array_filter([$bytes((string)ini_get('upload_max_filesize')), $bytes((string)ini_get('post_max_size'))]);
    return $limits ? min($limits) : 0;
}

// True when a POST was bigger than post_max_size: PHP then drops the whole form.
function ly_post_too_large(): bool {
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
}

// Saves an uploaded lesson video (MP4, MOV or WebM, up to 2 GB) into uploads/lesson-videos.
// Returns [file name, error message]; both empty when no file was chosen.
function ly_save_lesson_video(array $upload): array {
    if (empty($upload['name'])) return ['', ''];
    $limitMb = (int)floor(ly_server_upload_limit() / 1048576);
    $error = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);
    if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) return ['', "This video is too big for the server (maximum $limitMb MB). Please make it smaller or use a YouTube link."];
    $tmp = (string)($upload['tmp_name'] ?? '');
    if ($error !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)) return ['', 'The video could not be uploaded. Please try again.'];
    $size = (int)($upload['size'] ?? 0);
    if ($size < 1024 || $size > 2 * 1024 * 1024 * 1024) return ['', 'Please upload a video file up to 2 GB.'];
    $head = '';
    if ($handle = @fopen($tmp, 'rb')) { $head = (string)fread($handle, 12); fclose($handle); }
    if (substr($head, 4, 4) === 'ftyp') $ext = 'mp4';
    elseif (substr($head, 0, 4) === "\x1A\x45\xDF\xA3") $ext = 'webm';
    else return ['', 'Please upload an MP4, MOV or WebM video file.'];
    $name = 'lesson-'.bin2hex(random_bytes(12)).'.'.$ext;
    if (!@move_uploaded_file($tmp, ly_protect_upload_dir('lesson-videos').'/'.$name)) return ['', 'The video could not be saved. Please check folder permissions.'];
    return [$name, ''];
}

// Sends a file with HTTP range support (needed for video seeking and PDF viewers), then exits.
function ly_stream_file(string $file, string $mime, string $downloadName): void {
    $size = filesize($file);
    $start = 0;
    $end = $size - 1;
    $status = 200;
    if (!empty($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $match)) {
        if ($match[1] !== '') $start = (int)$match[1];
        if ($match[2] !== '') $end = min((int)$match[2], $size - 1);
        if ($match[1] === '' && $match[2] !== '') { $length = min((int)$match[2], $size); $start = $size - $length; $end = $size - 1; }
        if ($start > $end || $start >= $size) { header('Content-Range: bytes */'.$size); http_response_code(416); exit; }
        $status = 206;
    }
    @set_time_limit(0);
    while (ob_get_level()) ob_end_clean();
    http_response_code($status);
    header('Content-Type: '.$mime);
    header('Content-Disposition: inline; filename="'.$downloadName.'"');
    header('Accept-Ranges: bytes');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-cache, must-revalidate');
    if ($status === 206) header('Content-Range: bytes '.$start.'-'.$end.'/'.$size);
    header('Content-Length: '.($end - $start + 1));
    $handle = fopen($file, 'rb');
    fseek($handle, $start);
    $remaining = $end - $start + 1;
    while ($remaining > 0 && !feof($handle)) {
        $chunk = fread($handle, min(65536, $remaining));
        if ($chunk === false) break;
        echo $chunk;
        flush();
        $remaining -= strlen($chunk);
        if (connection_aborted()) break;
    }
    fclose($handle);
    exit;
}

// ---- Home page reels (public files under uploads/reels and uploads/reel-covers) ----

const LY_REEL_MAX_MB = 100;

// Public upload folder where PHP and other scripts can never run (files are only videos/images).
function ly_public_media_dir(string $folder): string {
    $dir = ly_upload_dir($folder);
    if (!is_file($dir.'/.htaccess')) @file_put_contents($dir.'/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php\\d?|phtml|phar|pl|py|cgi|sh|html?|svg)$\">\n    Require all denied\n</FilesMatch>\n");
    return $dir;
}

// Saves an uploaded reel video. Returns [filename, error]; ['', ''] when no file was chosen.
function ly_save_reel_video(array $upload): array {
    if (empty($upload['name'])) return ['', ''];
    $limitMb = min(LY_REEL_MAX_MB, (int)floor(ly_server_upload_limit() / 1048576));
    $error = (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE);
    if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) return ['', "This video is too big (maximum $limitMb MB). Please make it smaller or use a YouTube link."];
    $tmp = (string)($upload['tmp_name'] ?? '');
    if ($error !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)) return ['', 'The video could not be uploaded. Please try again.'];
    $size = (int)($upload['size'] ?? 0);
    if ($size < 1024) return ['', 'This video file is empty or damaged.'];
    if ($size > $limitMb * 1048576) return ['', "This video is too big (maximum $limitMb MB). Please make it smaller or use a YouTube link."];
    $head = '';
    if ($handle = @fopen($tmp, 'rb')) { $head = (string)fread($handle, 12); fclose($handle); }
    if (substr($head, 4, 4) === 'ftyp') $ext = 'mp4';
    elseif (substr($head, 0, 4) === "\x1A\x45\xDF\xA3") $ext = 'webm';
    else return ['', 'Please upload an MP4, MOV or WebM video file.'];
    $name = 'reel-'.bin2hex(random_bytes(10)).'.'.$ext;
    if (!@move_uploaded_file($tmp, ly_public_media_dir('reels').'/'.$name)) return ['', 'The video could not be saved. Please check folder permissions.'];
    return [$name, ''];
}

// Saves an optional cover picture (JPG, PNG or WebP up to 5 MB). Returns [filename, error].
function ly_save_reel_cover(array $upload): array {
    if (empty($upload['name']) || (int)($upload['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return ['', ''];
    $tmp = (string)($upload['tmp_name'] ?? '');
    if ((int)$upload['error'] !== UPLOAD_ERR_OK || $tmp === '' || !is_uploaded_file($tmp)) return ['', 'The cover picture could not be uploaded. Please try again (max 5 MB).'];
    if ((int)($upload['size'] ?? 0) > 5 * 1048576) return ['', 'The cover picture must be 5 MB or smaller.'];
    $info = @getimagesize($tmp);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) return ['', 'The cover must be a JPG, PNG or WebP picture.'];
    $name = 'cover-'.bin2hex(random_bytes(10)).'.'.$types[$info[2]];
    if (!@move_uploaded_file($tmp, ly_public_media_dir('reel-covers').'/'.$name)) return ['', 'The cover picture could not be saved.'];
    return [$name, ''];
}
