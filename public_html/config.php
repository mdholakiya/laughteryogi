<?php
// Bridge for pages that still use `require 'config.php'`: loads the shared app and exposes $conn.
require_once dirname(__DIR__).'/app/bootstrap.php';
$conn = ly_db();
