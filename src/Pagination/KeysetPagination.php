<?php

declare(strict_types=1);

namespace Yiisoft\Yii\DataView\Pagination;

use BackedEnum;
use InvalidArgumentException;
use Stringable;
use Yiisoft\Data\Paginator\KeysetPaginator;
use Yiisoft\Data\Paginator\PaginatorInterface;
use Yiisoft\Html\Html;
use Yiisoft\Translator\TranslatorInterface;
use Yiisoft\Widget\Widget;
use Yiisoft\Yii\DataView\BaseListView;
use Yiisoft\Yii\DataView\HtmlHelper;

use function array_key_exists;

/**
 * Widget for rendering {@see KeysetPaginator}.
 *
 * @implements PaginationWidgetInterface<KeysetPaginator>
 */
final class KeysetPagination extends Widget implements PaginationWidgetInterface
{
    use PaginationContextTrait;

    private ?KeysetPaginator $paginator = null;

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
    private ?string $disabledItemClass = null;

    /** @var array<string, mixed> */
    private array $linkAttributes = [];
    /** @var array<string, mixed> */
    private array $disabledLinkAttributes = [];

    private string|Stringable $labelPrevious = '⟨';
    private string|Stringable $labelNext = '⟩';

    private ?string $ariaLabelNav = 'Pagination';
    private ?string $ariaLabelPrevious = 'Previous page';
    private ?string $ariaLabelNext = 'Next page';

    /**
     * Creates a new instance with the specified paginator and context.
     *
     * @param KeysetPaginator $paginator The paginator to use.
     * @param string $nextUrlPattern URL pattern for next page links. Must contain {@see PaginationContext::URL_PLACEHOLDER}.
     * @param string $previousUrlPattern URL pattern for previous page links. Must contain {@see PaginationContext::URL_PLACEHOLDER}.
     * @param bool $accessibility Whether to add the `aria-disabled`, `aria-label` and, on disabled items,
     * `role="link"` attributes automatically.
     * @param TranslatorInterface|null $translator Translator used for the `aria-label` texts. When `null`, the
     * English defaults are emitted as is.
     * @param string $translationCategory Category used with the translator.
     *
     * @return self New instance with the specified paginator and context.
     */
    public static function create(
        KeysetPaginator $paginator,
        string $nextUrlPattern,
        string $previousUrlPattern,
        bool $accessibility = false,
        ?TranslatorInterface $translator = null,
        string $translationCategory = BaseListView::DEFAULT_TRANSLATION_CATEGORY,
    ): self {
        return self::widget()
            ->paginator($paginator)
            ->context(
                new PaginationContext(
                    $nextUrlPattern,
                    $previousUrlPattern,
                    '',
                    $accessibility,
                    $translator,
                    $translationCategory,
                ),
            );
    }

    /**
     * @inheritDoc
     *
     * @throws PaginatorNotSupportedException If paginator is not a {@see KeysetPaginator}.
     */
    public function paginator(PaginatorInterface $paginator): static
    {
        /** @psalm-suppress DocblockTypeContradiction, NoValue */
        if (!$paginator instanceof KeysetPaginator) {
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

    /**
     * Sets the container tag name.
     *
     * @param string|null $tag The tag name for the container element.
     * Common values: 'nav', 'div'. Use `null` to omit the container.
     *
     * @throws InvalidArgumentException If tag name is empty.
     *
     * @return self New instance with the specified container tag.
     */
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

    /**
     * Sets the list tag name.
     *
     * @param string|null $tag The tag name for the list element.
     * Common values: 'ul', 'div'. Use `null` to omit the list container.
     *
     * @throws InvalidArgumentException if tag name is empty.
     *
     * @return self New instance with the specified list tag.
     */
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

    /**
     * Sets the item tag name that wraps the "previous"/"next" control.
     *
     * @param string|null $tag The tag name for the item elements.
     * Common values: 'li', 'div'. Use `null` to omit item containers.
     *
     * @throws InvalidArgumentException if tag name is empty.
     *
     * @return self New instance with the specified item tag.
     */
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

    /**
     * Sets the CSS class for disabled item elements.
     *
     * @param string|null $class The CSS class for disabled items.
     *
     * @return self New instance with the specified disabled item class.
     */
    public function disabledItemClass(?string $class): self
    {
        $new = clone $this;
        $new->disabledItemClass = $class;
        return $new;
    }

    /**
     * Sets the link attributes.
     *
     * @param array<string, mixed> $attributes HTML attributes for the "previous"/"next" control.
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
     * Set new link classes.
     *
     * The classes are applied to the "previous"/"next" control — the `a` element, or the `span` element that
     * replaces it when the control is disabled.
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
        $attributes = $new->linkAttributes;
        Html::addCssClass($attributes, $class);
        /** @var array<string, mixed> $attributes */
        $new->linkAttributes = $attributes;
        return $new;
    }

    /**
     * Adds one or more CSS classes to the existing classes of the "previous"/"next" control.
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
        $attributes = $new->linkAttributes;
        Html::addCssClass($attributes, $class);
        /** @var array<string, mixed> $attributes */
        $new->linkAttributes = $attributes;
        return $new;
    }

