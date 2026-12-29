# Yii DataView Change Log

## 1.3.1 under development

- New #373: Add `SliderPagination` and `SliderPageSize` widgets that use a range input, with delegated JavaScript for strict CSP (@rossaddison)
- Bug #372: Clarify PHP type annotations for HTML attributes and widget configuration (@rossaddison, @vjik)

## 1.3.0 September 15, 2026

- New #359: Add `GridView::keepColumnAttributesInEmptyCell()` to keep column body cell attributes on empty cells (@vjik)
- New #360: Add `GridView::filterRowAttributes()`, and `filterAttributes` and `filterClass` parameters to `DataColumn`
  to set HTML attributes and a CSS class for filter cells (@vjik)
- New #361: Add `GridView` methods `sortableHeaderClass()`, `sortableHeaderAscClass()`, `sortableHeaderDescClass()`,
  `sortableLinkAscClass()` and `sortableLinkDescClass()` to configure CSS classes for sortable column headers and 
  links (@vjik)
- New #362: Add `GridView::captionAttributes()` method and `$attributes` parameter to `GridView::caption()` to set
  HTML attributes for the `caption` tag (@vjik)
- New #367: Add `OffsetPagination::currentLinkAttributes()` and `disabledLinkAttributes()`, and
  `KeysetPagination::disabledLinkAttributes()` to set HTML attributes for the current page link or a disabled
  control, layered on top of `linkAttributes()` (@vjik)
- New #369: Add `BaseListView::accessibility()` that opts into automatically added accessibility attributes:
  `scope="col"` and `aria-sort` on `GridView` header cells, `scope="row"` on row header cells, and `aria-current`,
  `aria-disabled`, `aria-label` and `role="link"` on pagination links — and a `rowHeader` parameter to `DataColumn`
  that renders the column's body cells as `<th>` row headers (@vjik)
- New #369: Add `ariaLabelNav()`, `ariaLabelFirst()`, `ariaLabelPrevious()`, `ariaLabelNext()`, `ariaLabelLast()` and
  `ariaLabelPage()` methods to `OffsetPagination`, and `ariaLabelNav()`, `ariaLabelPrevious()` and `ariaLabelNext()`
  to `KeysetPagination`, to set `aria-label` on the `nav` container and page links (@vjik)
- New #369: Add `$accessibility`, `$translator` and `$translationCategory` parameters to the `PaginationContext`
  constructor and to `OffsetPagination::create()` and `KeysetPagination::create()`, and a
  `PaginationContext::translate()` method (@vjik)
- Enh #358: Make dependency container in `GridView` constructor optional (@vjik)
- Bug #363: Render disabled `KeysetPagination` controls ("previous" on the first page, "next" on the last page) as
  `span` elements instead of `a` elements without an `href` (@vjik)
- Bug #364: Render disabled `OffsetPagination` controls ("first"/"previous" on the first page, "next"/"last" on the
  last page) as `span` elements instead of clickable `a` elements (@vjik)
- Bug #365: Keep `GridView` and column header cell attributes when a column renders no header (@vjik)

## 1.2.0 September 02, 2026

- New #347, #352: Add `prepareDataReader()` to reuse filtered data reader (@samdark, @vjik)
- New #355: Add `UseInlineJsInterface::useInlineJs()` to `DropdownFilter`, `SelectPageSize` and
  `InputPageSize`, and `BaseListView::useInlineJs()` to override it for every rendered widget, so their
  `onChange`/`onchange` handler can be replaced with the shipped `no-inline-js.js` script (@vjik)
- Enh #338: Pass `DataContext` to `callable` buttons in `ActionColumn` (@vjik)

## 1.1.0 March 21, 2026

- New #329: Add caption support for GridView (@Roc755)
- Enh #328: Explicitly import constants in "use" section (@mspirkov)
- Enh #331: Bump minimal `yiisoft/html` version to `3.13` and add support for `^4.0` (@vjik)

## 1.0.0 December 14, 2025

- Initial release.
