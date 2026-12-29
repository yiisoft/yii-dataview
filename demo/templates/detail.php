<?php

declare(strict_types=1);

use Demo\Data;
use Demo\Url;
use Yiisoft\Html\Html;
use Yiisoft\Yii\DataView\DetailView\DataField;
use Yiisoft\Yii\DataView\DetailView\DetailView;
use Yiisoft\Yii\DataView\DetailView\GetValueContext;

$id = $_GET['id'] ?? null;
$product = is_string($id) ? Data::product((int) $id) : null;
if ($product === null) {
    http_response_code(404);
}
?>
<?php if ($product === null): ?>
    <h1 class="mb-2">DetailView</h1>
    <div class="alert alert-warning">
        Product not found. <a href="<?= Url::to('grid') ?>" class="alert-link">Back to the GridView demo</a>.
    </div>
<?php else: ?>
    <h1 class="mb-2">
        DetailView <span class="text-secondary fs-4">#<?= Html::encode((string) $product['id']) ?></span>
    </h1>
    <p class="lead text-secondary">
        Single record rendered with <code>DetailView</code>, <code>DataField</code> and the
        <code>bootstrap5</code> theme, including custom labels and value formatting.
    </p>
    <div class="card">
        <div class="card-body">
            <?= DetailView::widget()
                ->data($product)
                ->fields(
                    new DataField('id', 'ID'),
                    new DataField('name', 'Name'),
                    new DataField('category', 'Category'),
                    new DataField(
                        property: 'price',
                        label: 'Price',
                        value: static fn(GetValueContext $context): string => '$'
                            . number_format((float) $context->data['price'], 2),
                    ),
                    new DataField('stock', 'Stock'),
                    new DataField(
                        label: 'Status',
                        value: static fn(GetValueContext $context): string => $context->data['status'] === 'active'
                            ? 'Active'
                            : 'Inactive',
                    ),
                    new DataField('created_at', 'Created'),
                )
                ->render() ?>
        </div>
    </div>
    <p class="mt-3">
        <a href="<?= Url::to('grid') ?>">← Back to grid</a> · <a href="<?= Url::to('list') ?>">Back to list</a>
    </p>
<?php endif; ?>
