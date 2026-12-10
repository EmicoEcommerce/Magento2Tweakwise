<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model\Catalog\Layer\Url\Strategy;

use Emico\CodeCept\Test\Unit;
use Magento\Catalog\Model\Layer\Resolver;
use Magento\Framework\App\Action\Redirect;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http as MagentoHttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;
use Mockery;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\NavigationContext\CurrentContext;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\Url\RewriteResolver\RewriteResolverInterface;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\Url\Strategy\FilterSlugManager;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\Url\Strategy\PathSlugStrategy;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\Url\Strategy\QueryParameterStrategy;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\Url\StrategyHelper;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\Url\UrlModel;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\UrlFactory;
use Tweakwise\Magento2Tweakwise\Model\Config;

class PathSlugStrategyMatchTest extends Unit
{
    private const BASE_URL = 'https://shop.test/';

    public function testPermanentRewriteReturnsARedirectToTheTargetWithTheFilterPath(): void
    {
        $response = Mockery::mock(HttpResponse::class);
        $response->shouldReceive('setHttpResponseCode')->once()->with(301)->andReturnSelf();
        $response->shouldReceive('setRedirect')->once()->with(self::BASE_URL . 'new-jackets/color/red')->andReturnSelf();
        $redirect = Mockery::mock(Redirect::class);
        $redirect->shouldReceive('getResponse')->andReturn($response);
        $actionFactory = Mockery::mock(ActionFactory::class);
        $actionFactory->shouldReceive('create')->with(Redirect::class)->andReturn($redirect);

        $request = $this->createRequest('/old-jackets/color/red');
        $result = $this->createStrategy($this->createRewrite('old-jackets', 'new-jackets', 301), $actionFactory)
            ->match($request);

        $this->assertSame($redirect, $result);
        $this->assertNull($request->getParam('tw_filter_redirect'));
    }

    public function testRewriteWithoutRedirectIsMatchedWithoutRedirecting(): void
    {
        $actionFactory = Mockery::mock(ActionFactory::class);
        $actionFactory->shouldNotReceive('create');

        $request = $this->createRequest('/jackets/color/red');
        $result = $this->createStrategy($this->createRewrite('jackets', 'catalog/category/view/id/5', 0), $actionFactory)
            ->match($request);

        $this->assertTrue($result);
        $this->assertSame('/catalog/category/view/id/5', $request->getPathInfo());
        $this->assertSame('/color/red', $request->getParam(PathSlugStrategy::REQUEST_FILTER_PATH));
        $this->assertNull($request->getParam('tw_filter_redirect'));
    }

    // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
    public function _after(): void
    {
        Mockery::close();
    }

    private function createRequest(string $pathInfo): MagentoHttpRequest
    {
        $request = (new ObjectManager($this))->getObject(MagentoHttpRequest::class);
        $request->setPathInfo($pathInfo);

        return $request;
    }

    private function createRewrite(string $requestPath, string $targetPath, int $redirectType): UrlRewrite
    {
        return new UrlRewrite([
            UrlRewrite::REQUEST_PATH => $requestPath,
            UrlRewrite::TARGET_PATH => $targetPath,
            UrlRewrite::REDIRECT_TYPE => $redirectType,
        ]);
    }

    private function createStrategy(UrlRewrite $rewrite, ActionFactory $actionFactory): PathSlugStrategy
    {
        $magentoUrl = Mockery::mock(UrlModel::class);
        $magentoUrl->shouldReceive('getDirectUrl')->andReturnUsing(
            static fn (string $path): string => self::BASE_URL . $path
        );

        $rewriteResolver = Mockery::mock(RewriteResolverInterface::class);
        $rewriteResolver->shouldReceive('getRewrites')->andReturn([$rewrite]);

        return new PathSlugStrategy(
            $magentoUrl,
            Mockery::mock(UrlFactory::class),
            Mockery::mock(Resolver::class),
            Mockery::mock(FilterSlugManager::class),
            Mockery::mock(QueryParameterStrategy::class),
            Mockery::mock(Config::class),
            Mockery::mock(CurrentContext::class),
            Mockery::mock(ScopeConfigInterface::class),
            Mockery::mock(StrategyHelper::class),
            [$rewriteResolver],
            [],
            $actionFactory
        );
    }
}
