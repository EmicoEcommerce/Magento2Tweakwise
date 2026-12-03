<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Model;

use Emico\CodeCept\Test\Unit;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Mockery\MockInterface;
use Magento\Framework\Api\SearchCriteria\CollectionProcessorInterface;
use Tweakwise\Magento2Tweakwise\Api\Data\AttributeSlugInterfaceFactory;
use Tweakwise\Magento2Tweakwise\Api\Data\AttributeSlugSearchResultsInterfaceFactory;
use Tweakwise\Magento2Tweakwise\Model\AttributeSlug;
use Tweakwise\Magento2Tweakwise\Model\AttributeSlugRepository;
use Tweakwise\Magento2Tweakwise\Model\ResourceModel\AttributeSlug as AttributeSlugResource;
use Tweakwise\Magento2Tweakwise\Model\ResourceModel\AttributeSlug\Collection;
use Tweakwise\Magento2Tweakwise\Model\ResourceModel\AttributeSlug\CollectionFactory;
use Tweakwise\Test\Support\UnitTester;

class AttributeSlugRepositoryTest extends Unit
{
    use MockeryPHPUnitIntegration;

    protected UnitTester $tester;

    private AttributeSlugResource&MockInterface $resource;
    private AttributeSlugInterfaceFactory&MockInterface $entityFactory;
    private CollectionFactory&MockInterface $collectionFactory;
    private AttributeSlugSearchResultsInterfaceFactory&MockInterface $searchResultsFactory;
    private CollectionProcessorInterface&MockInterface $collectionProcessor;

    private AttributeSlugRepository $subject;

    protected function _before(): void
    {
        $this->resource = Mockery::mock(AttributeSlugResource::class);
        $this->entityFactory = Mockery::mock(AttributeSlugInterfaceFactory::class);
        $this->collectionFactory = Mockery::mock(CollectionFactory::class);
        $this->searchResultsFactory = Mockery::mock(AttributeSlugSearchResultsInterfaceFactory::class);
        $this->collectionProcessor = Mockery::mock(CollectionProcessorInterface::class);

        $this->tester->mockService(AttributeSlugResource::class, $this->resource);
        $this->tester->mockService(AttributeSlugInterfaceFactory::class, $this->entityFactory);
        $this->tester->mockService(CollectionFactory::class, $this->collectionFactory);
        $this->tester->mockService(AttributeSlugSearchResultsInterfaceFactory::class, $this->searchResultsFactory);
        $this->tester->mockService(CollectionProcessorInterface::class, $this->collectionProcessor);

        $this->subject = $this->tester->getObjectManager()->get(AttributeSlugRepository::class);
    }

    public function testSaveReusesExistingPrimaryKeyAndSkipsWriteWhenSlugIsUnchanged(): void
    {
        $attributeSlug = Mockery::mock(AttributeSlug::class);
        $attributeSlug->shouldReceive('getSlug')->once()->andReturn('color');
        $attributeSlug->shouldReceive('getStoreId')->once()->andReturn(1);
        $attributeSlug->shouldReceive('getAttribute')->once()->andReturn('Color');
        $attributeSlug->shouldReceive('setAttribute')->once()->with('color');
        $attributeSlug->shouldReceive('setData')->once()->with('id', 25);

        $existingByAttributeAndStore = Mockery::mock(AttributeSlug::class);
        $existingByAttributeAndStore->shouldReceive('getData')->once()->with('id')->andReturn(25);
        $existingByAttributeAndStore->shouldReceive('getSlug')->once()->andReturn('color');

        $existingCollection = Mockery::mock(Collection::class);
        $existingCollection->shouldReceive('addFieldToFilter')->twice()->andReturnSelf();
        $existingCollection->shouldReceive('getSize')->once()->andReturn(1);
        $existingCollection->shouldReceive('getFirstItem')->once()->andReturn($existingByAttributeAndStore);

        $this->collectionFactory->shouldReceive('create')->once()->andReturn($existingCollection);

        $this->resource->shouldNotReceive('save');

        $result = $this->subject->save($attributeSlug);

        $this->assertSame($attributeSlug, $result);
    }

