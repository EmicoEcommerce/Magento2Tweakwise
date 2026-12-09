<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model\Seo\Robots;

use Magento\Framework\App\Request\Http as MagentoHttpRequest;
use Magento\Framework\View\Page\Config as PageConfig;
use PHPUnit\Framework\TestCase;
use Tweakwise\Magento2Tweakwise\Model\Config;
use Tweakwise\Magento2Tweakwise\Model\Seo\Robots\AssistantSearchPlugin;

/**
 * A search term on a category page is an AI assistant search within the category. These pages are not indexed, any
 * search term would otherwise create a new indexable category page.
 */
class AssistantSearchPluginTest extends TestCase
{
    /**
     * @dataProvider robotsProvider
     */
    public function testAfterGetRobots(
        string $fullActionName,
        ?string $search,
        bool $layeredEnabled,
        string $robots,
        string $expected
    ): void {
        $request = $this->createMock(MagentoHttpRequest::class);
        $request->method('getFullActionName')->willReturn($fullActionName);
        $request->method('getQuery')->with('q')->willReturn($search);
        $config = $this->createMock(Config::class);
        $config->method('isLayeredEnabled')->willReturn($layeredEnabled);

        $plugin = new AssistantSearchPlugin($request, $config);

        $this->assertSame($expected, $plugin->afterGetRobots($this->createMock(PageConfig::class), $robots));
    }

    /**
     * @return array
     */
    public function robotsProvider(): array
    {
        return [
            'category search' => ['catalog_category_view', 'jackets', true, 'INDEX,FOLLOW', 'NOINDEX,FOLLOW'],
            'keeps nofollow' => ['catalog_category_view', 'jackets', true, 'INDEX,NOFOLLOW', 'NOINDEX,NOFOLLOW'],
            'already noindex' => ['catalog_category_view', 'jackets', true, 'NOINDEX,NOFOLLOW', 'NOINDEX,NOFOLLOW'],
            'no search term' => ['catalog_category_view', null, true, 'INDEX,FOLLOW', 'INDEX,FOLLOW'],
            'empty search term' => ['catalog_category_view', '  ', true, 'INDEX,FOLLOW', 'INDEX,FOLLOW'],
            'navigation disabled' => ['catalog_category_view', 'jackets', false, 'INDEX,FOLLOW', 'INDEX,FOLLOW'],
            'search page' => ['catalogsearch_result_index', 'jackets', true, 'INDEX,FOLLOW', 'INDEX,FOLLOW'],
        ];
    }
}
