<?php

declare(strict_types=1);

namespace Yiisoft\Yii\DataView\Pagination;

use Stringable;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Paginator\PaginatorInterface;
use Yiisoft\Html\Html;
use Yiisoft\Widget\Widget;
use Yiisoft\Yii\DataView\UseInlineJsInterface;
use Yiisoft\Yii\DataView\UseInlineJsTrait;

use function array_key_exists;
use function array_merge;
use function max;
use function min;
use function urlencode;
use function str_replace;

/**
 * Widget that renders an {@see OffsetPaginator} as a slider: previous and next links with a range input between them
 * that the user drags to move through the pages. The page is loaded when the user lets go of the thumb, not while
 * dragging, so one drag is one request. The links are the way to move one page at a time, and the only way to move when
 * JavaScript is off.
 *
 * The widget draws no orientation of its own. A range input can be laid out along the vertical axis with CSS
 * (`writing-mode: vertical-lr`), so the same markup serves a vertical strip on a phone held upright and a horizontal bar
 * on one held sideways.
 *
 * Written against the same contracts as {@see OffsetPagination}, and for the same PHP
 * versions as the rest of the package (8.1 and above).
 *
 * The paginator is accepted as any {@see PaginatorInterface} by type, and rejected at run time unless it is an
 * {@see OffsetPaginator}, the same as the upstream offset widget.
 *
 * @implements PaginationWidgetInterface<PaginatorInterface>
 */
final class SliderPagination extends Widget implements PaginationWidgetInterface, UseInlineJsInterface
{
    use PaginationContextTrait;
    use UseInlineJsTrait;

    /**
     * Name of the attribute that marks the slider for the delegated JavaScript, used when inline JavaScript is off.
     */
    public const DELEGATED_MARKER = 'data-yii-dataview-pagination-slider';

    /**
     * @var OffsetPaginator<array-key, array<array-key, mixed>|object>|null
     */
    private ?OffsetPaginator $paginator = null;
    private bool $showOnSinglePage = false;

    /** @var array<string, mixed> */
    private array $containerAttributes = [];
    /** @var array<string, mixed> */
    private array $sliderAttributes = [];
    /** @var array<string, mixed> */
    private array $outputAttributes = [];
    /** @var array<string, mixed> */
    private array $linkAttributes = [];
    /** @var array<string, mixed> */
    private array $disabledLinkAttributes = [];

    private string|Stringable $labelPrevious = '⟨';
    private string|Stringable $labelNext = '⟩';

    private ?string $ariaLabelNav = 'Pagination';
    private ?string $ariaLabelSlider = 'Page';
    private ?string $ariaLabelPrevious = 'Previous page';
    private ?string $ariaLabelNext = 'Next page';

    /**
     * @inheritDoc
     *
     * @throws PaginatorNotSupportedException If the paginator is not an {@see OffsetPaginator}.
     */
    public function paginator(PaginatorInterface $paginator): static
    {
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

    /**
     * Sets the attributes of the `nav` tag that wraps the previous link, the slider, and the next link.
     *
     * @param array<string, mixed> $attributes
     */
    public function containerAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->containerAttributes = $attributes;
        return $new;
    }

