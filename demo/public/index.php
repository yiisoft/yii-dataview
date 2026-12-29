<?php

declare(strict_types=1);

use Demo\QueryUrlParameterProvider;
use Demo\Url;
use Yiisoft\Widget\WidgetFactory;

require dirname(__DIR__, 2) . '/vendor/autoload.php';
require dirname(__DIR__) . '/src/Data.php';
require dirname(__DIR__) . '/src/QueryUrlParameterProvider.php';
require dirname(__DIR__) . '/src/Url.php';

WidgetFactory::initialize(
    themes: require dirname(__DIR__, 2) . '/config/widgets-themes.php',
    defaultTheme: 'bootstrap5',
);

$views = ['grid', 'list', 'detail'];
$view = $_GET['view'] ?? 'grid';
if (!is_string($view) || !in_array($view, $views, true)) {
    http_response_code(404);
    $view = 'not-found';
}

$urlParameterProvider = new QueryUrlParameterProvider();
$title = match ($view) {
    'grid' => 'GridView',
    'list' => 'ListView',
    'detail' => 'DetailView',
    default => 'Not Found',
};

$template = match ($view) {
    'grid' => dirname(__DIR__) . '/templates/grid.php',
    'list' => dirname(__DIR__) . '/templates/list.php',
    'detail' => dirname(__DIR__) . '/templates/detail.php',
    default => null,
};

if ($template === null) {
    $content = '<div class="alert alert-warning">'
        . '<h1 class="h4">Page not found</h1>'
        . '<p class="mb-0">The requested demo page does not exist. '
        . '<a href="' . Url::to('grid') . '">Go to the GridView demo</a>.</p>'
        . '</div>';
} else {
    ob_start();
    require $template;
    $content = (string) ob_get_clean();
}

require dirname(__DIR__) . '/templates/layout.php';
