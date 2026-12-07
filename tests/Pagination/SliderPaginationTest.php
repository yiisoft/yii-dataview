<?php

declare(strict_types=1);

namespace Yiisoft\Yii\DataView\Tests\Pagination;

use LogicException;
use PHPUnit\Framework\TestCase;
use Yiisoft\Data\Paginator\KeysetPaginator;
use Yiisoft\Data\Paginator\OffsetPaginator;
use Yiisoft\Data\Reader\Iterable\IterableDataReader;
use Yiisoft\Data\Reader\Sort;
use Yiisoft\Yii\DataView\Pagination\PaginationContext;
use Yiisoft\Yii\DataView\Pagination\PaginatorNotSetException;
use Yiisoft\Yii\DataView\Pagination\PaginatorNotSupportedException;
use Yiisoft\Yii\DataView\Pagination\SliderPagination;
use Yiisoft\Yii\DataView\Tests\Support\ElementAssertTrait;

/**
 * 55 rows at 10 a page make 6 pages.
 */
final class SliderPaginationTest extends TestCase
{
    use ElementAssertTrait;

    public function testBase(): void
    {
        $html = $this->createWidget(page: 3)->render();

        $this->assertSame(
            <<<HTML
            <nav><a href="/page/2">⟨</a><input type="range" value="3" min="1" max="6" step="1" data-url-pattern="/page/YII-DATAVIEW-PAGE-PLACEHOLDER" data-first-page-url="/" oninput="this.nextElementSibling.value = this.value + &quot; / &quot; + this.max" onchange="window.location.href = this.value == 1 ? this.dataset.firstPageUrl : this.dataset.urlPattern.replaceAll(&quot;YII-DATAVIEW-PAGE-PLACEHOLDER&quot;, this.value)"><output>3 / 6</output><a href="/page/4">⟩</a></nav>
            HTML,
            $html,
        );
    }

    public function testWithoutInlineJs(): void
    {
        $html = $this->createWidget(page: 6)->useInlineJs(false)->render();

        $this->assertSame(
            <<<HTML
            <nav><a href="/page/5">⟨</a><input type="range" value="6" min="1" max="6" step="1" data-url-pattern="/page/YII-DATAVIEW-PAGE-PLACEHOLDER" data-first-page-url="/" data-yii-dataview-pagination-slider><output>6 / 6</output><span>⟩</span></nav>
            HTML,
            $html,
        );
    }

    public function testFirstPageWithAccessibility(): void
    {
        $html = $this->createWidget(page: 1, accessibility: true)->useInlineJs(false)->render();

        $this->assertSame(
            <<<HTML
            <nav aria-label="Pagination"><span aria-label="Previous page" role="link" aria-disabled="true">⟨</span><input type="range" value="1" min="1" max="6" step="1" data-url-pattern="/page/YII-DATAVIEW-PAGE-PLACEHOLDER" data-first-page-url="/" aria-label="Page" data-yii-dataview-pagination-slider><output>1 / 6</output><a aria-label="Next page" href="/page/2">⟩</a></nav>
            HTML,
            $html,
        );
    }

    public function testPreviousLinkOfPageTwoIsTheFirstPageUrl(): void
    {
        $this->assertStringContainsString('<a href="/">⟨</a>', $this->createWidget(page: 2)->render());
    }

    public function testFirstPageHasNoPreviousLink(): void
    {
        $html = $this->createWidget(page: 1)->render();

        $this->assertStringContainsString('<span>⟨</span>', $html);
        $this->assertStringNotContainsString('>⟨</a>', $html);
        $this->assertStringContainsString('<a href="/page/2">⟩</a>', $html);
    }

    public function testLastPageHasNoNextLink(): void
    {
        $html = $this->createWidget(page: 6)->render();

        $this->assertStringContainsString('<span>⟩</span>', $html);
        $this->assertStringNotContainsString('>⟩</a>', $html);
        $this->assertStringContainsString('<a href="/page/5">⟨</a>', $html);
    }

    public function testSinglePageRendersNothingUnlessAsked(): void
    {
        $this->assertSame('', $this->createWidget(items: 5, page: 1)->render());
        $this->assertStringContainsString(
            'type="range"',
            $this->createWidget(items: 5, page: 1)->showOnSinglePage()->render(),
        );
    }

