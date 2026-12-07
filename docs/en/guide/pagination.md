# Pagination and page sizes

The [yiisoft/data](https://github.com/yiisoft/data), which is the source of data for data view widgets, provides two types of pagination:
offset-based and keyset-based. There are two corresponding widgets for rendering these: `OffsetPagination` and
`KeysetPagination`.

## Offset Pagination

[Offset pagination](https://github.com/yiisoft/data#offset-pagination) is the traditional pagination method that
uses page numbers and is the best suitable for not that many pages and not that many data changes.

```php
<?php
use Yiisoft\Yii\DataView\GridView\GridView;
?>

<?= GridView::widget()
    ->dataReader($paginator)
    ->offsetPaginationConfig([
        'listTag()' => ['ul'],
        'listAttributes()' => [['class' => 'pagination']],
        'itemTag()' => ['li'],
        'itemAttributes()' => [['class' => 'page-item']],
        'linkAttributes()' => [['class' => 'page-link']],
        'currentItemClass()' => ['active'],
        'disabledItemClass()' => ['disabled'],
    ])
?>
```

All configuration methods return a new immutable instance.

Visibility:

- `showOnSinglePage(bool $show = true)` - Show pagination even when all data fits on one page. Default: `false`
  (pagination is hidden when only one page exists).

Labels:

- `labelFirst(string|Stringable|null $label)` - Label for the "first page" link. Default: `'⟪'`. Pass `null` to hide
  this link.
- `labelLast(string|Stringable|null $label)` - Label for the "last page" link. Default: `'⟫'`. Pass `null` to hide
  this link.
- `labelPrevious(string|Stringable|null $label)` - Label for the "previous page" link. Default: `'⟨'`. Pass `null`
  to hide this link.
- `labelNext(string|Stringable|null $label)` - Label for the "next page" link. Default: `'⟩'`. Pass `null` to hide
  this link.

Navigation:

- `maxNavLinkCount(int $value)` - Maximum number of page number links to show. Default: `10`. When there are more pages
  than this limit, a sliding window of links is shown around the current page.

The first/previous/next/last controls have no URL when they are disabled (first/previous on the first page, next/last
on the last page) and are then rendered as a `<span>` instead of an `<a>` element.

CSS classes for current/disabled states:

- `currentItemClass(?string $class)` - CSS class added to the item tag (`itemTag`) of the current page.
- `disabledItemClass(?string $class)` - CSS class added to the item tag (`itemTag`) of a disabled control.
- `currentLinkClass(?string $class)` - CSS class added to the `<a>` tag of the current page link.
- `disabledLinkClass(?string $class)` - CSS class added to the `<span>` tag of a disabled control.

Link attributes:

- `linkAttributes(array $attributes)` - Set HTML attributes for each link, or for the `<span>` that replaces it on a
  disabled control (replaces existing attributes).
- `addLinkAttributes(array $attributes)` - Merge additional HTML attributes into existing link attributes.
- `linkClass(BackedEnum|string|null ...$class)` - Set CSS classes on each link (or the disabled `<span>`), replacing
  existing classes.
- `addLinkClass(BackedEnum|string|null ...$class)` - Add CSS classes to each link (or the disabled `<span>`) without
  removing existing ones.
- `currentLinkAttributes(array $attributes)` - Set HTML attributes for the current page link, layered on top of
  `linkAttributes()`.
- `disabledLinkAttributes(array $attributes)` - Set HTML attributes for the `<span>` tag of a disabled control,
  layered on top of `linkAttributes()`.

HTML structure:

The pagination markup is structured as "container > list > item > link". Each level can be customized or removed.

- `containerTag(?string $tag)` - Outer container tag. Default: `'nav'`. Pass `null` to remove the container.
- `containerAttributes(array $attributes)` - HTML attributes for the container tag.
- `listTag(?string $tag)` - Tag wrapping all pagination items. Default: `null` (no list wrapper). Common value: `'ul'`.
- `listAttributes(array $attributes)` - HTML attributes for the list tag.
- `itemTag(?string $tag)` - Tag wrapping each individual link (or the `<span>` of a disabled control). Default: `null`
  (no item wrapper). Common value: `'li'`.
- `itemAttributes(array $attributes)` - HTML attributes for item tags.

Example with Bootstrap 5 styling:

```php
<?php
use Yiisoft\Yii\DataView\GridView\GridView;
?>

<?= GridView::widget()
    ->dataReader($paginator)
    ->offsetPaginationConfig([
        'containerTag()' => ['nav'],
        'containerAttributes()' => [['aria-label' => 'Page navigation']],
        'listTag()' => ['ul'],
        'listAttributes()' => [['class' => 'pagination']],
        'itemTag()' => ['li'],
        'itemAttributes()' => [['class' => 'page-item']],
        'linkAttributes()' => [['class' => 'page-link']],
        'currentItemClass()' => ['active'],
        'disabledItemClass()' => ['disabled'],
        'labelFirst()' => ['First'],
        'labelLast()' => ['Last'],
        'labelPrevious()' => ['Previous'],
        'labelNext()' => ['Next'],
        'maxNavLinkCount()' => [5],
    ])
?>
```

## Keyset Pagination

[Keyset pagination](https://github.com/yiisoft/data#keyset-pagination) (also known as cursor pagination) uses
unique keys or tokens to navigate through data. It's more efficient for large datasets and provides consistent results
even when data changes between page loads.

```php
<?php
use Yiisoft\Yii\DataView\GridView\GridView;
?>

<?= GridView::widget()
    ->dataReader($paginator)
    ->keysetPaginationConfig([
        'listTag()' => ['ul'],
        'listAttributes()' => [['class' => 'pagination']],
        'itemTag()' => ['li'],
        'itemAttributes()' => [['class' => 'page-item']],
        'linkAttributes()' => [['class' => 'page-link']],
        'disabledItemClass()' => ['disabled'],
    ])
?>
```

Keyset pagination only shows "previous" and "next" links (no page numbers). All configuration methods return a new
immutable instance.

Visibility:

- `showOnSinglePage(bool $show = true)` - Show pagination even when all data fits on one page. Default: `false`.

Labels:

- `labelPrevious(string|Stringable $label)` - Label for the "previous page" link. Default: `'⟨'`.
- `labelNext(string|Stringable $label)` - Label for the "next page" link. Default: `'⟩'`.

A disabled control ("previous" on the first page, "next" on the last page) has no URL and is rendered as a `<span>`
instead of an `<a>` element.

CSS classes for disabled state:

- `disabledItemClass(?string $class)` - CSS class added to the item tag (`itemTag`) of a disabled control.
- `disabledLinkClass(?string $class)` - CSS class added to the `<span>` tag of a disabled control.

Link attributes:

- `linkAttributes(array $attributes)` - Set HTML attributes for each link, or the `<span>` that replaces it when
  disabled (replaces existing attributes).
- `linkClass(BackedEnum|string|null ...$class)` - Set CSS classes on each link (or the disabled `<span>`), replacing
  existing classes.
- `addLinkClass(BackedEnum|string|null ...$class)` - Add CSS classes to each link (or the disabled `<span>`) without
  removing existing ones.
- `disabledLinkAttributes(array $attributes)` - Set HTML attributes for the `<span>` tag of a disabled control,
  layered on top of `linkAttributes()`.

HTML structure:

- `containerTag(?string $tag)` - Outer container tag. Default: `'nav'`. Pass `null` to remove the container.
- `containerAttributes(array $attributes)` - HTML attributes for the container tag.
- `listTag(?string $tag)` - Tag wrapping all pagination items. Default: `null`. Common value: `'ul'`.
- `listAttributes(array $attributes)` - HTML attributes for the list tag.
- `itemTag(?string $tag)` - Tag wrapping each link (or the disabled `<span>`). Default: `null`. Common value: `'li'`.
- `itemAttributes(array $attributes)` - HTML attributes for item tags.

## Slider Pagination

`SliderPagination` is an alternative to `OffsetPagination` for touch screens, where a row of small page links is hard
to hit. It renders a "previous" link, a range input from the first to the last page, a read-out such as `2 / 18`, and a
"next" link. Dragging the thumb moves the read-out; the page is loaded when the thumb is released, so one drag is
one request. The "previous" and "next" links stay, so it still works with a click, with a keyboard and, as plain links,
without JavaScript.

It supports `OffsetPaginator` only, because a slider needs random access by page number. With any other paginator it
throws `PaginatorNotSupportedException`, as `OffsetPagination` does for a keyset paginator.

```php
<?php
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\Pagination\SliderPagination;
?>

<?= GridView::widget()
    ->dataReader($paginator)
    ->paginationWidget(
        SliderPagination::widget()
            ->sliderAttributes(['class' => 'form-range'])
            ->containerAttributes(['class' => 'd-flex align-items-center gap-2'])
    )
?>
```

The widget draws no orientation of its own. A range input can be laid out along the vertical axis with CSS
(`writing-mode: vertical-lr`), so the same markup can serve a vertical strip on a phone held upright and a horizontal bar
on one held sideways. The package ships no CSS.

Methods (all return a new immutable instance):

- `showOnSinglePage(bool $show = true)` - Show the slider even when all data fits on one page. Default: `false`.
- `containerAttributes(array $attributes)` - HTML attributes for the `<nav>` that wraps the controls.
- `sliderAttributes(array $attributes)` - HTML attributes for the range input.
- `outputAttributes(array $attributes)` - HTML attributes for the `<output>` that shows "page / total".
- `linkAttributes(array $attributes)` - HTML attributes for the "previous" and "next" controls.
- `disabledLinkAttributes(array $attributes)` - HTML attributes added to a control that cannot be used, layered on top
  of `linkAttributes()`.
- `labelPrevious(string|Stringable $label)` - Label for the "previous" control. Default: `'⟨'`.
- `labelNext(string|Stringable $label)` - Label for the "next" control. Default: `'⟩'`.
- `ariaLabelNav(?string $label)`, `ariaLabelSlider(?string $label)`, `ariaLabelPrevious(?string $label)`,
  `ariaLabelNext(?string $label)` - The `aria-label` of each part, applied when accessibility is enabled. Pass `null` to
  omit one.
- `useInlineJs(bool $enabled)` - See [CSP and inline JavaScript](csp.md). With `false` the range input gets the marker
  attribute `data-yii-dataview-pagination-slider` and the delegated script moves the page.

At the first page the "previous" control, and at the last page the "next" control, has no URL and is rendered as a
`<span>` instead of an `<a>` element.

## Accessibility

Both pagination widgets render an HTML `nav` landmark, and — when accessibility is enabled (via the view's
`accessibility()` method or the `$accessibility` argument of `create()`) — set `aria-current` /
`aria-disabled` on the page links and an `aria-label` on the `nav` container and every link. See the
[Accessibility](accessibility.md#pagination) guide for details, for how to translate or override those
attributes, and for what you should still provide yourself.

## Page sizes

By default, page size is fixed, but you can configure it to be dynamic.

> [!note]
> Some page size widgets use inline JavaScript, which may cause issues under a strict Content-Security-Policy.
> See [CSP and inline JavaScript](csp.md) for details.

### Page size constraint

The `pageSizeConstraint()` method on GridView/ListView controls what page sizes users are allowed to pick. It accepts
several types of values:

- **`true`** (default) — The page size is fixed at the default value. Users cannot change it. The page size widget
  is not rendered.
- **`false`** — Any page size value is allowed. Useful with `InputPageSize` where the user types a number.
- **`int`** — Sets a maximum page size. Users can pick any value from 1 up to this number. Useful with `InputPageSize`.
- **`array`** (list of integers) — A specific list of page sizes to choose from, e.g. `[10, 20, 50, 100]`. Works
  with `SelectPageSize` to show a dropdown. The `SelectPageSize` widget will only render when the array contains
  at least 2 values.

### Page size wrapper options

These methods are on `GridView` / `ListView`:

- `pageSizeWidget(?PageSizeWidgetInterface $widget)` - Set the page size widget instance. When `null`, the default
  depends on the `pageSizeConstraint`: `array` constraint uses `SelectPageSize`, `int` or `false` constraint uses
  `InputPageSize`, `true` constraint (fixed page size) renders nothing.
- `pageSizeTag(?string $tag)` - Wrapper tag around the page size control. Default: `'div'`. Pass `null` to remove
  the wrapper.
- `pageSizeAttributes(array $attributes)` - HTML attributes for the wrapper tag.
- `pageSizeTemplate(?string $template)` - Template string. Use `{widget}` as a placeholder for the page size widget.
  Default: `'Results per page {widget}'`. Pass `null` or an empty string to hide the control entirely.

### SelectPageSize widget

`SelectPageSize` renders a `<select>` dropdown for choosing a page size from a predefined list. Pair it with an
array constraint:

```php
<?php
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\PageSize\SelectPageSize;
?>

<?= GridView::widget()
    ->dataReader($paginator)
    // Configure page size
    ->pageSizeConstraint([10, 20, 50, 100])
    ->pageSizeWidget(
        SelectPageSize::widget()
            ->addAttributes([
                'class' => 'form-select',
                'aria-label' => 'Items per page'
            ])
    )
    // Configure wrapper
    ->pageSizeTag('div')
    ->pageSizeAttributes([
        'class' => 'page-size-wrapper',
        'id' => 'page-size-control'
    ])
    // Configure template
    ->pageSizeTemplate(<<<HTML
        <label for="page-size-control">
            Show {widget} items per page
        </label>
    HTML)
?>
```

`SelectPageSize` methods:

- `attributes(array $attributes)` - Replace all HTML attributes on the `<select>` element.
- `addAttributes(array $attributes)` - Merge additional attributes into existing ones.

### InputPageSize widget

`InputPageSize` renders a text `<input>` for entering a page size value. Use it when you want the user to type a
number instead of picking from a list. It works well with an `int` (maximum) or `false` (any value) constraint:

```php
<?php
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\PageSize\InputPageSize;
?>

<?= GridView::widget()
    ->dataReader($paginator)
    // Allow any page size up to 200
    ->pageSizeConstraint(200)
    ->pageSizeWidget(
        InputPageSize::widget()
            ->addAttributes([
                'class' => 'form-control',
                'type' => 'number',
                'min' => '1',
                'max' => '200',
                'style' => 'width: 80px',
            ])
    )
    ->pageSizeTemplate('Show {widget} items per page')
?>
```

`InputPageSize` methods:

- `attributes(array $attributes)` - Replace all HTML attributes on the `<input>` element.
- `addAttributes(array $attributes)` - Merge additional attributes into existing ones.

### SliderPageSize widget

`SliderPageSize` renders a range input for choosing a page size from a predefined list, for touch screens where a
`<select>` is a small target. Pair it with an array constraint. The slider moves over the listed sizes as steps, so they
need not be evenly spaced, and the page is reloaded with the chosen size when the thumb is released. A read-out next to
the slider shows the size.

```php
<?php
use Yiisoft\Yii\DataView\GridView\GridView;
use Yiisoft\Yii\DataView\PageSize\SliderPageSize;
?>

<?= GridView::widget()
    ->dataReader($paginator)
    ->pageSizeConstraint([1, 3, 5, 25, 50, 100, 250])
    ->pageSizeWidget(SliderPageSize::widget())
    ->pageSizeTemplate('{widget}')
?>
```

The size in use is always one of the steps: when the paginator's size is not in the constraint it is added, so the thumb
never shows a size that is not in effect. When the constraint is not a list of at least two positive integers, nothing
is rendered.

With `popover()`, the slider is not always on show. A button with the size in effect opens it in a panel, using the
browser's own `popover` attribute, so it closes on a tap outside it or on Escape and the control takes one button's room
on a narrow screen. Where the panel appears is up to your stylesheet; the browser centres it until CSS anchors it to the
button.

```php
SliderPageSize::widget()->popover(true, 'my-page-size-panel')
```

Methods (all return a new immutable instance):

- `attributes(array $attributes)` - Replace all HTML attributes on the range input.
- `addAttributes(array $attributes)` - Merge additional attributes into existing ones.
- `containerAttributes(array $attributes)` - HTML attributes for the `<div>` around the controls.
- `outputAttributes(array $attributes)` - HTML attributes for the `<output>` that shows the size.
- `popover(bool $enabled = true, ?string $id = null)` - Put the slider in a panel that a button opens. The `id` must be
  unique on the page. Without one, the range input's own `id` with `-popover` added is used, or else a numbered
  `page-size-popover-N`, so that several sliders on one page do not share a panel.
- `toggleAttributes(array $attributes)` - HTML attributes for the button. Only used with `popover()`.
- `popoverAttributes(array $attributes)` - HTML attributes for the panel. Only used with `popover()`.
- `ariaLabel(?string $label)` - The `aria-label` of the range input. Default: `'Items per page'`. Pass `null` to omit it.
- `useInlineJs(bool $enabled)` - See [CSP and inline JavaScript](csp.md). With `false` the range input gets the marker
  attribute `data-yii-dataview-page-size-slider` and the delegated script reloads the page.
