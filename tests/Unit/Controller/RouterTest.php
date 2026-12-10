<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Controller;

use Emico\CodeCept\Test\Unit;
use Laminas\Stdlib\Parameters;
use Magento\Framework\App\Action\Forward;
use Magento\Framework\App\Action\Redirect;
use Magento\Framework\App\ActionFactory;
use Magento\Framework\App\Request\Http as MagentoHttpRequest;
use Magento\Framework\App\Response\Http as HttpResponse;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Mockery;
use Tweakwise\Magento2Tweakwise\Controller\Router;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\Url\RouteMatchingInterface;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\Url\Strategy\UrlStrategyFactory;

class RouterTest extends Unit
{
    public function testRedirectTargetFromTheQueryStringIsIgnored(): void
    {
        $request = (new ObjectManager($this))->getObject(MagentoHttpRequest::class);
        $request->setQuery(new Parameters(['tw_filter_redirect' => 'https://attacker.example']));

        $routeMatching = Mockery::mock(RouteMatchingInterface::class);
        $routeMatching->shouldReceive('match')->with($request)->andReturn(true);

        $urlStrategyFactory = Mockery::mock(UrlStrategyFactory::class);
        $urlStrategyFactory->shouldReceive('create')->with(RouteMatchingInterface::class)->andReturn($routeMatching);

        $forward = Mockery::mock(Forward::class);
        $redirect = Mockery::mock(Redirect::class);
        $redirect->shouldReceive('getResponse')->andReturn(Mockery::mock(HttpResponse::class)->shouldIgnoreMissing());
        $actionFactory = Mockery::mock(ActionFactory::class);
        $actionFactory->shouldReceive('create')->with(Forward::class)->andReturn($forward);
        $actionFactory->shouldReceive('create')->with(Redirect::class)->andReturn($redirect);

        $this->assertSame($forward, (new Router($actionFactory, $urlStrategyFactory))->match($request));
    }

    public function testActionReturnedByTheRouteMatchingStrategyIsUsed(): void
    {
        $request = Mockery::mock(MagentoHttpRequest::class);
        $redirect = Mockery::mock(Redirect::class);

        $routeMatching = Mockery::mock(RouteMatchingInterface::class);
        $routeMatching->shouldReceive('match')->with($request)->andReturn($redirect);

        $urlStrategyFactory = Mockery::mock(UrlStrategyFactory::class);
        $urlStrategyFactory->shouldReceive('create')->andReturn($routeMatching);

        $actionFactory = Mockery::mock(ActionFactory::class);
        $actionFactory->shouldNotReceive('create');

        $this->assertSame($redirect, (new Router($actionFactory, $urlStrategyFactory))->match($request));
    }

    // phpcs:ignore PSR2.Methods.MethodDeclaration.Underscore
    public function _after(): void
    {
        Mockery::close();
    }
}
