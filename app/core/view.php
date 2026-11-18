<?php
// Renders a page from app/views inside a layout (header + footer).
// Example: ly_render('public/about', ['pageTitle' => 'Our Story']);
// Pass $layout = null for views that are a complete HTML page on their own.

function ly_render(string $view, array $data = [], ?string $layout = 'public'): void {
    extract($data, EXTR_SKIP);
    if ($layout !== null) require LY_APP_DIR.'/views/layouts/'.$layout.'/header.php';
    require LY_APP_DIR.'/views/'.$view.'.php';
    if ($layout !== null) require LY_APP_DIR.'/views/layouts/'.$layout.'/footer.php';
}
