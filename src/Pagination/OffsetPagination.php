<?php

declare(strict_types=1);

namespace Yiisoft\Yii\DataView\Pagination;

use BackedEnum;
use InvalidArgumentException;
use Stringable;
use Yiisoft\Data\Paginator\PageToken;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Paginator\PaginatorInterface;
use Yiisoft\Html\Html;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Widget\Widget;
use Yiisoft\Yii\DataView\BaseListView;
use Yiisoft\Yii\DataView\HtmlHelper;

use function array_key_exists;
use function max;
use function min;

/**
 * Widget for rendering {@see OffsetPaginator}.
 *
 * @implements PaginationWidgetInterface<OffsetPaginator>
 */
final class OffsetPagination extends Widget implements PaginationWidgetInterface
{
    use PaginationContextTrait;

    private ?OffsetPaginator $paginator = null;

    private bool $showOnSinglePage = false;

    /**
     * @psalm-var non-empty-string|null
     */
    private ?string $containerTag = 'nav';
    /** @var array<string, mixed> */
    private array $containerAttributes = [];

    /**
     * @psalm-var non-empty-string|null
     */
    private ?string $listTag = null;
    /** @var array<string, mixed> */
    private array $listAttributes = [];

    /**
     * @psalm-var non-empty-string|null
     */
    private ?string $itemTag = null;
    /** @var array<string, mixed> */
    private array $itemAttributes = [];
    private ?string $currentItemClass = null;
    private ?string $disabledItemClass = null;

    /** @var array<string, mixed> */
    private array $linkAttributes = [];
    /** @var array<string, mixed> */
    private array $currentLinkAttributes = [];
    /** @var array<string, mixed> */
    private array $disabledLinkAttributes = [];

    private string|Stringable|null $labelPrevious = '⟨';
    private string|Stringable|null $labelNext = '⟩';
    private string|Stringable|null $labelFirst = '⟪';
    private string|Stringable|null $labelLast = '⟫';

    private ?string $ariaLabelNav = 'Pagination';
    private ?string $ariaLabelFirst = 'First page';
    private ?string $ariaLabelPrevious = 'Previous page';
    private ?string $ariaLabelNext = 'Next page';
    private ?string $ariaLabelLast = 'Last page';
    private ?string $ariaLabelPage = 'Page {page}';

    private int $maxNavLinkCount = 10;

    /**
     * Creates a new instance with the specified paginator and context.
     *
     * @param OffsetPaginator $paginator The paginator to use.
     * @param string $urlPattern URL pattern for page links. Must contain {@see PaginationContext::URL_PLACEHOLDER}.
     * @param string $firstPageUrl URL used on the first page.
     * @param bool $accessibility Whether to add `aria-current`, `aria-disabled`, `aria-label` and, on disabled
     * items, `role="link"` attributes automatically.
     * @param TranslatorInterface|null $translator Translator used for the `aria-label` texts. When `null`, the
     * English defaults are emitted as is.
     * @param string $translationCategory Category used with the translator.
     *
     * @return self New instance with the specified paginator and context.
     */
    public static function create(
        OffsetPaginator $paginator,
        string $urlPattern,
        string $firstPageUrl,
        bool $accessibility = false,
        ?TranslatorInterface $translator = null,
        string $translationCategory = BaseListView::DEFAULT_TRANSLATION_CATEGORY,
    ): self {
        return self::widget()
            ->paginator($paginator)
            ->context(
                new PaginationContext(
                    $urlPattern,
                    $urlPattern,
                    $firstPageUrl,
                    $accessibility,
                    $translator,
                    $translationCategory,
                ),
            );
    }

    /**
     * @inheritDoc
     *
     * @throws PaginatorNotSupportedException If paginator is not a {@see OffsetPaginator}.
     */
    public function paginator(PaginatorInterface $paginator): static
    {
        /** @psalm-suppress DocblockTypeContradiction, NoValue */
        if (!$paginator instanceof OffsetPaginator) {
            throw new PaginatorNotSupportedException($paginator);
        }

        $new = clone $this;
        $new->paginator = $paginator;
        return $new;
    }

