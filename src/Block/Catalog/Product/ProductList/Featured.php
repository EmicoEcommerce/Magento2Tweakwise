<?php // phpcs:ignore SlevomatCodingStandard.TypeHints.DeclareStrictTypes.DeclareStrictTypesMissing

/**
 * Tweakwise (https://www.tweakwise.com/) - All Rights Reserved
 *
 * @copyright Copyright (c) 2017-2022 Tweakwise.com B.V. (https://www.tweakwise.com)
 * @license   Proprietary and confidential, Unauthorized copying of this file, via any medium is strictly prohibited
 */

namespace Tweakwise\Magento2Tweakwise\Block\Catalog\Product\ProductList;

use Tweakwise\Magento2Tweakwise\Exception\ApiException;
use Tweakwise\Magento2Tweakwise\Helper\Cache;
use Tweakwise\Magento2Tweakwise\MagentoCompat\PreparePostDataFactory;
use Tweakwise\Magento2Tweakwise\Model\Analytics\RecommendationImpressionCollector;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Product\Recommendation\Collection;
use Tweakwise\Magento2Tweakwise\Model\Catalog\Product\Recommendation\Context as RecommendationsContext;
use Tweakwise\Magento2Tweakwise\Model\Client\Request\Recommendations\FeaturedRequest;
use Tweakwise\Magento2Tweakwise\Model\Config;
use Tweakwise\Magento2Tweakwise\Model\Config\TemplateFinder;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Block\Product\AbstractProduct;
use Magento\Catalog\Block\Product\Context as ProductContext;
use Magento\Catalog\Block\Product\ListProduct;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Layer\Resolver;
use Magento\Catalog\Model\ResourceModel\Product\Collection as ProductCollection;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory as ProductCollectionFactory;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\Data\Helper\PostHelper;
use Magento\Framework\Url\Helper\Data;
use Tweakwise\Magento2Tweakwise\ViewModel\LinkedProductListItem;

class Featured extends ListProduct
{
    /**
     * @var RecommendationsContext
     */
    protected $recommendationsContext;

    /**
     * @var Config
     */
    protected $config;

    /**
     * @var TemplateFinder
     */
    protected $templateFinder;

    /**
     * @var PreparePostDataFactory
     */
    protected $preparePostDataFactory;

    /**
     * @var ProductCollectionFactory
     */
    private readonly ProductCollectionFactory $productCollectionFactory;

    /**
     * Featured constructor.
     *
     * @param ProductContext $productContext
     * @param PostHelper $postDataHelper
     * @param Resolver $layerResolver
     * @param TemplateFinder $templateFinder
     * @param CategoryRepositoryInterface $categoryRepository
     * @param Data $urlHelper
     * @param RecommendationsContext $recommendationsContext
     * @param Config $config
     * @param PreparePostDataFactory $preparePostDataFactory
     * @param Cache $cacheHelper
     * @param LinkedProductListItem $linkedProductListItemViewModel
     * @param RecommendationImpressionCollector $impressionCollector
     * @param array $data
     * @param ProductCollectionFactory|null $productCollectionFactory
     * @internal param CategoryRepositoryInterface $categoryRepository
     * @internal param Data $urlHelper
     * @internal param RecommendationsContext $recommendationsContext
     * @internal param Config $config
     * @internal param array $data
     * @SuppressWarnings("PHPMD.ExcessiveParameterList")
     */
    public function __construct(
        ProductContext $productContext,
        PostHelper $postDataHelper,
        Resolver $layerResolver,
        TemplateFinder $templateFinder,
        CategoryRepositoryInterface $categoryRepository,
        Data $urlHelper,
        RecommendationsContext $recommendationsContext,
        Config $config,
        PreparePostDataFactory $preparePostDataFactory,
        private readonly Cache $cacheHelper,
        private readonly LinkedProductListItem $linkedProductListItemViewModel,
        private readonly RecommendationImpressionCollector $impressionCollector,
        array $data = [],
        ?ProductCollectionFactory $productCollectionFactory = null
    ) {
        parent::__construct(
            $productContext,
            $postDataHelper,
            $layerResolver,
            $categoryRepository,
            $urlHelper,
            $data
        );
        $this->recommendationsContext = $recommendationsContext;
        $this->config = $config;
        $this->templateFinder = $templateFinder;
        $this->preparePostDataFactory = $preparePostDataFactory;
        // Optional for backwards compatibility with classes that extend this block.
        $this->productCollectionFactory = $productCollectionFactory
            ?? ObjectManager::getInstance()->get(ProductCollectionFactory::class);
    }

    /**
     * @return int|bool|null
     */
    protected function getCacheLifetime()
    {
        if (!$this->cacheHelper->personalMerchandisingCanBeApplied()) {
            return parent::getCacheLifetime();
        }

        $this->setData('ttl', Cache::PRODUCT_LIST_TTL);
        $this->setData('cache_lifetime', Cache::PRODUCT_LIST_TTL);
        return $this->getData('cache_lifetime');
    }

