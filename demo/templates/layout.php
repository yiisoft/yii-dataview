<?php

declare(strict_types=1);

use Demo\Url;
use Yiisoft\Html\Html;

/**
 * @var string $content
 * @var string $title
 * @var string $view
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= Html::encode($title) ?> — Yii DataView Demo</title>
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4">
    <div class="container">
        <a class="navbar-brand" href="<?= Url::to('grid') ?>">Yii DataView Demo</a>
        <div class="navbar-nav flex-row gap-2">
            <a class="nav-link<?= $view === 'grid' ? ' active' : '' ?>" href="<?= Url::to('grid') ?>">GridView</a>
            <a class="nav-link<?= $view === 'list' ? ' active' : '' ?>" href="<?= Url::to('list') ?>">ListView</a>
            <a
                class="nav-link<?= $view === 'detail' ? ' active' : '' ?>"
                href="<?= Url::to('detail', ['id' => 1]) ?>"
            >DetailView</a>
        </div>
    </div>
</nav>
<main class="container pb-5">
    <?= $content ?>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
