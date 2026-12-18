<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Block\Catalog\Product\ProductList;

use Emico\CodeCept\Test\Unit;
use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\Resolver;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Tweakwise\Magento2Tweakwise\Block\Catalog\Product\ProductList\Featured;
use Tweakwise\Magento2Tweakwise\Block\Catalog\Product\Widget\FeaturedProducts;
use Tweakwise\Magento2Tweakwise\Exception\ApiException;
use Tweakwise\Magento2Tweakwise\Helper\Cache;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Product\Recommendation\Context;
use Tweakwise\Magento2Tweakwise\Model\Client\Request\Recommendations\FeaturedRequest;
use Tweakwise\Magento2Tweakwise\Model\Config;
use Tweakwise\Test\Support\UnitTester;

class FeaturedTest extends Unit
{
    use MockeryPHPUnitIntegration;

    protected UnitTester $tester;

    /**
     * @return void
     */
    public function testGetTemplateReturnsModuleTemplateWhenMerchandisingListingShouldBeUsed(): void
    {
        $this->assertSame(
            'Tweakwise_Magento2Tweakwise::product/list/items.phtml',
            $this->createFeatured(true, false)->getTemplate()
        );
    }

    /**
     * @return void
     */
    public function testGetTemplateKeepsOriginalTemplateWhenMerchandisingListingShouldNotBeUsed(): void
    {
        $featured = $this->createFeatured(false, false);
        $featured->setTemplate('Magento_Catalog::product/list/items.phtml');

        $this->assertSame('Magento_Catalog::product/list/items.phtml', $featured->getTemplate());
    }

    /**
     * @return void
     */
    public function testGetTemplateKeepsOriginalTemplateOnHyvaTheme(): void
    {
        $featured = $this->createFeatured(true, true);
        $featured->setTemplate('Magento_Catalog::product/list/items.phtml');

        $this->assertSame('Magento_Catalog::product/list/items.phtml', $featured->getTemplate());
    }

    /**
     * @return void
     */
    public function testWidgetReturnsHyvaSliderTemplateOnHyvaTheme(): void
    {
        $this->assertSame(
            'Tweakwise_TweakwiseHyva::product/slider/product-slider.phtml',
            $this->createFeatured(true, true, FeaturedProducts::class)->getTemplate()
        );
    }

    /**
     * @return void
     */
    public function testWidgetReturnsModuleTemplateOnLuma(): void
    {
        $this->assertSame(
            'Tweakwise_Magento2Tweakwise::product/list/items.phtml',
            $this->createFeatured(true, false, FeaturedProducts::class)->getTemplate()
        );
    }

    /**
     * @return void
     */
    public function testWidgetKeepsOriginalTemplateOnHyvaThemeWhenMerchandisingListingShouldNotBeUsed(): void
    {
        $this->assertSame(
            'Magento_Catalog::product/list/items.phtml',
            $this->createFeatured(false, true, FeaturedProducts::class)->getTemplate()
        );
    }

    /**
     * @return void
     */
    public function testApiFailureReturnsEmptyCollectionWithoutUsingTheCategoryCollection(): void
    {
        $this->assertCount(0, $this->createFeaturedWithFailingApi(true)->getProductCollection());
    }

    /**
     * @return void
     */
    public function testDisabledFeaturedReturnsEmptyCollectionWithoutUsingTheCategoryCollection(): void
    {
        $this->assertCount(0, $this->createFeaturedWithFailingApi(false)->getProductCollection());
    }

    /**
     * @return void
     */
    public function testWidgetApiFailureReturnsEmptyCollectionWithoutUsingTheCategoryCollection(): void
    {
        $widget = $this->createFeaturedWithFailingApi(true, FeaturedProducts::class, ['rule_id' => '10']);

        $this->assertCount(0, $widget->getProductCollection());
    }

    /**
     * @param bool $isFeaturedEnabled
     * @param string $class
     * @param array $data
     * @return Featured
     */
    private function createFeaturedWithFailingApi(
        bool $isFeaturedEnabled,
        string $class = Featured::class,
        array $data = []
    ): Featured {
        $layer = Mockery::mock(Layer::class);
        $layer->shouldNotReceive('getProductCollection');
        $layerResolver = Mockery::mock(Resolver::class);
        $layerResolver->shouldReceive('get')->andReturn($layer);

        $config = Mockery::mock(Config::class);
        $config->shouldReceive('isRecommendationsEnabled')->andReturn($isFeaturedEnabled);
        $config->shouldReceive('getRecommendationsTemplate')->andReturn(10);

        $request = Mockery::mock(FeaturedRequest::class);
        $request->shouldReceive('setTemplate');
        $context = Mockery::mock(Context::class);
        $context->shouldReceive('getRequest')->andReturn($request);
        $context->shouldReceive('getCollection')->andThrow(new ApiException('Tweakwise API is not reachable'));

        return $this->tester->getObjectManager()->create($class, [
            'layerResolver' => $layerResolver,
            'recommendationsContext' => $context,
            'config' => $config,
            'data' => $data,
        ]);
    }

    /**
     * @param bool $shouldUseMerchandisingListing
     * @param bool $isHyvaTheme
     * @param string $class
     * @return Featured
     */
    private function createFeatured(
        bool $shouldUseMerchandisingListing,
        bool $isHyvaTheme,
        string $class = Featured::class
    ): Featured {
        $cacheHelper = Mockery::mock(Cache::class);
        $cacheHelper->shouldReceive('shouldUseMerchandisingListing')->andReturn($shouldUseMerchandisingListing);
        $cacheHelper->shouldReceive('isHyvaTheme')->andReturn($isHyvaTheme);

        $this->tester->mockService(Cache::class, $cacheHelper);

        return $this->tester->getObjectManager()->create($class);
    }
}
