<?php

declare(strict_types=1);

use Demo\Data;
use Demo\QueryUrlParameterProvider;
use Demo\Url;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Yii\DataView\GridView\Column\ActionButton;
use Yiisoft\Yii\DataView\GridView\Column\ActionColumn;
use Yiisoft\Yii\DataView\GridView\Column\Base\DataContext;
use Yiisoft\Yii\DataView\GridView\Column\DataColumn;
use Yiisoft\Yii\DataView\GridView\GridView;

/**
 * @var QueryUrlParameterProvider $urlParameterProvider
 */

$categories = Data::categories();
$dataReader = (new OffsetPaginator(Data::reader(['id' => 'asc'])))->withPageSize(10);

$grid = GridView::widget()
    ->id('grid-view')
    ->dataReader($dataReader)
    ->urlCreator(Url::creator('grid'))
    ->urlParameterProvider($urlParameterProvider)
    ->pageSizeConstraint([5, 10, 20])
    ->columns(
        new DataColumn('id', 'ID'),
        new DataColumn('name', 'Name', filter: true),
        new DataColumn(
            property: 'category',
            header: 'Category',
            filter: array_combine($categories, $categories),
        ),
        new DataColumn(
            property: 'price',
            header: 'Price',
            content: static fn(array $data, DataContext $context): string => '$'
                . number_format((float) $data['price'], 2),
        ),
        new DataColumn('stock', 'Stock'),
        new DataColumn(
            property: 'status',
            header: 'Status',
            filter: [
                'active' => 'Active',
                'inactive' => 'Inactive',
            ],
            content: static fn(array $data, DataContext $context): string => $data['status'] === 'active'
                ? '<span class="badge text-bg-success">Active</span>'
                : '<span class="badge text-bg-danger">Inactive</span>',
            encodeContent: false,
        ),
        new DataColumn(property: 'created_at', header: 'Created'),
        new ActionColumn(
            header: 'Actions',
            template: '{view}',
            buttons: [
                'view' => new ActionButton(
                    content: 'View',
                    url: static fn(array $data, DataContext $context): string => Url::to(
                        'detail',
                        ['id' => $data['id']],
                    ),
                ),
            ],
        ),
    );
?>
<h1 class="mb-2">GridView</h1>
<p class="lead text-secondary">
    Sortable, filterable and paginated table rendered with <code>GridView</code> using the bundled
    <code>bootstrap5</code> theme. Try sorting by a column header, filtering by name/category/status,
    or changing the page size.
</p>
<?= $grid ?>
