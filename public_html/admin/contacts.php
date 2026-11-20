<?php
require_once dirname(__DIR__, 2).'/backend/bootstrap.php';
ly_require_admin();

ly_render('admin/contacts', ['csrf' => ly_admin_csrf(), 'groups' => ly_grouped_leads()], null);
