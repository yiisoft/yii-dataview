<?php

declare(strict_types=1);

use Demo\Data;
use Demo\QueryUrlParameterProvider;
use Demo\Url;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Html\Html;
use Yiisoft\Yii\DataView\ListView\ListView;

/**
 * @var QueryUrlParameterProvider $urlParameterProvider
 */

$dataReader = (new OffsetPaginator(Data::reader(['name' => 'asc'])))->withPageSize(6);

$list = ListView::widget()
    ->id('list-view')
    ->dataReader($dataReader)
    ->urlCreator(Url::creator('list'))
    ->urlParameterProvider($urlParameterProvider)
    ->pageSizeConstraint([3, 6, 12])
    ->listTag('div')
    ->listAttributes(['class' => 'list-group mb-3'])
    ->itemTag('div')
    ->itemAttributes(['class' => 'list-group-item'])
    ->itemView(static function (array $data): string {
        $id = Html::encode((string) $data['id']);
        $name = Html::encode($data['name']);
        $category = Html::encode($data['category']);
        $priceText = '$' . number_format((float) $data['price'], 2);
        $url = Url::to('detail', ['id' => $data['id']]);
        $status = $data['status'] === 'active'
            ? '<span class="badge text-bg-success">Active</span>'
            : '<span class="badge text-bg-danger">Inactive</span>';

        return <<<HTML
            <div class="d-flex align-items-center gap-3">
                <div class="flex-grow-1">
                    <a class="fw-semibold text-decoration-none" href="$url">$name</a>
                    <div class="small text-secondary">#{$id} · {$category} · {$priceText}</div>
                </div>
                $status
            </div>
            HTML;
    });
?>
<h1 class="mb-2">ListView</h1>
<p class="lead text-secondary">
    Paginated list rendered with <code>ListView</code>, a custom <code>itemView</code> closure and the
    <code>bootstrap5</code> theme. Records are sorted by name on the data reader, and the page size can be changed below.
</p>
<?= $list ?>
