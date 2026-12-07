<?php

declare(strict_types=1);

namespace Yiisoft\Yii\DataView\PageSize;

use Yiisoft\Html\Html;
use Yiisoft\Widget\Widget;
use Yiisoft\Yii\DataView\UseInlineJsInterface;
use Yiisoft\Yii\DataView\UseInlineJsTrait;

use function array_key_exists;
use function array_merge;
use function array_search;
use function array_unique;
use function count;
use function implode;
use function is_array;
use function is_int;
use function is_string;
use function sort;

/**
 * Widget that renders a slider (a range input) for choosing the page size.
 *
 * The allowed sizes are the array given as the page size constraint, e.g. `[1, 3, 5, 25, 50, 100, 250]`. The slider
 * moves over those sizes as steps, not over a continuous range, so the distances between them do not have to be equal.
 * The size in use is always one of the steps: when it is not in the constraint it is added, so the thumb never shows a
 * size that is not the one in effect. The page is reloaded with the chosen size when the user lets go of the thumb, not
 * while dragging.
 *
 * With {@see popover()} the slider is not always on show: a button with the size in effect opens it in a panel (the
 * browser's own `popover` attribute), which closes when the user taps outside it or presses Escape. Where the panel goes
 * is the stylesheet's business; the browser centres it until CSS anchors it to the button.
 *
 * Written against the same contracts as {@see SelectPageSize}, and for the same PHP
 * versions as the rest of the package (8.1 and above).
 */
final class SliderPageSize extends Widget implements PageSizeWidgetInterface, UseInlineJsInterface
{
    use PageSizeContextTrait;
    use UseInlineJsTrait;

    /**
     * Name of the attribute that marks the slider for the delegated JavaScript, used when inline JavaScript is off.
     */
    public const DELEGATED_MARKER = 'data-yii-dataview-page-size-slider';

    /** @var array<string, mixed> */
    private array $attributes = [];
    /** @var array<string, mixed> */
    private array $containerAttributes = [];
    /** @var array<string, mixed> */
    private array $outputAttributes = [];
    /** @var array<string, mixed> */
    private array $toggleAttributes = [];
    /** @var array<string, mixed> */
    private array $popoverAttributes = [];
    private bool $popover = false;
    private ?string $popoverId = null;
    private ?string $ariaLabel = 'Items per page';

    /**
     * Numbers the panels of the sliders that were given no id, so that two of them on one page do not share one.
     */
    private static int $popoverCounter = 0;

