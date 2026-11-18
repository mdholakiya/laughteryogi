<?php
require_once dirname(__DIR__, 2).'/app/bootstrap.php';
ly_require_admin_post();

ly_delete_payment((int)($_POST['id'] ?? 0));
ly_redirect('payments.php');
