<?php
session_start();
if (empty($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}
http_response_code(404);
header('Content-Type: text/plain; charset=UTF-8');
exit('Programs popup has been removed.');
