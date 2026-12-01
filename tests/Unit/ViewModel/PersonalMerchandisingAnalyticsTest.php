<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\ViewModel;

use Emico\CodeCept\Test\Unit;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\LayoutInterface;
use Magento\Store\Model\StoreManagerInterface;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use ReflectionMethod;
use Tweakwise\Magento2Tweakwise\Api\Data\EventInterface;
use Tweakwise\Magento2Tweakwise\Api\Data\TagInterface;
use Tweakwise\Magento2Tweakwise\Model\Analytics\RecommendationImpressionCollector;
use Tweakwise\Magento2Tweakwise\Model\Config;
use Tweakwise\Magento2Tweakwise\Model\Serializer\JsonHexAll;
use Tweakwise\Magento2Tweakwise\ViewModel\PersonalMerchandisingAnalytics;

class PersonalMerchandisingAnalyticsTest extends Unit
{
    use MockeryPHPUnitIntegration;

    private LayoutInterface&MockInterface $layout;
    private JsonHexAll&MockInterface $jsonSerializer;
    private RecommendationImpressionCollector&MockInterface $impressionCollector;
    private PersonalMerchandisingAnalytics $subject;

    protected function _before(): void
    {
        $this->layout = Mockery::mock(LayoutInterface::class);
        $this->jsonSerializer = Mockery::mock(JsonHexAll::class);
        $this->impressionCollector = Mockery::mock(RecommendationImpressionCollector::class);
        $this->impressionCollector->shouldReceive('getRequestIds')->andReturn([]);

        $this->subject = new PersonalMerchandisingAnalytics(
            Mockery::mock(Config::class),
            Mockery::mock(StoreManagerInterface::class),
            Mockery::mock(RequestInterface::class),
            $this->jsonSerializer,
            $this->layout,
            $this->impressionCollector
        );
    }

    public function testGetEventsDataReturnsAnEmptyListWhenTheAnalyticsBlockIsNotFound(): void
    {
        $this->layout->shouldReceive('getBlock')->once()->with('tweakwise.analytics')->andReturn(false);
        $this->jsonSerializer->shouldReceive('serialize')->once()->with([])->andReturn('[]');

        $this->assertSame('[]', $this->subject->getEventsData('req-1'));
    }

    public function testGetEventsDataComposesTagsFromTheDataLayerArgument(): void
    {
        $productTag = Mockery::mock(TagInterface::class);
        $productTag->shouldReceive('get')->once()->andReturn('100016');

        $block = Mockery::mock(AbstractBlock::class);
        $block->shouldReceive('getData')->once()->with('data_layer')->andReturn(['product' => $productTag]);
        $block->shouldReceive('getData')->once()->with('data_layer_events')->andReturn([]);

        $this->layout->shouldReceive('getBlock')->once()->with('tweakwise.analytics')->andReturn($block);

        $this->jsonSerializer->shouldReceive('serialize')->once()->with([
            ['type' => 'product', 'value' => '100016', 'requestId' => 'req-1'],
        ])->andReturn('[{"type":"product"}]');

        $this->assertSame('[{"type":"product"}]', $this->subject->getEventsData('req-1'));
    }

    public function testGetEventsDataFlattensMultipleValuesFromADataLayerEventWithAnEmptyRequestId(): void
    {
        $purchaseEvent = Mockery::mock(EventInterface::class);
        $purchaseEvent->shouldReceive('get')->once()->andReturn([
            ['productKeys' => ['1'], 'revenue' => 10.0],
            ['productKeys' => ['2'], 'revenue' => 20.0],
        ]);

        $block = Mockery::mock(AbstractBlock::class);
        $block->shouldReceive('getData')->once()->with('data_layer')->andReturn([]);
        $block->shouldReceive('getData')->once()->with('data_layer_events')->andReturn(['purchase_event' => $purchaseEvent]);

        $this->layout->shouldReceive('getBlock')->once()->with('tweakwise.analytics')->andReturn($block);

        $this->jsonSerializer->shouldReceive('serialize')->once()->with([
            ['type' => 'purchase_event', 'value' => ['productKeys' => ['1'], 'revenue' => 10.0], 'requestId' => ''],
            ['type' => 'purchase_event', 'value' => ['productKeys' => ['2'], 'revenue' => 20.0], 'requestId' => ''],
        ])->andReturn('[...]');

        $this->assertSame('[...]', $this->subject->getEventsData('req-1'));
    }

