<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();

ly_render('admin/dashboard', ly_admin_dashboard_counts(), null);
