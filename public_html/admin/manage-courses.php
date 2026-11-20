<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();

ly_render('admin/manage-courses', ['csrf' => ly_admin_csrf(), 'courses' => ly_admin_courses()], null);