    public function testSaveReusesExistingPrimaryKeyAndPersistsUpdatedSlug(): void
    {
        $attributeSlug = Mockery::mock(AttributeSlug::class);
        $attributeSlug->shouldReceive('getSlug')->once()->andReturn('color');
        $attributeSlug->shouldReceive('getStoreId')->once()->andReturn(1);
        $attributeSlug->shouldReceive('getAttribute')->once()->andReturn('Color');
        $attributeSlug->shouldReceive('setAttribute')->once()->with('color');
        $attributeSlug->shouldReceive('setData')->once()->with('id', 25);
        $attributeSlug->shouldReceive('setSlug')->once()->with('color');

        $existingByAttributeAndStore = Mockery::mock(AttributeSlug::class);
        $existingByAttributeAndStore->shouldReceive('getData')->once()->with('id')->andReturn(25);
        $existingByAttributeAndStore->shouldReceive('getSlug')->once()->andReturn('old-color');

        $existingCollection = Mockery::mock(Collection::class);
        $existingCollection->shouldReceive('addFieldToFilter')->twice()->andReturnSelf();
        $existingCollection->shouldReceive('getSize')->once()->andReturn(1);
        $existingCollection->shouldReceive('getFirstItem')->once()->andReturn($existingByAttributeAndStore);

        $emptyCollection = Mockery::mock(Collection::class);
        $emptyCollection->shouldReceive('addFieldToFilter')->twice()->andReturnSelf();
        $emptyCollection->shouldReceive('getSize')->once()->andReturn(0);

        $this->collectionFactory
            ->shouldReceive('create')
            ->twice()
            ->andReturn($existingCollection, $emptyCollection);

        $this->resource->shouldReceive('save')->once()->with($attributeSlug);

        $result = $this->subject->save($attributeSlug);

        $this->assertSame($attributeSlug, $result);
    }

    public function testSaveReusesAnUnchangedMixedCaseRowMissedByTheAttributeLookup(): void
    {
        $incoming = $this->slug('Royal Blue', 'royal-blue');
        $legacyOwner = $this->slug('Royal Blue', 'royal-blue', 10);

        $this->collectionFactory->shouldReceive('create')->twice()->andReturn(
            $this->lookup('attribute', 'royal blue', null),
            $this->lookup('slug', 'royal-blue', $legacyOwner)
        );
        $this->resource->shouldNotReceive('save');

        $this->assertSame($legacyOwner, $this->subject->save($incoming));
    }

    public function testSaveReturnsTheLegacyOwnerOfASuffixedSlugWithoutWriting(): void
    {
        $incoming = $this->slug('Écru', 'ecru');
        $incoming->setData('attribute_code', 'finish');
        $baseOwner = $this->slug('Ecru', 'ecru', 11);
        $legacyOwner = $this->slug('ÉCRU', 'ecru-1', 12);
        $legacyOwner->setData('attribute_code', 'color');

        $this->collectionFactory->shouldReceive('create')->times(3)->andReturn(
            $this->lookup('attribute', 'écru', null),
            $this->lookup('slug', 'ecru', $baseOwner),
            $this->lookup('slug', 'ecru-1', $legacyOwner)
        );
        $this->resource->shouldNotReceive('save');

        $result = $this->subject->save($incoming);

        $this->assertSame($legacyOwner, $result);
        $this->assertSame('color', $result->getData('attribute_code'));
        $this->assertSame('ecru-1', $result->getSlug());
    }

    public function testSaveKeepsTheSelectedRowWhenAnotherCaseVariantOwnsTheBaseSlug(): void
    {
        $incoming = $this->slug('Blue', 'blue');
        $selected = $this->slug('blue', 'old-blue', 22);
        $legacyOwner = $this->slug('Blue', 'blue', 21);

        $this->collectionFactory->shouldReceive('create')->times(3)->andReturn(
            $this->lookup('attribute', 'blue', $selected),
            $this->lookup('slug', 'blue', $legacyOwner),
            $this->lookup('slug', 'blue-1', null)
        );
        $this->resource->shouldReceive('save')->once()->with($incoming);

        $result = $this->subject->save($incoming);

        $this->assertSame(22, $result->getData('id'));
        $this->assertSame('blue-1', $result->getSlug());
    }

    private function slug(string $label, string $slug, ?int $id = null): AttributeSlug
    {
        $model = Mockery::mock(AttributeSlug::class)->makePartial();
        $model->setData(['attribute' => $label, 'slug' => $slug, 'store_id' => 2, 'id' => $id]);
        return $model;
    }

    private function lookup(string $field, string $value, ?AttributeSlug $row): Collection
    {
        $collection = Mockery::mock(Collection::class);
        $collection->shouldReceive('addFieldToFilter')->once()->with($field, $value)->andReturnSelf();
        $collection->shouldReceive('addFieldToFilter')->once()->with('store_id', '2')->andReturnSelf();
        $collection->shouldReceive('getSize')->once()->andReturn($row === null ? 0 : 1);
        if ($row !== null) {
            $collection->shouldReceive('getFirstItem')->once()->andReturn($row);
        }
        return $collection;
    }
}