    /**
     * Adds a set of attributes to the existing attributes of the range input. Same named attributes are replaced.
     *
     * @param array<string, mixed> $attributes Name-value set of attributes.
     *
     * @return self New instance with added attributes.
     */
    public function addAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->attributes = array_merge($new->attributes, $attributes);
        return $new;
    }

    /**
     * Replaces the attributes of the range input with a new set.
     *
     * @param array<string, mixed> $attributes Name-value set of attributes.
     *
     * @return self New instance with replaced attributes.
     */
    public function attributes(array $attributes): self
    {
        $new = clone $this;
        $new->attributes = $attributes;
        return $new;
    }

    /**
     * Sets the attributes of the `div` that wraps the range input and the output showing the chosen size.
     *
     * @param array<string, mixed> $attributes Name-value set of attributes.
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
     * Sets the attributes of the `output` tag that shows the chosen size next to the slider.
     *
     * @param array<string, mixed> $attributes Name-value set of attributes.
     *
     * @return self New instance with the specified output attributes.
     */
    public function outputAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->outputAttributes = $attributes;
        return $new;
    }

    /**
     * Puts the slider in a panel that a button opens, instead of always showing it.
     *
     * @param bool $enabled Whether to use the panel.
     * @param string|null $id The `id` of the panel, which the button points at. It must be unique on the page. When
     * `null`, the `id` of the range input with `-popover` added is used, or, when the input has none, a numbered
     * `page-size-popover-N`, so that several sliders on one page do not share a panel.
     *
     * @return self New instance with the panel switched on or off.
     */
    public function popover(bool $enabled = true, ?string $id = null): self
    {
        $new = clone $this;
        $new->popover = $enabled;
        $new->popoverId = $id;
        return $new;
    }

    /**
     * Sets the attributes of the button that opens the panel. Only used with {@see popover()}.
     *
     * @param array<string, mixed> $attributes Name-value set of attributes.
     *
     * @return self New instance with the specified button attributes.
     */
    public function toggleAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->toggleAttributes = $attributes;
        return $new;
    }

    /**
     * Sets the attributes of the panel. Only used with {@see popover()}.
     *
     * @param array<string, mixed> $attributes Name-value set of attributes.
     *
     * @return self New instance with the specified panel attributes.
     */
    public function popoverAttributes(array $attributes): self
    {
        $new = clone $this;
        $new->popoverAttributes = $attributes;
        return $new;
    }

    /**
     * Sets the `aria-label` of the range input. Pass `null` to omit it. It is not applied when `aria-label` is already
     * present in {@see attributes()}.
     *
     * @param string|null $label The `aria-label`.
     *
     * @return self New instance with the specified `aria-label`.
     */
    public function ariaLabel(?string $label): self
    {
        $new = clone $this;
        $new->ariaLabel = $label;
        return $new;
    }

    /**
     * Renders the page size slider with the current context.
     *
     * @return string The rendered HTML, or an empty string when the constraint does not list at least two sizes.
     */
    public function render(): string
    {
        $context = $this->getContext();
        $sizes = $this->sizes($context);
        if (count($sizes) < 2) {
            return '';
        }

        // A size that is not positive is not added to the steps (see sizes()), so it has no position: the thumb, the
        // read-out and the button then show the first step together instead of the thumb and the read-out disagreeing.
        $position = array_search($context->currentValue, $sizes, true);
        if ($position === false) {
            $position = 0;
        }
        $shownSize = $sizes[$position];
        $attributes = array_merge($this->attributes, [
            'min' => 0,
            'max' => count($sizes) - 1,
            'step' => 1,
            'data-page-sizes' => implode(',', $sizes),
            'data-default-page-size' => $context->defaultValue,
            'data-url-pattern' => $context->urlPattern,
            'data-default-url' => $context->defaultUrl,
        ]);
        if ($this->ariaLabel !== null && !array_key_exists('aria-label', $attributes)) {
            $attributes['aria-label'] = $this->ariaLabel;
        }
        if ($this->useInlineJs) {
            // oninput only moves the number beside the thumb; onchange, fired on release, reloads the page
            $attributes['oninput'] = 'this.nextElementSibling.value = this.dataset.pageSizes.split(",")[this.value]';
            $attributes['onchange'] = 'var size = this.dataset.pageSizes.split(",")[this.value];'
                . ' window.location.href = size == this.dataset.defaultPageSize ? this.dataset.defaultUrl'
                . ' : this.dataset.urlPattern.replaceAll("' . PageSizeContext::URL_PLACEHOLDER . '", size)';
        } else {
            $attributes[self::DELEGATED_MARKER] = true;
        }

        $input = Html::input('range', null, (string) $position, $attributes);
        $output = Html::tag('output', (string) $shownSize, $this->outputAttributes);

        if (!$this->popover) {
            return Html::div()
                ->attributes($this->containerAttributes)
                ->content($input, $output)
                ->render();
        }

        $popoverId = $this->popoverId ?? $this->defaultPopoverId();
        $toggleAttributes = array_merge($this->toggleAttributes, ['popovertarget' => $popoverId]);
        if ($this->ariaLabel !== null && !array_key_exists('aria-label', $toggleAttributes)) {
            $toggleAttributes['aria-label'] = $this->ariaLabel . ': ' . $shownSize;
        }
        // type last: attributes() replaces all of them, and a button without a type submits the form it is in
        $toggle = Html::button((string) $shownSize)->attributes($toggleAttributes)->type('button');
        $panel = Html::div()
            ->attributes(array_merge($this->popoverAttributes, ['id' => $popoverId, 'popover' => true]))
            ->content($input, $output);

        return Html::div()
            ->attributes($this->containerAttributes)
            ->content($toggle, $panel)
            ->render();
    }

    /**
     * The panel's `id` when none was given: the range input's own `id` with `-popover` added, or else a numbered one.
     */
    private function defaultPopoverId(): string
    {
        $inputId = $this->attributes['id'] ?? null;
        if (is_string($inputId) && $inputId !== '') {
            return $inputId . '-popover';
        }

        return 'page-size-popover-' . ++self::$popoverCounter;
    }

    /**
     * The sizes the slider steps over, in ascending order, without duplicates.
     *
     * @return list<int>
     */
    private function sizes(PageSizeContext $context): array
    {
        $constraint = $context->constraint;
        if (!is_array($constraint)) {
            return [];
        }

        $sizes = [];
        /** @var mixed $size */
        foreach ($constraint as $size) {
            if (is_int($size) && $size > 0) {
                $sizes[] = $size;
            }
        }
        $sizes = array_unique($sizes);
        if (count($sizes) < 2) {
            return [];
        }

        if ($context->currentValue > 0) {
            $sizes[] = $context->currentValue;
        }
        $sizes = array_unique($sizes);
        // sort() also renumbers the keys that array_unique() left with gaps
        sort($sizes);

        return $sizes;
    }
}
