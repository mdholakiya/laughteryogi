<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin_post();

$id = (int)($_POST['id'] ?? 0);
if ($id < 1) { http_response_code(400); exit('Invalid page'); }
$page = ly_find_marketing_page($id);
if (!$page) ly_redirect('marketing');

if (!ly_delete_marketing_page($id, $page)) { http_response_code(500); exit('Marketing page could not be deleted completely. Nothing was removed.'); }
ly_redirect('marketing?deleted=1');
