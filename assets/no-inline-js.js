/**
 * Delegated `change` listener for widgets that render a marker attribute instead of an inline `onChange`/
 * `onchange` handler when `Yiisoft\Yii\DataView\UseInlineJsInterface::useInlineJs()` is disabled.
 */
document.addEventListener('change', (event) => {
    const target = event.target;

    if (!(target instanceof Element)) {
        return;
    }

    // SelectPageSize / InputPageSize: redirect to the URL for the selected page size
    if (target.hasAttribute('data-yii-dataview-page-size-onchange')) {
        window.location.href = target.value === target.dataset.defaultPageSize
            ? target.dataset.defaultUrl
            : target.dataset.urlPattern.replace('YII-DATAVIEW-PAGE-SIZE-PLACEHOLDER', target.value);
        return;
    }

    // SliderPageSize: the slider's value is a position in the list of sizes; redirect to the URL for that size
    if (target.hasAttribute('data-yii-dataview-page-size-slider')) {
        const size = target.dataset.pageSizes.split(',')[target.value];
        window.location.href = size == target.dataset.defaultPageSize
            ? target.dataset.defaultUrl
            : target.dataset.urlPattern.replaceAll('YII-DATAVIEW-PAGE-SIZE-PLACEHOLDER', size);
        return;
    }

    // SliderPagination: redirect to the URL for the chosen page
    if (target.hasAttribute('data-yii-dataview-pagination-slider')) {
        window.location.href = target.value == 1
            ? target.dataset.firstPageUrl
            : target.dataset.urlPattern.replaceAll('YII-DATAVIEW-PAGE-PLACEHOLDER', target.value);
        return;
    }

    // DropdownFilter: submit the filter form
    if (target.hasAttribute('data-yii-dataview-dropdown-filter-onchange')) {
        target.form?.submit();
    }
});

/**
 * Delegated `input` listener for the sliders: while the thumb is dragged only the read-out beside it changes. The page
 * is requested when the thumb is let go, which is the `change` event above.
 */
document.addEventListener('input', (event) => {
    const target = event.target;

    if (!(target instanceof Element)) {
        return;
    }

    // SliderPageSize: show the size at the thumb's position
    if (target.hasAttribute('data-yii-dataview-page-size-slider')) {
        target.nextElementSibling.value = target.dataset.pageSizes.split(',')[target.value];
        return;
    }

    // SliderPagination: show "page / total"
    if (target.hasAttribute('data-yii-dataview-pagination-slider')) {
        target.nextElementSibling.value = target.value + ' / ' + target.max;
    }
});
