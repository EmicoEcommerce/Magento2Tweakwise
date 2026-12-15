<?php

declare(strict_types=1);

namespace Tweakwise\Test\Unit\Helper;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\DeploymentConfig;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Encryption\Encryptor;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Math\Random;
use Magento\Framework\ObjectManagerInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\DesignInterface;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tweakwise\Magento2Tweakwise\Helper\Cache;
use Tweakwise\Magento2Tweakwise\Model\Config as TweakwiseConfig;

class CacheTest extends TestCase
{
    public function testHashCacheKeyInfoCannotBeDerivedFromPublicValues(): void
    {
        $hash = $this->createCacheHelper('0123456789abcdef0123456789abcdef')
            ->hashCacheKeyInfo('42', 1, 2, '/i/m/image.jpg', 'default');
        $publicData = json_encode(['42', 1, 2, '/i/m/image.jpg', 'default']);

        $this->assertNotSame(sha1($publicData), $hash);
        $this->assertNotSame(hash('sha256', $publicData), $hash);
    }

    public function testHashCacheKeyInfoDependsOnCryptKey(): void
    {
        $first = $this->createCacheHelper('0123456789abcdef0123456789abcdef')
            ->hashCacheKeyInfo('42', 1, 2);
        $second = $this->createCacheHelper('fedcba9876543210fedcba9876543210')
            ->hashCacheKeyInfo('42', 1, 2);

        $this->assertNotSame($first, $second);
    }

    public function testHashCacheKeyInfoIsDeterministicPerCustomerGroup(): void
    {
        $cacheHelper = $this->createCacheHelper('0123456789abcdef0123456789abcdef');

        $this->assertSame(
            $cacheHelper->hashCacheKeyInfo('42', 1, 2),
            $cacheHelper->hashCacheKeyInfo('42', 1, 2)
        );
        $this->assertNotSame(
            $cacheHelper->hashCacheKeyInfo('42', 1, 0),
            $cacheHelper->hashCacheKeyInfo('42', 1, 2)
        );
    }

    public function testLoadRejectsUnsignedCacheKeyInfo(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cache->expects($this->never())->method('load');

        $cacheHelper = $this->createCacheHelper('0123456789abcdef0123456789abcdef', $cache);

        $this->assertSame('', $cacheHelper->load(sha1(json_encode(['42', 1, 2, '', 'default']))));
        $this->assertSame('', $cacheHelper->load('../' . str_repeat('a', 64)));
    }

    public function testLoadReturnsCardForSignedCacheKeyInfo(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cacheHelper = $this->createCacheHelper('0123456789abcdef0123456789abcdef', $cache);
        $hash = $cacheHelper->hashCacheKeyInfo('42', 1, 2);
        $cache->expects($this->once())
            ->method('load')
            ->with('product_card_' . $hash)
            ->willReturn('<div>card</div>');

        $this->assertSame('<div>card</div>', $cacheHelper->load($hash));
    }

    public function testEncryptorFallsBackToObjectManagerForExistingSubclasses(): void
    {
        $encryptor = $this->createMock(EncryptorInterface::class);
        $encryptor->expects($this->once())->method('hash')->willReturn(str_repeat('b', 64));
        $objectManager = $this->createMock(ObjectManagerInterface::class);
        $objectManager->method('get')->with(EncryptorInterface::class)->willReturn($encryptor);

        try {
            $previousObjectManager = ObjectManager::getInstance();
        } catch (RuntimeException) {
            $previousObjectManager = null;
        }

        ObjectManager::setInstance($objectManager);
        try {
            $cacheHelper = new Cache(
                $this->createMock(CacheInterface::class),
                $this->createMock(RequestInterface::class),
                $this->createMock(ScopeConfigInterface::class),
                $this->createMock(TweakwiseConfig::class),
                $this->createMock(DesignInterface::class),
                new Json()
            );
        } finally {
            if ($previousObjectManager) {
                ObjectManager::setInstance($previousObjectManager);
            }
        }

        $this->assertSame(str_repeat('b', 64), $cacheHelper->hashCacheKeyInfo('42', 1, 2));
    }

    private function createCacheHelper(string $cryptKey, ?CacheInterface $cache = null): Cache
    {
        $deploymentConfig = $this->createMock(DeploymentConfig::class);
        $deploymentConfig->method('get')
            ->with(Encryptor::PARAM_CRYPT_KEY)
            ->willReturn($cryptKey);

        return new Cache(
            $cache ?? $this->createMock(CacheInterface::class),
            $this->createMock(RequestInterface::class),
            $this->createMock(ScopeConfigInterface::class),
            $this->createMock(TweakwiseConfig::class),
            $this->createMock(DesignInterface::class),
            new Json(),
            new Encryptor($this->createMock(Random::class), $deploymentConfig)
        );
    }
}