    public function testGetEventsDataAppendsAPageImpressionPerCollectedWidgetRequestId(): void
    {
        $this->impressionCollector = Mockery::mock(RecommendationImpressionCollector::class);
        $this->impressionCollector->shouldReceive('getRequestIds')->once()->andReturn(['upsell-req', 'related-req']);

        $this->subject = new PersonalMerchandisingAnalytics(
            Mockery::mock(Config::class),
            Mockery::mock(StoreManagerInterface::class),
            Mockery::mock(RequestInterface::class),
            $this->jsonSerializer,
            $this->layout,
            $this->impressionCollector
        );

        $block = Mockery::mock(AbstractBlock::class);
        $block->shouldReceive('getData')->once()->with('data_layer')->andReturn([]);
        $block->shouldReceive('getData')->once()->with('data_layer_events')->andReturn([]);

        $this->layout->shouldReceive('getBlock')->once()->with('tweakwise.analytics')->andReturn($block);

        $this->jsonSerializer->shouldReceive('serialize')->once()->with([
            ['type' => 'page_impression', 'value' => 'page_impression', 'requestId' => 'upsell-req'],
            ['type' => 'page_impression', 'value' => 'page_impression', 'requestId' => 'related-req'],
        ])->andReturn('[...]');

        $this->assertSame('[...]', $this->subject->getEventsData('req-1'));
    }

    public function testGetEventsDataEncodesMarkupInTagValues(): void
    {
        $impressionCollector = Mockery::mock(RecommendationImpressionCollector::class);
        $impressionCollector->shouldReceive('getRequestIds')->andReturn([]);

        $subject = new PersonalMerchandisingAnalytics(
            Mockery::mock(Config::class),
            Mockery::mock(StoreManagerInterface::class),
            Mockery::mock(RequestInterface::class),
            $this->createDeclaredJsonSerializer(),
            $this->layout,
            $impressionCollector
        );

        $searchQuery = 'qualys<esi:comment text="" />was<!--esx-->esi</script>';
        $searchTag = Mockery::mock(TagInterface::class);
        $searchTag->shouldReceive('get')->once()->andReturn($searchQuery);

        $block = Mockery::mock(AbstractBlock::class);
        $block->shouldReceive('getData')->once()->with('data_layer')->andReturn(['search' => $searchTag]);
        $block->shouldReceive('getData')->once()->with('data_layer_events')->andReturn([]);

        $this->layout->shouldReceive('getBlock')->once()->with('tweakwise.analytics')->andReturn($block);

        $eventsData = $subject->getEventsData('req-1');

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
        $impressionCollector = Mockery::mock(RecommendationImpressionCollector::class);
        $impressionCollector->shouldReceive('getRequestIds')->andReturn([]);

        $subject = new PersonalMerchandisingAnalytics(
            Mockery::mock(Config::class),
            Mockery::mock(StoreManagerInterface::class),
            Mockery::mock(RequestInterface::class),
            $this->createDeclaredJsonSerializer(),
            $this->layout,
            $impressionCollector
        );

        $searchQuery = 'x\' onmouseover=\'alert(1)&quot;+alert(2)+&quot;"';
        $searchTag = Mockery::mock(TagInterface::class);
        $searchTag->shouldReceive('get')->once()->andReturn($searchQuery);

        $block = Mockery::mock(AbstractBlock::class);
        $block->shouldReceive('getData')->once()->with('data_layer')->andReturn(['search' => $searchTag]);
        $block->shouldReceive('getData')->once()->with('data_layer_events')->andReturn([]);

        $this->layout->shouldReceive('getBlock')->once()->with('tweakwise.analytics')->andReturn($block);

        $eventsData = $subject->getEventsData('req-1');

        $this->assertStringNotContainsString("'", $eventsData);
        $this->assertStringNotContainsString('&', $eventsData);
        $this->assertStringContainsString('"value":"x\u0027', $eventsData);
        $this->assertStringContainsString('\u0022"', $eventsData);
        $this->assertSame($searchQuery, json_decode($eventsData, true)[0]['value']);
    }

    /**
     * Instantiates the serializer type the view model declares, as Magento's DI would inject it.
     */
    private function createDeclaredJsonSerializer(): Json
    {
        $constructor = new ReflectionMethod(PersonalMerchandisingAnalytics::class, '__construct');
        foreach ($constructor->getParameters() as $parameter) {
            if ($parameter->getName() === 'jsonSerializer') {
                $class = $parameter->getType()->getName();
                return new $class();
            }
        }

        $this->fail('PersonalMerchandisingAnalytics has no jsonSerializer dependency');
    }
}