    /**
     * Sets HTML attributes for a disabled "previous"/"next" control, layered on top of {@see linkAttributes()}.
     *
     * @param array<string, mixed> $attributes HTML attributes for the `span` element of a disabled control.
     *
     * @return self New instance with the specified disabled link attributes.
     */
    public function disabledLinkAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->disabledLinkAttributes = $attributes;
        return $new;
    }

    /**
     * Sets the CSS class for a disabled "previous"/"next" control.
     *
     * A disabled control ("previous" on the first page, "next" on the last page) is rendered as a `span` element.
     *
     * @param string|null $class The CSS class for the `span` element of a disabled control.
     *
     * @return self New instance with the specified disabled link class.
     */
    public function disabledLinkClass(?string $class): self
    {
        $new = clone $this;
        $new->disabledLinkAttributes['class'] = [];
        $attributes = $new->disabledLinkAttributes;
        Html::addCssClass($attributes, $class);
        /** @var array<string, mixed> $attributes */
        $new->disabledLinkAttributes = $attributes;
        return $new;
    }

    /**
     * Sets the label for the previous page link.
     *
     * @param string|Stringable $label The label for the previous page link.
     *
     * @return self New instance with the specified previous label.
     */
    public function labelPrevious(string|Stringable $label): self
    {
        $new = clone $this;
        $new->labelPrevious = $label;
        return $new;
    }

    /**
     * Sets the label for the next page link.
     *
     * @param string|Stringable $label The label for the next page link.
     *
     * @return self New instance with the specified next label.
     */
    public function labelNext(string|Stringable $label): self
    {
        $new = clone $this;
        $new->labelNext = $label;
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
     * Renders the pagination controls.
     *
     * @throws PaginatorNotSetException If paginator is not set.
     * @return string The rendered HTML pagination controls.
     */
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

        $paginator = $this->getPaginator();
        $previousToken = $paginator->getPreviousToken();
        $nextToken = $paginator->getNextToken();
        $result .= $this->renderItem(
            $this->labelPrevious,
            $previousToken === null ? null : $context->createUrl($previousToken),
            $this->ariaLabelPrevious,
        )
            . "\n"
            . $this->renderItem(
                $this->labelNext,
                $nextToken === null ? null : $context->createUrl($nextToken),
                $this->ariaLabelNext,
            );

        if ($this->listTag !== null) {
            $result .= "\n" . Html::closeTag($this->listTag);
        }
        if ($this->containerTag !== null) {
            $result .= "\n" . Html::closeTag($this->containerTag);
        }

        return $result;
    }

    /**
     * Renders a single pagination item (previous or next).
     *
     * @param string|Stringable $label The item label.
     * @param string|null $url The item URL, or `null` when the item is disabled. A disabled item is rendered as
     * a `span` instead of an `a` element.
     * @param string|null $ariaLabel The untranslated `aria-label` for the item link, or null to omit it.
     *
     * @return Stringable The rendered HTML for the pagination item.
     */
    private function renderItem(
        string|Stringable $label,
        ?string $url,
        ?string $ariaLabel,
    ): Stringable {
        $isDisabled = $url === null;
        $context = $this->getContext();
        $linkAttributes = $this->linkAttributes;
        if ($isDisabled) {
            $linkAttributes = HtmlHelper::mergeAttributes($linkAttributes, $this->disabledLinkAttributes);
        }
        if ($context->accessibility) {
            $defaults = [];
            if ($ariaLabel !== null && !array_key_exists('aria-label', $linkAttributes)) {
                $defaults['aria-label'] = $context->translate($ariaLabel);
            }
            if ($isDisabled) {
                $defaults['role'] = 'link';
                $defaults['aria-disabled'] = 'true';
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
        return Html::tag($this->itemTag, $element, $attributes);
    }

    /**
     * Gets the keyset paginator instance.
     *
     * @throws PaginatorNotSetException If paginator is not set.
     *
     * @return KeysetPaginator The keyset paginator instance.
     */
    private function getPaginator(): KeysetPaginator
    {
        return $this->paginator ?? throw new PaginatorNotSetException();
    }
}
