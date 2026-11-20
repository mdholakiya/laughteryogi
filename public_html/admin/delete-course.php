<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin_post();

$id = (int)($_POST['id'] ?? 0);
if ($id > 0) ly_delete_course($id);
ly_redirect('manage-courses');
