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
