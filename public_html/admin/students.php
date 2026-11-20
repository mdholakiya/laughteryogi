<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();

ly_render('admin/students', ['csrf' => ly_admin_csrf(), 'students' => ly_admin_students()], null);
