<?php
require_once dirname(__DIR__).'/backend/bootstrap.php';

// Articles were removed; old article links open the Journal page.
ly_redirect('blog');