    /**
     * @return string
     */
    public function getTemplate()
    {
        if (!$this->cacheHelper->shouldUseMerchandisingListing()) {
            return parent::getTemplate();
        }

        if ($this->cacheHelper->isHyvaTheme()) {
            return $this->getHyvaTemplate() ?? parent::getTemplate();
        }

        return 'Tweakwise_Magento2Tweakwise::product/list/items.phtml';
    }

    /**
     * @return Collection
     */
    public function getProductCollection()
    {
        // @phpstan-ignore-next-line
        return $this->_getProductCollection();
    }

    /**
     * {@inheritdoc}
     */
    public function toHtml()
    {
        /*
         * Unfortunately class \Magento\Catalog\ViewModel\Product\Listing\PreparePostData
         * does not exist in magento 2.3 but is used in magento 2.4.
         * Magento_Catalog::product/list/items.phtml line 265 wants a PreparePostData from the block rendering the template
         * PreparePostDataFactory tries to get an instance of that class if it is available, if it is
         * we add it as a view model so that we remain compatible with magento 2.3 and lower.
         *
         * We dont add it if some view model is already registered
         */
        if (!$this->getData('view_model') && $this->preparePostDataFactory->getPreparePostData()) {
            $this->setData('view_model', $this->preparePostDataFactory->getPreparePostData());
        }

        if ($this->cacheHelper->shouldUseMerchandisingListing()) {
            // The widget has no layout, the featured block on the category page gets these from the layout
            if (!$this->getData('view_model_linked_product_list_item')) {
                $this->setData('view_model_linked_product_list_item', $this->linkedProductListItemViewModel);
            }

            $this->addItemRendererBlocks();
        }

        try {
            $this->_getProductCollection();
        } catch (ApiException $e) {
            return '';
        }

        return parent::toHtml();
    }

    /**
     * @return string|null
     */
    protected function getHyvaTemplate(): ?string
    {
        return null;
    }

    /**
     * The widget can be placed on any page, so the blocks that render the items might not be in the layout.
     *
     * @return void
     */
    private function addItemRendererBlocks(): void
    {
        $layout = $this->getLayout();
        $blocks = [
            'tweakwise.catalog.linked.product.list.item' => 'Tweakwise_Magento2Tweakwise::product/list/linked-item.phtml',
            'tweakwise.catalog.product.list.visual' => 'Tweakwise_Magento2Tweakwise::product/list/visual.phtml',
        ];

        if ($this->cacheHelper->isHyvaTheme()) {
            $blocks = ['tweakwise.catalog.product.list.visual' => 'Tweakwise_TweakwiseHyva::product/list/visual.phtml'];
        }

        foreach ($blocks as $name => $template) {
            if ($layout->getBlock($name)) {
                continue;
            }

            $layout->createBlock(AbstractProduct::class, $name, ['data' => ['template' => $template]]);
        }
    }

    /**
     * {@inheritdoc}
     */
    protected function _getProductCollection()
    {
        if ($this->_productCollection === null) {
            if (!$this->checkRecommendationEnabled()) {
                $this->_productCollection = $this->createEmptyProductCollection();
            } else {
                $this->configureRequest($this->recommendationsContext->getRequest());

                try {
                    $this->_productCollection = $this->recommendationsContext->getCollection();
                } catch (ApiException $e) {
                    $this->_productCollection = $this->createEmptyProductCollection();
                    return $this->_productCollection;
                }

                if ($this->_productCollection->getSize() > 0) {
                    $this->impressionCollector->add($this->recommendationsContext->getTweakwiseRequestId());
                }
            }
        }

        return $this->_productCollection;
    }

    /**
     * @return ProductCollection
     */
    private function createEmptyProductCollection(): ProductCollection
    {
        return $this->productCollectionFactory->create()->addFieldToFilter('entity_id', ['null' => true]);
    }

    /**
     * @return bool
     */
    protected function checkRecommendationEnabled(): bool
    {
        return $this->config->isRecommendationsEnabled(Config::RECOMMENDATION_TYPE_FEATURED);
    }

    /**
     * @param FeaturedRequest $request
     * @return void
     */
    protected function configureRequest(FeaturedRequest $request)
    {
        $category = $this->_coreRegistry->registry('current_category');
        if ($category instanceof Category) {
            $templateId = $this->templateFinder->forCategory($category, Config::RECOMMENDATION_TYPE_FEATURED);
            if (!$templateId) {
                $templateId = $this->config->getRecommendationsTemplate(Config::RECOMMENDATION_TYPE_FEATURED);
            }
        } else {
            $templateId = $this->config->getRecommendationsTemplate(Config::RECOMMENDATION_TYPE_FEATURED);
        }

        $request->setTemplate($templateId);
    }
}
