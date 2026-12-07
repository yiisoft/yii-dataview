<?php

declare(strict_types=1);

namespace Yiisoft\Yii\DataView\Tests\PageSize;

use LogicException;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Yiisoft\Yii\DataView\PageSize\PageSizeContext;
use Yiisoft\Yii\DataView\PageSize\SliderPageSize;
use Yiisoft\Yii\DataView\Tests\Support\ElementAssertTrait;

final class SliderPageSizeTest extends TestCase
{
    use ElementAssertTrait;

    public function testBase(): void
    {
        $html = $this->createWidget(25)->render();

        $this->assertSame(
            <<<HTML
            <div><input type="range" value="3" min="0" max="6" step="1" data-page-sizes="1,3,5,25,50,100,250" data-default-page-size="10" data-url-pattern="/test?pagesize=YII-DATAVIEW-PAGE-SIZE-PLACEHOLDER" data-default-url="/test" aria-label="Items per page" oninput="this.nextElementSibling.value = this.dataset.pageSizes.split(&quot;,&quot;)[this.value]" onchange="var size = this.dataset.pageSizes.split(&quot;,&quot;)[this.value]; window.location.href = size == this.dataset.defaultPageSize ? this.dataset.defaultUrl : this.dataset.urlPattern.replaceAll(&quot;YII-DATAVIEW-PAGE-SIZE-PLACEHOLDER&quot;, size)"><output>25</output></div>
            HTML,
            $html,
        );
    }

    public function testWithoutInlineJs(): void
    {
        $html = $this->createWidget(25)->useInlineJs(false)->render();

        $this->assertSame(
            <<<HTML
            <div><input type="range" value="3" min="0" max="6" step="1" data-page-sizes="1,3,5,25,50,100,250" data-default-page-size="10" data-url-pattern="/test?pagesize=YII-DATAVIEW-PAGE-SIZE-PLACEHOLDER" data-default-url="/test" aria-label="Items per page" data-yii-dataview-page-size-slider><output>25</output></div>
            HTML,
            $html,
        );
    }

    public function testInlineJsIsTheDefault(): void
    {
        $html = $this->createWidget()->render();

        $this->assertStringContainsString('oninput=', $html);
        $this->assertStringContainsString('onchange=', $html);
        $this->assertStringNotContainsString(SliderPageSize::DELEGATED_MARKER, $html);
    }

    public function testInlineHandlerReloadsOnReleaseAndNotWhileDragging(): void
    {
        $html = $this->createWidget()->render();

        // dragging only moves the number; the location is set by onchange, which fires on release
        $this->assertSame(0, preg_match('/oninput="[^"]*location/', $html));
        $this->assertSame(1, preg_match('/onchange="[^"]*window\.location\.href/', $html));
        $this->assertStringContainsString(PageSizeContext::URL_PLACEHOLDER, $html);
    }

    #[TestWith([25, 3])]
    #[TestWith([250, 6])]
    #[TestWith([1, 0])]
    public function testThumbSitsOnTheStepOfTheCurrentSize(int $currentSize, int $position): void
    {
        $html = $this->createWidget($currentSize)->render();

        $this->assertStringContainsString('value="' . $position . '"', $html);
        $this->assertStringContainsString('<output>' . $currentSize . '</output>', $html);
    }

    public function testCurrentSizeOutsideTheConstraintIsAddedAsAStep(): void
    {
        $html = $this->createWidget(10)->render();

        $this->assertStringContainsString('data-page-sizes="1,3,5,10,25,50,100,250"', $html);
        $this->assertStringContainsString('max="7"', $html);
        // 10 is the fourth size once added
        $this->assertStringContainsString('value="3"', $html);
    }

    public function testSizesAreSortedAndDuplicatesAndNonPositiveSizesAreDropped(): void
    {
        $html = $this->createWidget(25, [100, 3, 25, 3, 0, -5, 250, 1])->render();

        $this->assertStringContainsString('data-page-sizes="1,3,25,100,250"', $html);
    }

    public function testNonIntegerSizesAreDropped(): void
    {
        $html = $this->createWidget(25, [1, '5', 25, 2.5, null, 50])->render();

        $this->assertStringContainsString('data-page-sizes="1,25,50"', $html);
    }

    public function testCarriesTheUrlsTheScriptNeeds(): void
    {
        $html = $this->createWidget()->render();

        $this->assertStringContainsString('data-default-page-size="10"', $html);
        $this->assertStringContainsString('data-default-url="/test"', $html);
        $this->assertStringContainsString(
            'data-url-pattern="/test?pagesize=YII-DATAVIEW-PAGE-SIZE-PLACEHOLDER"',
            $html,
        );
    }