    /**
     * Sets the attributes of the range input.
     *
     * @param array<string, mixed> $attributes
     */
    public function sliderAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->sliderAttributes = $attributes;
        return $new;
    }

    /**
     * Sets the attributes of the `output` tag that shows "page / total" next to the slider.
     *
     * @param array<string, mixed> $attributes
     */
    public function outputAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->outputAttributes = $attributes;
        return $new;
    }

    /**
     * Sets the attributes of the previous and next controls.
     *
     * @param array<string, mixed> $attributes
     */
    public function linkAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->linkAttributes = $attributes;
        return $new;
    }

    /**
     * Sets the attributes added to a previous or next control that cannot be used, layered on top of
     * {@see linkAttributes()}.
     *
     * @param array<string, mixed> $attributes
     */
    public function disabledLinkAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->disabledLinkAttributes = $attributes;
        return $new;
    }

    public function labelPrevious(string|Stringable $label): self
    {
        $new = clone $this;
        $new->labelPrevious = $label;
        return $new;
    }

    public function labelNext(string|Stringable $label): self
    {
        $new = clone $this;
        $new->labelNext = $label;
        return $new;
    }

    /**
     * Sets the `aria-label` of the `nav` tag. Pass `null` to omit it. Applied only when accessibility is enabled in the
     * context, and not when `aria-label` is already present in {@see containerAttributes()}.
     */
    public function ariaLabelNav(?string $label): self
    {
        $new = clone $this;
        $new->ariaLabelNav = $label;
        return $new;
    }

    /**
     * Sets the `aria-label` of the range input. Pass `null` to omit it. Applied only when accessibility is enabled in
     * the context, and not when `aria-label` is already present in {@see sliderAttributes()}.
     */
    public function ariaLabelSlider(?string $label): self
    {
        $new = clone $this;
        $new->ariaLabelSlider = $label;
        return $new;
    }

    public function ariaLabelPrevious(?string $label): self
    {
        $new = clone $this;
        $new->ariaLabelPrevious = $label;
        return $new;
    }

    public function ariaLabelNext(?string $label): self
    {
        $new = clone $this;
        $new->ariaLabelNext = $label;
        return $new;
    }

    public function render(): string
    {
        $paginator = $this->getPaginator();
        if (!$this->showOnSinglePage && !$paginator->isPaginationRequired()) {
            return '';
        }

        $context = $this->getContext();
        $totalPages = max(1, $paginator->getTotalPages());
        $currentPage = min($paginator->getCurrentPage(), $totalPages);

        $containerAttributes = $this->containerAttributes;
        if (
            $context->accessibility
            && $this->ariaLabelNav !== null
            && !array_key_exists('aria-label', $containerAttributes)
        ) {
            $containerAttributes['aria-label'] = $context->translate($this->ariaLabelNav);
        }

        return Html::tag('nav', '', $containerAttributes)
            ->encode(false)
            ->content(
                $this->renderControl(
                    $this->labelPrevious,
                    $currentPage === 1 ? null : $this->url($currentPage - 1),
                    $this->ariaLabelPrevious,
                ),
                $this->renderSlider($currentPage, $totalPages),
                $this->renderControl(
                    $this->labelNext,
                    $currentPage === $totalPages ? null : $this->url($currentPage + 1),
                    $this->ariaLabelNext,
                ),
            )
            ->render();
    }

    private function renderSlider(int $currentPage, int $totalPages): string
    {
        $context = $this->getContext();

        $attributes = array_merge($this->sliderAttributes, [
            'min' => 1,
            'max' => $totalPages,
            'step' => 1,
            'data-url-pattern' => $context->nextUrlPattern,
            'data-first-page-url' => $context->firstPageUrl,
        ]);
        if (
            $context->accessibility
            && $this->ariaLabelSlider !== null
            && !array_key_exists('aria-label', $attributes)
        ) {
            $attributes['aria-label'] = $context->translate($this->ariaLabelSlider);
        }
        if ($this->useInlineJs) {
            // oninput only moves the "page / total" beside the thumb; onchange, fired on release, loads the page
            $attributes['oninput'] = 'this.nextElementSibling.value = this.value + " / " + this.max';
            $attributes['onchange'] = 'window.location.href = this.value == 1 ? this.dataset.firstPageUrl'
                . ' : this.dataset.urlPattern.replaceAll("' . PaginationContext::URL_PLACEHOLDER . '", this.value)';
        } else {
            $attributes[self::DELEGATED_MARKER] = true;
        }

        return Html::input('range', null, (string) $currentPage, $attributes)->render()
            . Html::tag('output', $currentPage . ' / ' . $totalPages, $this->outputAttributes)->render();
    }

    /**
     * @param string|null $url The URL, or `null` when the control cannot be used. Such a control is a `span`, not a link.
     */
    private function renderControl(string|Stringable $label, ?string $url, ?string $ariaLabel): string
    {
        $context = $this->getContext();
        $isDisabled = $url === null;

        $attributes = $this->linkAttributes;
        if ($isDisabled) {
            $attributes = array_merge($attributes, $this->disabledLinkAttributes);
        }
        if ($context->accessibility) {
            $defaults = [];
            if ($ariaLabel !== null && !array_key_exists('aria-label', $attributes)) {
                $defaults['aria-label'] = $context->translate($ariaLabel);
            }
            if ($isDisabled) {
                $defaults['role'] = 'link';
                $defaults['aria-disabled'] = 'true';
            }
            $attributes = array_merge($defaults, $attributes);
        }

        return $isDisabled
            ? Html::span($label, $attributes)->render()
            : Html::a($label, $url, $attributes)->render();
    }

    private function url(int $page): string
    {
        $context = $this->getContext();

        return $page === 1
            ? $context->firstPageUrl
            : str_replace(PaginationContext::URL_PLACEHOLDER, urlencode((string) $page), $context->nextUrlPattern);
    }

    /**
     * @return OffsetPaginator<array-key, array<array-key, mixed>|object>
     */
    private function getPaginator(): OffsetPaginator
    {
        return $this->paginator ?? throw new PaginatorNotSetException();
    }
}
