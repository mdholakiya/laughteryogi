<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();

ly_render('admin/payments', ['csrf' => ly_admin_csrf(), 'payments' => ly_admin_payments()], null);