    #[TestWith([true])]
    #[TestWith([false])]
    #[TestWith([100])]
    #[TestWith([[]])]
    #[TestWith([[10]])]
    #[TestWith([[10, 0]])]
    public function testRendersNothingWhenTheSizeCannotBeChosen(mixed $constraint): void
    {
        $html = $this->createWidget(10, $constraint)->render();

        $this->assertSame('', $html);
    }

    public function testTwoSizesAreEnoughToChooseFrom(): void
    {
        $html = $this->createWidget(10, [10, 25])->render();

        $this->assertStringContainsString('data-page-sizes="10,25"', $html);
        $this->assertStringContainsString('max="1"', $html);
    }

    public function testOneSizeInTheConstraintIsNotEnoughEvenWhenTheCurrentSizeIsAnother(): void
    {
        $this->assertSame('', $this->createWidget(25, [10])->render());
    }

    public function testRepeatedSizesCountOnce(): void
    {
        $this->assertSame('', $this->createWidget(25, [3, 3])->render());
    }

    public function testCurrentSizeThatIsNotPositiveIsNotAddedAsAStep(): void
    {
        $html = $this->createWidget(0, [1, 3])->render();

        $this->assertStringContainsString('data-page-sizes="1,3"', $html);
    }

    public function testAriaLabel(): void
    {
        $this->assertStringContainsString(
            'aria-label="Items per page"',
            $this->createWidget()->render(),
        );
        $this->assertStringContainsString(
            'aria-label="Zeilen"',
            $this->createWidget()->ariaLabel('Zeilen')->render(),
        );
        $this->assertStringNotContainsString(
            'aria-label',
            $this->createWidget()->ariaLabel(null)->render(),
        );
        $this->assertStringContainsString(
            'aria-label="Mine"',
            $this->createWidget()->attributes(['aria-label' => 'Mine'])->render(),
        );
    }

    public function testAttributes(): void
    {
        $html = $this->createWidget()
            ->attributes(['class' => 'one'])
            ->addAttributes(['id' => 'size'])
            ->render();

        $this->assertElementAttribute($html, '//input[@type="range"]', 'class', 'one');
        $this->assertElementAttribute($html, '//input[@type="range"]', 'id', 'size');
    }

    public function testContainerAndOutputAttributes(): void
    {
        $widget = $this->createWidget();

        $this->assertElementAttribute(
            $widget->containerAttributes(['class' => 'box'])->render(),
            '/html/body/div',
            'class',
            'box',
        );
        $this->assertElementAttribute(
            $widget->outputAttributes(['class' => 'num'])->render(),
            '//output',
            'class',
            'num',
        );
    }

    public function testImmutability(): void
    {
        $widget = $this->createWidget();

        $this->assertNotSame($widget, $widget->useInlineJs(false));
        $this->assertNotSame($widget, $widget->ariaLabel('x'));
        $this->assertNotSame($widget, $widget->attributes([]));
        $this->assertNotSame($widget, $widget->addAttributes([]));
        $this->assertNotSame($widget, $widget->containerAttributes([]));
        $this->assertNotSame($widget, $widget->outputAttributes([]));
        $this->assertNotSame($widget, $widget->popover());
        $this->assertNotSame($widget, $widget->toggleAttributes([]));
        $this->assertNotSame($widget, $widget->popoverAttributes([]));
        // the original still renders inline JavaScript and has no panel
        $widget->useInlineJs(false)->popover();
        $html = $widget->render();
        $this->assertStringContainsString('onchange=', $html);
        $this->assertStringNotContainsString('popover', $html);
    }

    public function testWithoutThePopoverTheSliderIsAlwaysOnShow(): void
    {
        $html = $this->createWidget()->render();

        $this->assertStringNotContainsString('popover', $html);
        $this->assertStringNotContainsString('<button', $html);
    }

    public function testPopover(): void
    {
        $html = $this->createWidget(50)->popover(true, 'size-pop')->useInlineJs(false)->render();

        $this->assertSame(
            <<<HTML
            <div><button popovertarget="size-pop" aria-label="Items per page: 50" type="button">50</button><div id="size-pop" popover><input type="range" value="4" min="0" max="6" step="1" data-page-sizes="1,3,5,25,50,100,250" data-default-page-size="10" data-url-pattern="/test?pagesize=YII-DATAVIEW-PAGE-SIZE-PLACEHOLDER" data-default-url="/test" aria-label="Items per page" data-yii-dataview-page-size-slider><output>50</output></div></div>
            HTML,
            $html,
        );
    }