    public function showOnSinglePage(bool $show = true): self
    {
        $new = clone $this;
        $new->showOnSinglePage = $show;
        return $new;
    }

    public function containerTag(?string $tag): self
    {
        if ($tag === '') {
            throw new InvalidArgumentException('Tag name cannot be empty.');
        }

        $new = clone $this;
        $new->containerTag = $tag;
        return $new;
    }

    /**
     * Sets the container element attributes.
     *
     * @param array<string, mixed> $attributes HTML attributes for the container element.
     *
     * @return self New instance with the specified container attributes.
     */
    public function containerAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->containerAttributes = $attributes;
        return $new;
    }

    public function listTag(?string $tag): self
    {
        if ($tag === '') {
            throw new InvalidArgumentException('Tag name cannot be empty.');
        }

        $new = clone $this;
        $new->listTag = $tag;
        return $new;
    }

    /**
     * Sets the list element attributes.
     *
     * @param array<string, mixed> $attributes HTML attributes for the list element.
     *
     * @return self New instance with the specified list attributes.
     */
    public function listAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->listAttributes = $attributes;
        return $new;
    }

    public function itemTag(?string $tag): self
    {
        if ($tag === '') {
            throw new InvalidArgumentException('Tag name cannot be empty.');
        }

        $new = clone $this;
        $new->itemTag = $tag;
        return $new;
    }

    /**
     * Sets the item element attributes.
     *
     * @param array<string, mixed> $attributes HTML attributes for the item elements.
     *
     * @return self New instance with the specified item attributes.
     */
    public function itemAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->itemAttributes = $attributes;
        return $new;
    }

    public function currentItemClass(?string $class): self
    {
        $new = clone $this;
        $new->currentItemClass = $class;
        return $new;
    }

    public function disabledItemClass(?string $class): self
    {
        $new = clone $this;
        $new->disabledItemClass = $class;
        return $new;
    }

    /**
     * Sets the link attributes.
     *
     * @param array<string, mixed> $attributes HTML attributes for the page links.
     *
     * @return self New instance with the specified link attributes.
     */
    public function linkAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->linkAttributes = $attributes;
        return $new;
    }

    /**
     * Adds HTML attributes to the existing link attributes.
     *
     * @param array<string, mixed> $attributes HTML attributes to merge with the existing link attributes.
     *
     * @return self New instance with the added link attributes.
     */
    public function addLinkAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->linkAttributes = array_merge($new->linkAttributes, $attributes);
        return $new;
    }

    /**
     * Set new link classes.
     *
     * The classes are applied to each link (the `a` element, or the `span` element that replaces it when
     * a first/previous/next/last control is disabled).
     *
     * Multiple classes can be set by passing them as separate arguments. `null` values are filtered out
     * automatically.
     *
     * @param BackedEnum|string|null ...$class One or more CSS class names to use. Pass `null` to skip a class.
     * @return self
     */
    public function linkClass(BackedEnum|string|null ...$class): self
    {
        $new = clone $this;
        $new->linkAttributes['class'] = [];
        Html::addCssClass($new->linkAttributes, $class);
        return $new;
    }

    /**
     * Adds one or more CSS classes to the existing classes of each link (the `a` element, or the `span` element
     * that replaces it when a first/previous/next/last control is disabled).
     *
     * Multiple classes can be added by passing them as separate arguments. `null` values are filtered out
     * automatically.
     *
     * @param BackedEnum|string|null ...$class One or more CSS class names to add. Pass `null` to skip adding a class.
     * @return self A new instance with the specified CSS classes added to existing ones.
     */
    public function addLinkClass(BackedEnum|string|null ...$class): self
    {
        $new = clone $this;
        Html::addCssClass($new->linkAttributes, $class);
        return $new;
    }

    /**
     * Sets HTML attributes for the current page link, layered on top of {@see linkAttributes()}.
     *
     * @param array<string, mixed> $attributes HTML attributes for the current page link.
     */
    public function currentLinkAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->currentLinkAttributes = $attributes;
        return $new;
    }

    public function currentLinkClass(?string $class): self
    {
        $new = clone $this;
        $new->currentLinkAttributes['class'] = [];
        Html::addCssClass($new->currentLinkAttributes, $class);
        return $new;
    }

    /**
     * Sets HTML attributes for a disabled control, layered on top of {@see linkAttributes()}.
     *
     * @param array<string, mixed> $attributes HTML attributes for the `span` element of a disabled control.
     */
    public function disabledLinkAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->disabledLinkAttributes = $attributes;
        return $new;
    }

    /**
     * Sets the CSS class for a disabled control.
     *
     * @param string|null $class The CSS class for the `span` element of a disabled control.
     */
    public function disabledLinkClass(?string $class): self
    {
        $new = clone $this;
        $new->disabledLinkAttributes['class'] = [];
        Html::addCssClass($new->disabledLinkAttributes, $class);
        return $new;
    }

    public function labelPrevious(string|Stringable|null $label): self
    {
        $new = clone $this;
        $new->labelPrevious = $label;
        return $new;
    }

    public function labelNext(string|Stringable|null $label): self
    {
        $new = clone $this;
        $new->labelNext = $label;
        return $new;
    }

    public function labelFirst(string|Stringable|null $label): self
    {
        $new = clone $this;
        $new->labelFirst = $label;
        return $new;
    }

    public function labelLast(string|Stringable|null $label): self
    {
        $new = clone $this;
        $new->labelLast = $label;
        return $new;
    }

    /**
     * Sets the `aria-label` of the `nav` container. Pass `null` to omit it.
     *
     * The value is applied only when accessibility is enabled and only when `aria-label` is not already present
     * in {@see containerAttributes()}. When rendered via `GridView`/`ListView`, it is translated.
     *
     * @param string|null $label The `aria-label` for the `nav` container.
     *
     * @return self New instance with the specified `nav` `aria-label`.
     */
    public function ariaLabelNav(?string $label): self
    {
        $new = clone $this;
        $new->ariaLabelNav = $label;
        return $new;
    }

    /**
     * Sets the `aria-label` of the "first page" link. Pass `null` to omit it.
     *
     * The value is applied only when accessibility is enabled and only when `aria-label` is not already present
     * in {@see linkAttributes()}. When rendered via `GridView`/`ListView`, it is translated.
     *
     * @param string|null $label The `aria-label` for the "first page" link.
     *
     * @return self New instance with the specified first link `aria-label`.
     */
    public function ariaLabelFirst(?string $label): self
    {
        $new = clone $this;
        $new->ariaLabelFirst = $label;
        return $new;
    }

    /**
     * Sets the `aria-label` of the "previous page" link. Pass `null` to omit it.
     *
     * The value is applied only when accessibility is enabled and only when `aria-label` is not already present
     * in {@see linkAttributes()}. When rendered via `GridView`/`ListView`, it is translated.
     *
     * @param string|null $label The `aria-label` for the "previous page" link.
     *
     * @return self New instance with the specified previous link `aria-label`.
     */
    public function ariaLabelPrevious(?string $label): self
    {
        $new = clone $this;
        $new->ariaLabelPrevious = $label;
        return $new;
    }

    /**
     * Sets the `aria-label` of the "next page" link. Pass `null` to omit it.
     *
     * The value is applied only when accessibility is enabled and only when `aria-label` is not already present
     * in {@see linkAttributes()}. When rendered via `GridView`/`ListView`, it is translated.
     *
     * @param string|null $label The `aria-label` for the "next page" link.
     *
     * @return self New instance with the specified next link `aria-label`.
     */
    public function ariaLabelNext(?string $label): self
    {
        $new = clone $this;
        $new->ariaLabelNext = $label;
        return $new;
    }

    /**
     * Sets the `aria-label` of the "last page" link. Pass `null` to omit it.
     *
     * The value is applied only when accessibility is enabled and only when `aria-label` is not already present
     * in {@see linkAttributes()}. When rendered via `GridView`/`ListView`, it is translated.
     *
     * @param string|null $label The `aria-label` for the "last page" link.
     *
     * @return self New instance with the specified last link `aria-label`.
     */
    public function ariaLabelLast(?string $label): self
    {
        $new = clone $this;
        $new->ariaLabelLast = $label;
        return $new;
    }

    /**
     * Sets the `aria-label` of the numbered page links. Pass `null` to omit it.
     *
     * The `{page}` placeholder is replaced with the page number. The value is applied only when accessibility is
     * enabled and only when `aria-label` is not already present in {@see linkAttributes()}. When rendered via
     * `GridView`/`ListView`, it is translated.
     *
     * @param string|null $label The `aria-label` for the numbered page links.
     *
     * @return self New instance with the specified page link `aria-label`.
     */
    public function ariaLabelPage(?string $label): self
    {
        $new = clone $this;
        $new->ariaLabelPage = $label;
        return $new;
    }

    /**
     * Return a new instance with a max nav link count.
     *
     * @param int $value Max nav link count.
     */
    public function maxNavLinkCount(int $value): self
    {
        $new = clone $this;
        $new->maxNavLinkCount = $value;
        return $new;
    }

    public function render(): string
    {
        if (!$this->showOnSinglePage && !$this->getPaginator()->isPaginationRequired()) {
            return '';
        }

        $result = '';

        $context = $this->getContext();

        if ($this->containerTag !== null) {
            $containerAttributes = $this->containerAttributes;
            if (
                $context->accessibility
                && $this->ariaLabelNav !== null
                && !array_key_exists('aria-label', $containerAttributes)
            ) {
                $containerAttributes['aria-label'] = $context->translate($this->ariaLabelNav);
            }
            $result .= Html::openTag($this->containerTag, $containerAttributes) . "\n";
        }
        if ($this->listTag !== null) {
            $result .= Html::openTag($this->listTag, $this->listAttributes) . "\n";
        }

        $items = $this->renderItems();

        $result .= implode("\n", $items);

        if ($this->listTag !== null) {
            $result .= "\n" . Html::closeTag($this->listTag);
        }
        if ($this->containerTag !== null) {
            $result .= "\n" . Html::closeTag($this->containerTag);
        }

        return $result;
    }

    /**
     * @return list<Stringable>
     */
    private function renderItems(): array
    {
        $paginator = $this->getPaginator();
        $currentPage = $paginator->getCurrentPage();
        $totalPages = $paginator->getTotalPages();
        [$beginPage, $endPage] = $this->getPageRange($currentPage, $totalPages);

        $items = [];

        if ($this->labelFirst !== null) {
            $items[] = $this->renderItem(
                label: $this->labelFirst,
                url: $currentPage === 1 ? null : $this->createUrl(PageToken::next('1')),
                isCurrent: false,
                ariaLabel: $this->ariaLabelFirst,
            );
        }

        if ($this->labelPrevious !== null) {
            $items[] = $this->renderItem(
                label: $this->labelPrevious,
                url: $currentPage === 1
                    ? null
                    : $this->createUrl(PageToken::next((string) max($currentPage - 1, 1))),
                isCurrent: false,
                ariaLabel: $this->ariaLabelPrevious,
            );
        }

        $page = $beginPage;
        do {
            $items[] = $this->renderItem(
                label: (string) $page,
                url: $this->createUrl(PageToken::next((string) $page)),
                isCurrent: $page === $currentPage,
                ariaLabel: $this->ariaLabelPage,
                ariaLabelParameters: ['page' => (string) $page],
            );
        } while (++$page <= $endPage);

        if ($this->labelNext !== null) {
            $items[] = $this->renderItem(
                label: $this->labelNext,
                url: $currentPage === $totalPages
                    ? null
                    : $this->createUrl(PageToken::next((string) min($currentPage + 1, $totalPages))),
                isCurrent: false,
                ariaLabel: $this->ariaLabelNext,
            );
        }

        if ($this->labelLast !== null) {
            $items[] = $this->renderItem(
                label: $this->labelLast,
                url: $currentPage === $totalPages ? null : $this->createUrl(PageToken::next((string) $totalPages)),
                isCurrent: false,
                ariaLabel: $this->ariaLabelLast,
            );
        }

        return $items;
    }

    /**
     * @param string|null $url The item URL, or `null` when the control is disabled. A disabled control is rendered as
     * a `span` instead of an `a` element.
     * @param array $ariaLabelParameters Parameters for the aria-label translation.
     *
     * @psalm-param array<string, string|Stringable> $ariaLabelParameters
     */
    private function renderItem(
        string|Stringable $label,
        ?string $url,
        bool $isCurrent,
        ?string $ariaLabel,
        array $ariaLabelParameters = [],
    ): Stringable {
        $isDisabled = $url === null;
        $context = $this->getContext();
        $linkAttributes = $this->linkAttributes;
        if ($isDisabled) {
            $linkAttributes = HtmlHelper::mergeAttributes($linkAttributes, $this->disabledLinkAttributes);
        }
        if ($isCurrent) {
            $linkAttributes = HtmlHelper::mergeAttributes($linkAttributes, $this->currentLinkAttributes);
        }
        if ($context->accessibility) {
            $defaults = [];
            if ($ariaLabel !== null && !array_key_exists('aria-label', $linkAttributes)) {
                $defaults['aria-label'] = $context->translate($ariaLabel, $ariaLabelParameters);
            }
            if ($isDisabled) {
                $defaults['role'] = 'link';
                $defaults['aria-disabled'] = 'true';
            }
            if ($isCurrent) {
                $defaults['aria-current'] = 'page';
            }
            $linkAttributes = array_merge($defaults, $linkAttributes);
        }
        /** @var array<string, mixed> $linkAttributes */
        $element = $isDisabled
            ? Html::span($label, $linkAttributes)
            : Html::a($label, $url, $linkAttributes);

        if ($this->itemTag === null) {
            return $element;
        }

        $attributes = $this->itemAttributes;
        if ($isDisabled) {
            Html::addCssClass($attributes, $this->disabledItemClass);
        }
        if ($isCurrent) {
            Html::addCssClass($attributes, $this->currentItemClass);
        }
        return Html::tag($this->itemTag, $element, $attributes);
    }

    /**
     * @psalm-return array<int, int>
     */
    private function getPageRange(int $currentPage, int $totalPages): array
    {
        $beginPage = max(1, $currentPage - (int) ($this->maxNavLinkCount / 2));

        if (($endPage = $beginPage + $this->maxNavLinkCount - 1) >= $totalPages) {
            $endPage = $totalPages;
            $beginPage = max(1, $endPage - $this->maxNavLinkCount + 1);
        }

        if ($totalPages !== 0 && $currentPage > $totalPages) {
            throw new InvalidArgumentException('Current page must be less than or equal to total pages.');
        }

        return [$beginPage, $endPage];
    }

    /**
     * @param PageToken $pageToken Token for the page.
     * @return string Created URL.
     */
    private function createUrl(PageToken $pageToken): string
    {
        $context = $this->getContext();
        return $pageToken->value === '1'
            ? $context->firstPageUrl
            : $context->createUrl($pageToken);
    }

    private function getPaginator(): OffsetPaginator
    {
        return $this->paginator ?? throw new PaginatorNotSetException();
    }
}