    public function testNoPagesAtAllStillGivesAWellFormedSlider(): void
    {
        $html = $this->createWidget(items: 0, page: 1)->showOnSinglePage()->render();

        $this->assertStringContainsString('min="1"', $html);
        $this->assertStringContainsString('max="1"', $html);
        $this->assertStringContainsString('<output>1 / 1</output>', $html);
    }

    public function testInlineJsIsTheDefault(): void
    {
        $html = $this->createWidget()->render();

        $this->assertStringContainsString('oninput=', $html);
        $this->assertStringContainsString('onchange=', $html);
        $this->assertStringNotContainsString(SliderPagination::DELEGATED_MARKER, $html);
    }

    public function testInlineHandlerLoadsThePageOnReleaseAndNotWhileDragging(): void
    {
        $html = $this->createWidget()->render();

        $this->assertSame(0, preg_match('/oninput="[^"]*location/', $html));
        $this->assertSame(1, preg_match('/onchange="[^"]*window\.location\.href/', $html));
        $this->assertStringContainsString(PaginationContext::URL_PLACEHOLDER, $html);
    }

    public function testWithoutInlineJsItIsMarkedForTheDelegatedScript(): void
    {
        $html = $this->createWidget()->useInlineJs(false)->render();

        $this->assertStringContainsString(SliderPagination::DELEGATED_MARKER, $html);
        $this->assertStringNotContainsString('onchange=', $html);
        $this->assertStringNotContainsString('oninput=', $html);
    }

    public function testAccessibilityAttributesAreAddedOnlyWhenTheContextAsksForThem(): void
    {
        $this->assertStringNotContainsString('aria-label', $this->createWidget()->render());

        $html = $this->createWidget(accessibility: true)->render();
        $this->assertStringContainsString('<nav aria-label="Pagination">', $html);
        $this->assertStringContainsString('aria-label="Page"', $html);
        $this->assertStringContainsString('aria-label="Previous page"', $html);
        $this->assertStringContainsString('aria-label="Next page"', $html);
    }

    public function testAriaLabelsCanBeReplacedOrOmitted(): void
    {
        $html = $this->createWidget(accessibility: true)
            ->ariaLabelNav('Seiten')
            ->ariaLabelSlider(null)
            ->ariaLabelPrevious('Zurück')
            ->ariaLabelNext('Weiter')
            ->render();

        $this->assertStringContainsString('<nav aria-label="Seiten">', $html);
        $this->assertStringNotContainsString('aria-label="Page"', $html);
        $this->assertStringContainsString('aria-label="Zurück"', $html);
        $this->assertStringContainsString('aria-label="Weiter"', $html);
    }

    public function testAriaLabelsGivenInAttributesAreKept(): void
    {
        $html = $this->createWidget(accessibility: true)
            ->containerAttributes(['aria-label' => 'Mine'])
            ->sliderAttributes(['aria-label' => 'Slide'])
            ->linkAttributes(['aria-label' => 'Go'])
            ->render();

        $this->assertStringContainsString('<nav aria-label="Mine">', $html);
        $this->assertStringContainsString('aria-label="Slide"', $html);
        $this->assertStringNotContainsString('aria-label="Pagination"', $html);
        $this->assertStringNotContainsString('aria-label="Page"', $html);
        $this->assertStringNotContainsString('aria-label="Previous page"', $html);
        $this->assertStringNotContainsString('aria-label="Next page"', $html);
    }

    public function testLinkAttributesAreKeptWhenAccessibilityIsOn(): void
    {
        $html = $this->createWidget(page: 1, accessibility: true)
            ->linkAttributes(['class' => 'lnk'])
            ->disabledLinkAttributes(['data-state' => 'off'])
            ->render();

        $this->assertStringContainsString('<a aria-label="Next page" class="lnk" href="/page/2">⟩</a>', $html);
        $this->assertStringContainsString('class="lnk"', $html);
        $this->assertStringContainsString('data-state="off"', $html);
    }

    public function testDisabledControlKeepsTheLinkAttributesToo(): void
    {
        $html = $this->createWidget(page: 1)
            ->linkAttributes(['data-link' => 'yes'])
            ->disabledLinkAttributes(['class' => 'off'])
            ->render();

        // the disabled control is a span with both sets, so a style for every control still applies to it
        $this->assertStringContainsString('<span data-link="yes" class="off">⟨</span>', $html);
    }