    public function testPopoverButtonIsAPlainButton(): void
    {
        $html = $this->createWidget(50)->popover()->toggleAttributes(['type' => 'submit'])->render();

        // a button inside a form submits it unless it says it is a plain button, whatever attributes were given
        $this->assertSame(1, preg_match('/<button [^>]*type="button"[^>]*>50<\/button>/', $html));
        $this->assertStringNotContainsString('type="submit"', $html);
    }

    public function testPopoverButtonLabelsTheSizeItShows(): void
    {
        $this->assertStringContainsString(
            'aria-label="Items per page: 50"',
            $this->createWidget(50)->popover()->render(),
        );
        $this->assertStringNotContainsString(
            'Items per page: 50',
            $this->createWidget(50)->ariaLabel(null)->popover()->render(),
        );
        $this->assertStringContainsString(
            'aria-label="Mine"',
            $this->createWidget(50)->popover()->toggleAttributes(['aria-label' => 'Mine'])->render(),
        );
    }

    public function testPopoverIdCanBeSet(): void
    {
        $html = $this->createWidget()->popover(true, 'x')->render();

        $this->assertElementAttribute($html, '//button', 'popovertarget', 'x');
        $this->assertElementAttribute($html, '//div[@popover]', 'id', 'x');
    }

    public function testPopoverIdIsDerivedFromTheInputIdWhenNoneIsGiven(): void
    {
        $html = $this->createWidget()->addAttributes(['id' => 'rows'])->popover()->render();

        $this->assertElementAttribute($html, '//button', 'popovertarget', 'rows-popover');
        $this->assertElementAttribute($html, '//div[@popover]', 'id', 'rows-popover');
    }

    public function testPopoversOfSlidersWithoutAnIdDoNotShareOne(): void
    {
        $first = $this->createWidget()->popover()->render();
        $second = $this->createWidget()->popover()->render();

        $firstId = $this->element($first, '//div[@popover]')->getAttribute('id');
        $secondId = $this->element($second, '//div[@popover]')->getAttribute('id');

        $this->assertMatchesRegularExpression('/^page-size-popover-\d+$/', $firstId);
        $this->assertNotSame($firstId, $secondId);
        // the button of each points at its own panel
        $this->assertElementAttribute($first, '//button', 'popovertarget', $firstId);
        $this->assertElementAttribute($second, '//button', 'popovertarget', $secondId);
    }

    public function testNonPositiveCurrentSizeShowsTheFirstStepEverywhere(): void
    {
        $html = $this->createWidget(0, [5, 10, 20])->popover(true, 'p')->render();

        // the thumb is on the first step and the button and read-out say the size of that step
        $this->assertElementAttribute($html, '//input[@type="range"]', 'value', '0');
        $this->assertSame('5', $this->element($html, '//output')->textContent);
        $this->assertSame('5', $this->element($html, '//button')->textContent);
    }

    public function testThumbAndReadOutAgreeWhenTheSizeIsNotPositiveWithoutAPopover(): void
    {
        $html = $this->createWidget(-3, [5, 10, 20])->render();

        $this->assertElementAttribute($html, '//input[@type="range"]', 'value', '0');
        $this->assertSame('5', $this->element($html, '//output')->textContent);
    }

    public function testPopoverCanBeSwitchedOff(): void
    {
        $html = $this->createWidget()->popover()->popover(false)->render();

        $this->assertStringNotContainsString('popover', $html);
    }

    public function testPopoverButtonAndPanelAttributes(): void
    {
        $html = $this->createWidget()
            ->popover()
            ->toggleAttributes(['class' => 'btn'])
            ->popoverAttributes(['class' => 'pop'])
            ->render();

        $this->assertElementAttribute($html, '//button', 'class', 'btn');
        $this->assertElementAttribute($html, '//div[@popover]', 'class', 'pop');
        // and not on the slider inside the panel
        $this->assertSame('', $this->element($html, '//input[@type="range"]')->getAttribute('class'));
    }

    public function testSliderInPopoverKeepsItsHandlers(): void
    {
        $this->assertStringContainsString('onchange=', $this->createWidget()->popover()->render());
        $this->assertStringContainsString(
            SliderPageSize::DELEGATED_MARKER,
            $this->createWidget()->popover()->useInlineJs(false)->render(),
        );
    }

    public function testRenderWithoutContext(): void
    {
        $this->expectException(LogicException::class);

        (new SliderPageSize())->render();
    }

    private function createWidget(
        int $currentSize = 25,
        mixed $constraint = [1, 3, 5, 25, 50, 100, 250],
    ): SliderPageSize {
        return (new SliderPageSize())->withContext(
            new PageSizeContext(
                currentValue: $currentSize,
                defaultValue: 10,
                constraint: $constraint,
                urlPattern: '/test?pagesize=' . PageSizeContext::URL_PLACEHOLDER,
                defaultUrl: '/test',
            ),
        );
    }
}
