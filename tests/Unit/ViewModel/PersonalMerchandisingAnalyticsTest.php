<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\ViewModel;

use Emico\CodeCept\Test\Unit;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use Tweakwise\Magento2Tweakwise\Api\Data\EventInterface;
use Tweakwise\Magento2Tweakwise\Api\Data\TagInterface;
use Tweakwise\Magento2Tweakwise\Model\Analytics\RecommendationImpressionCollector;
use Tweakwise\Magento2Tweakwise\Model\Config;
use Tweakwise\Magento2Tweakwise\ViewModel\PersonalMerchandisingAnalytics;

class PersonalMerchandisingAnalyticsTest extends Unit
{
    use MockeryPHPUnitIntegration;

    private LayoutInterface&MockInterface $layout;
    private RecommendationImpressionCollector&MockInterface $impressionCollector;

    protected function _before(): void
    {
        $this->layout = Mockery::mock(LayoutInterface::class);
        $this->impressionCollector = Mockery::mock(RecommendationImpressionCollector::class);
    }

    public function testGetEventsDataReturnsAnEmptyListWhenTheAnalyticsBlockIsNotFound(): void
    {
        $this->impressionCollector->shouldReceive('getRequestIds')->andReturn([]);
        $this->layout->shouldReceive('getBlock')->once()->with('tweakwise.analytics')->andReturn(false);

        $this->assertSame('[]', $this->createSubject()->getEventsData('req-1'));
    }

    public function testGetEventsDataComposesTagsFromTheDataLayerArgument(): void
    {
        $productTag = Mockery::mock(TagInterface::class);
        $productTag->shouldReceive('get')->once()->andReturn('100016');
        $this->expectAnalyticsBlock(['product' => $productTag], []);

        $this->assertSame(
            [['type' => 'product', 'value' => '100016', 'requestId' => 'req-1']],
            json_decode($this->createSubject()->getEventsData('req-1'), true)
        );
    }

    public function testGetEventsDataFlattensMultipleValuesFromADataLayerEventWithAnEmptyRequestId(): void
    {
        $purchaseEvent = Mockery::mock(EventInterface::class);
        $purchaseEvent->shouldReceive('get')->once()->andReturn([
            ['productKeys' => ['1'], 'revenue' => 10.5],
            ['productKeys' => ['2'], 'revenue' => 20.5],
        ]);
        $this->expectAnalyticsBlock([], ['purchase_event' => $purchaseEvent]);

        $this->assertSame(
            [
                ['type' => 'purchase_event', 'value' => ['productKeys' => ['1'], 'revenue' => 10.5], 'requestId' => ''],
                ['type' => 'purchase_event', 'value' => ['productKeys' => ['2'], 'revenue' => 20.5], 'requestId' => ''],
            ],
            json_decode($this->createSubject()->getEventsData('req-1'), true)
        );
    }

    public function testGetEventsDataAppendsAPageImpressionPerCollectedWidgetRequestId(): void
    {
        $this->impressionCollector->shouldReceive('getRequestIds')->once()->andReturn(['upsell-req', 'related-req']);
        $this->expectAnalyticsBlock([], [], false);

        $this->assertSame(
            [
                ['type' => 'page_impression', 'value' => 'page_impression', 'requestId' => 'upsell-req'],
                ['type' => 'page_impression', 'value' => 'page_impression', 'requestId' => 'related-req'],
            ],
            json_decode($this->createSubject()->getEventsData('req-1'), true)
        );
    }

    public function testGetEventsDataEncodesMarkupInTagValues(): void
    {
        $searchQuery = 'qualys<esi:comment text="" />was<!--esx-->esi</script>';
        $eventsData = $this->getEventsDataForSearchQuery($searchQuery);

        $this->assertStringNotContainsString('<', $eventsData);
        $this->assertStringNotContainsString('>', $eventsData);
        $this->assertSame($searchQuery, json_decode($eventsData, true)[0]['value']);
    }

    /**
     * Templates may print the events data inside a single-quoted HTML attribute (e.g. a theme override
     * of the Hyvä analytics template), so quotes and ampersands must not appear literally either.
     */
    public function testGetEventsDataEncodesQuotesAndAmpersandsInTagValues(): void
    {
        $searchQuery = 'x\' onmouseover=\'alert(1)&quot;+alert(2)+&quot;"';
        $eventsData = $this->getEventsDataForSearchQuery($searchQuery);

        $this->assertStringNotContainsString("'", $eventsData);
        $this->assertStringNotContainsString('&', $eventsData);
        $this->assertStringContainsString('"value":"x\u0027', $eventsData);
        $this->assertStringContainsString('\u0022"', $eventsData);
        $this->assertSame($searchQuery, json_decode($eventsData, true)[0]['value']);
    }

    private function getEventsDataForSearchQuery(string $searchQuery): string
    {
        $searchTag = Mockery::mock(TagInterface::class);
        $searchTag->shouldReceive('get')->once()->andReturn($searchQuery);
        $this->expectAnalyticsBlock(['search' => $searchTag], []);

        return $this->createSubject()->getEventsData('req-1');
    }

    private function expectAnalyticsBlock(array $tags, array $events, bool $withoutImpressions = true): void
    {
        if ($withoutImpressions) {
            $this->impressionCollector->shouldReceive('getRequestIds')->andReturn([]);
        }

        $block = Mockery::mock(AbstractBlock::class);
        $block->shouldReceive('getData')->once()->with('data_layer')->andReturn($tags);
        $block->shouldReceive('getData')->once()->with('data_layer_events')->andReturn($events);

        $this->layout->shouldReceive('getBlock')->once()->with('tweakwise.analytics')->andReturn($block);
    }

    private function createSubject(): PersonalMerchandisingAnalytics
    {
        return new PersonalMerchandisingAnalytics(
            Mockery::mock(Config::class),
            Mockery::mock(StoreManagerInterface::class),
            Mockery::mock(RequestInterface::class),
            $this->layout,
            $this->impressionCollector
        );
    }
}
