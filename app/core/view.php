<?php
// Renders a page from app/views inside a layout (header + footer).
// Example: ly_render('public/about', ['pageTitle' => 'Our Story']);

function ly_render(string $view, array $data = [], string $layout = 'public'): void {
    extract($data, EXTR_SKIP);
    $conn = ly_db();
    require LY_APP_DIR.'/views/layouts/'.$layout.'/header.php';
    require LY_APP_DIR.'/views/'.$view.'.php';
    require LY_APP_DIR.'/views/layouts/'.$layout.'/footer.php';
}
