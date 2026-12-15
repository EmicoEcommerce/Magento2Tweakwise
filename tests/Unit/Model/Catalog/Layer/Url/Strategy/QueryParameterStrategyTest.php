<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model\Catalog\Layer\Url\Strategy;

use Emico\CodeCept\Test\Unit;
use Laminas\Stdlib\Parameters;
use Magento\Catalog\Helper\Product\ProductList as ProductListHelper;
use Magento\Catalog\Model\Product\ProductList\ToolbarMemorizer;
use Magento\Framework\App\Request\Http as MagentoHttpRequest;
use Magento\Framework\Serialize\SerializerInterface;
use Magento\Framework\Stdlib\CookieManagerInterface;
use Magento\Search\Helper\Data as SearchHelper;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\Url;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\Url\Strategy\QueryParameterStrategy;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\Url\StrategyHelper;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\Url\UrlModel;
use Tweakwise\Magento2Tweakwise\Model\Client\Request\ProductNavigationRequest;
use Tweakwise\Magento2Tweakwise\Model\Config as TweakwiseConfig;
use Tweakwise\Test\Support\UnitTester;

class QueryParameterStrategyTest extends Unit
{
    use MockeryPHPUnitIntegration;

    protected UnitTester $tester;

    private ToolbarMemorizer&MockInterface $toolbarMemorizer;
    private ProductListHelper&MockInterface $productListHelper;
    private ProductNavigationRequest&MockInterface $navigationRequest;

    private QueryParameterStrategy $subject;

    protected function _before(): void
    {
        $config = Mockery::mock(TweakwiseConfig::class);
        $config->shouldReceive('isPersonalMerchandisingActive')->andReturn(false);

        $searchHelper = Mockery::mock(SearchHelper::class);
        $searchHelper->shouldReceive('getMaxQueryLength')->andReturn(128);

        $this->toolbarMemorizer = Mockery::mock(ToolbarMemorizer::class);
        $this->toolbarMemorizer->shouldReceive('getOrder')->andReturn(null)->byDefault();
        $this->toolbarMemorizer->shouldReceive('getMode')->andReturn(null)->byDefault();

        $this->productListHelper = Mockery::mock(ProductListHelper::class);
        $this->productListHelper
            ->shouldReceive('getAvailableViewMode')
            ->andReturn(['grid' => 'Grid', 'list' => 'List'])
            ->byDefault();
        $this->productListHelper
            ->shouldReceive('getDefaultViewMode')
            ->andReturnUsing(static fn (array $modes) => array_key_first($modes))
            ->byDefault();
        $this->productListHelper
            ->shouldReceive('getAvailableLimit')
            ->with('grid')
            ->andReturn([12 => 12, 24 => 24, 36 => 36])
            ->byDefault();
        $this->productListHelper
            ->shouldReceive('getAvailableLimit')
            ->with('list')
            ->andReturn([5 => 5, 10 => 10])
            ->byDefault();

        $this->navigationRequest = Mockery::mock(ProductNavigationRequest::class);
        $this->navigationRequest->shouldIgnoreMissing();

        $this->subject = new QueryParameterStrategy(
            Mockery::mock(UrlModel::class),
            Mockery::mock(StrategyHelper::class),
            Mockery::mock(CookieManagerInterface::class),
            $config,
            Mockery::mock(Url::class),
            $searchHelper,
            Mockery::mock(SerializerInterface::class),
            $this->toolbarMemorizer,
            $this->productListHelper
        );
    }

    public function testAppliesConfiguredLimit(): void
    {
        $this->navigationRequest->shouldReceive('setLimit')->once()->with('24');

        $this->subject->apply($this->createRequest(['product_list_limit' => '24']), $this->navigationRequest);
    }

    public function testIgnoresLimitThatIsNotConfigured(): void
    {
        $this->navigationRequest->shouldNotReceive('setLimit');

        $this->subject->apply($this->createRequest(['product_list_limit' => '1000']), $this->navigationRequest);
    }

    public function testIgnoresNonCanonicalLimit(): void
    {
        $this->navigationRequest->shouldNotReceive('setLimit');

        $this->subject->apply($this->createRequest(['product_list_limit' => '024']), $this->navigationRequest);
    }

    public function testIgnoresNonScalarLimit(): void
    {
        $this->navigationRequest->shouldNotReceive('setLimit');

        $this->subject->apply($this->createRequest(['product_list_limit' => ['24']]), $this->navigationRequest);
    }

    public function testIgnoresAllWhenNotAllowed(): void
    {
        $this->navigationRequest->shouldNotReceive('setLimit');

        $this->subject->apply($this->createRequest(['product_list_limit' => 'all']), $this->navigationRequest);
    }

    public function testAppliesAllWhenAllowed(): void
    {
        $this->productListHelper
            ->shouldReceive('getAvailableLimit')
            ->with('grid')
            ->andReturn([12 => 12, 24 => 24, 'all' => 'All']);
        $this->navigationRequest->shouldReceive('setLimit')->once()->with('all');

        $this->subject->apply($this->createRequest(['product_list_limit' => 'all']), $this->navigationRequest);
    }

    public function testValidatesLimitAgainstMemorizedViewMode(): void
    {
        $this->toolbarMemorizer->shouldReceive('getMode')->andReturn('list');
        $this->navigationRequest->shouldNotReceive('setLimit');

        $this->subject->apply($this->createRequest(['product_list_limit' => '24']), $this->navigationRequest);
    }

    public function testFallsBackToDefaultViewModeWhenModeIsNotAvailable(): void
    {
        $this->productListHelper->shouldReceive('getAvailableViewMode')->andReturn(['list' => 'List']);
        $this->toolbarMemorizer->shouldReceive('getMode')->andReturn('grid');
        $this->navigationRequest->shouldReceive('setLimit')->once()->with('10');

        $this->subject->apply($this->createRequest(['product_list_limit' => '10']), $this->navigationRequest);
    }

    private function createRequest(array $query): MagentoHttpRequest
    {
        $parameters = new Parameters($query);

        $request = Mockery::mock(MagentoHttpRequest::class);
        $request
            ->shouldReceive('getQuery')
            ->andReturnUsing(
                static fn (?string $name = null) => $name === null ? $parameters : $parameters->get($name)
            );

        return $request;
    }
}