    public function testControlLabelsCanBeOmitted(): void
    {
        $html = $this->createWidget(accessibility: true)
            ->ariaLabelPrevious(null)
            ->ariaLabelNext(null)
            ->render();

        $this->assertStringNotContainsString('Previous page', $html);
        $this->assertStringNotContainsString('Next page', $html);
        $this->assertStringContainsString('<a href="/page/2">⟨</a>', $html);
        $this->assertStringContainsString('<a href="/page/4">⟩</a>', $html);
    }

    public function testPaginatorDoesNotChangeTheWidgetItIsCalledOn(): void
    {
        $widget = new SliderPagination();
        $widget->paginator($this->createPaginator());

        $this->expectException(PaginatorNotSetException::class);
        $widget->context($this->createContext())->render();
    }

    public function testLabelsAndAttributes(): void
    {
        $html = $this->createWidget(page: 1)
            ->labelPrevious('Prev')
            ->labelNext('Next')
            ->containerAttributes(['class' => 'bar'])
            ->sliderAttributes(['class' => 'thumb'])
            ->outputAttributes(['class' => 'num'])
            ->linkAttributes(['class' => 'lnk'])
            ->disabledLinkAttributes(['class' => 'off'])
            ->render();

        $this->assertElementAttribute($html, '//nav', 'class', 'bar');
        $this->assertElementAttribute($html, '//input[@type="range"]', 'class', 'thumb');
        $this->assertElementAttribute($html, '//output', 'class', 'num');
        $this->assertStringContainsString('<a class="lnk" href="/page/2">Next</a>', $html);
        $this->assertStringContainsString('<span class="off">Prev</span>', $html);
    }

    public function testImmutability(): void
    {
        $widget = $this->createWidget();

        $this->assertNotSame($widget, $widget->useInlineJs(false));
        $this->assertNotSame($widget, $widget->showOnSinglePage());
        $this->assertNotSame($widget, $widget->labelPrevious('x'));
        $this->assertNotSame($widget, $widget->labelNext('x'));
        $this->assertNotSame($widget, $widget->containerAttributes([]));
        $this->assertNotSame($widget, $widget->sliderAttributes([]));
        $this->assertNotSame($widget, $widget->outputAttributes([]));
        $this->assertNotSame($widget, $widget->linkAttributes([]));
        $this->assertNotSame($widget, $widget->disabledLinkAttributes([]));
        $this->assertNotSame($widget, $widget->ariaLabelNav('x'));
        $this->assertNotSame($widget, $widget->ariaLabelSlider('x'));
        $this->assertNotSame($widget, $widget->ariaLabelPrevious('x'));
        $this->assertNotSame($widget, $widget->ariaLabelNext('x'));
        // the original still renders inline JavaScript
        $widget->useInlineJs(false);
        $this->assertStringContainsString('onchange=', $widget->render());
    }

    public function testNotSupportedPaginator(): void
    {
        $paginator = new KeysetPaginator((new IterableDataReader([]))->withSort(Sort::any(['id'])));
        $widget = new SliderPagination();

        $this->expectException(PaginatorNotSupportedException::class);
        $this->expectExceptionMessage('Paginator "Yiisoft\Data\Paginator\KeysetPaginator" is not supported.');
        $widget->paginator($paginator);
    }

    public function testRenderWithoutPaginator(): void
    {
        $widget = (new SliderPagination())->context($this->createContext());

        $this->expectException(PaginatorNotSetException::class);
        $widget->render();
    }

    public function testRenderWithoutContext(): void
    {
        $widget = (new SliderPagination())->paginator($this->createPaginator());

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Context is not set.');
        $widget->render();
    }

    /**
     * @param positive-int $page
     */
    private function createPaginator(int $items = 55, int $page = 3): OffsetPaginator
    {
        $dataReader = new IterableDataReader(array_fill(0, $items, ['id' => 'uuid']));

        return (new OffsetPaginator($dataReader))->withPageSize(10)->withCurrentPage($page);
    }

    private function createContext(bool $accessibility = false): PaginationContext
    {
        return new PaginationContext(
            '/page/' . PaginationContext::URL_PLACEHOLDER,
            '/page/' . PaginationContext::URL_PLACEHOLDER,
            '/',
            $accessibility,
        );
    }

    /**
     * @param positive-int $page
     */
    private function createWidget(int $items = 55, int $page = 3, bool $accessibility = false): SliderPagination
    {
        return (new SliderPagination())
            ->paginator($this->createPaginator($items, $page))
            ->context($this->createContext($accessibility));
    }
}
