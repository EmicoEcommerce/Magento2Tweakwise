<?php

declare(strict_types=1);

namespace Tweakwise\Magento2Tweakwise\Model\Seo\Robots;

use Magento\Framework\App\Request\Http as MagentoHttpRequest;
use Magento\Framework\View\Page\Config as PageConfig;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Layer\Url\Strategy\QueryParameterStrategy;
use Tweakwise\Magento2Tweakwise\Model\Config;

/**
 * Category pages with a search term show an AI Shopping Assistant search within the category. Any search term would
 * otherwise be an indexable copy of the category page, so these pages are not indexed.
 */
class AssistantSearchPlugin
{
    private const CATEGORY_ACTION = 'catalog_category_view';

    /**
     * @param MagentoHttpRequest $request
     * @param Config $config
     */
    public function __construct(
        private readonly MagentoHttpRequest $request,
        private readonly Config $config
    ) {
    }

    /**
     * phpcs:disable Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed
     * @param PageConfig $pageConfig
     * @param string $result
     * @return string
     */
    public function afterGetRobots(PageConfig $pageConfig, $result)
    {
        if (!$this->isCategorySearch() || stripos((string)$result, 'noindex') !== false) {
            return $result;
        }

        $follow = explode(',', (string)$result);

        return sprintf('NOINDEX,%s', strtoupper(trim((string)end($follow))));
    }
    // phpcs:enable Generic.CodeAnalysis.UnusedFunctionParameter.FoundBeforeLastUsed

    /**
     * Same conditions as the search within the category in QueryParameterStrategy::apply().
     *
     * @return bool
     */
    private function isCategorySearch(): bool
    {
        return $this->request->getFullActionName() === self::CATEGORY_ACTION
            && trim((string)$this->request->getQuery(QueryParameterStrategy::PARAM_SEARCH)) !== ''
            && $this->config->isAssistantEnabled()
            && $this->config->isLayeredEnabled();
    }
}
