<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\OxidEshopUpdateComponent\Tests\Integration\SslUrl\Migration;

use OxidEsales\EshopCommunity\Internal\Framework\Config\Dao\ShopConfigurationSettingDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Config\DataObject\ShopConfigurationSetting;
use OxidEsales\EshopCommunity\Internal\Framework\Config\DataObject\ShopSettingType;
use OxidEsales\EshopCommunity\Internal\Framework\Dao\EntryDoesNotExistDaoException;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;
use OxidEsales\EshopCommunity\Tests\Integration\IntegrationTestCase;
use OxidEsales\OxidEshopUpdateComponent\SslUrl\Migration\SslUrlConfigurationMigrator;
use OxidEsales\OxidEshopUpdateComponent\SslUrl\Migration\SslUrlConfigurationMigratorInterface;

final class SslUrlConfigurationMigratorTest extends IntegrationTestCase
{
    private const SHOP_ID = 1;
    private const URL_VARIABLES = ['sMallShopURL', 'sMallSSLShopURL', 'aLanguageURLs', 'aLanguageSSLURLs'];

    public function setUp(): void
    {
        parent::setUp();
        $this->deleteUrlVariables();
    }

    public function testSslMallUrlOverwritesMallUrl(): void
    {
        $this->saveSetting('sMallShopURL', ShopSettingType::STRING, 'http://oxid-eshop.com/');
        $this->saveSetting('sMallSSLShopURL', ShopSettingType::STRING, 'https://oxid-eshop.com/');

        $this->get(SslUrlConfigurationMigratorInterface::class)->migrate();

        $this->assertSame('https://oxid-eshop.com/', $this->getSettingValue('sMallShopURL'));
    }

    public function testMallUrlIsCreatedFromSslMallUrl(): void
    {
        $this->saveSetting('sMallSSLShopURL', ShopSettingType::STRING, 'https://oxid-ssl-eshop.com/');
        $this->get(SslUrlConfigurationMigratorInterface::class)->migrate();

        $this->assertSame('https://oxid-ssl-eshop.com/', $this->getSettingValue('sMallShopURL'));
    }

    public function testEmptySslMallUrlKeepsMallUrl(): void
    {
        $this->saveSetting('sMallShopURL', ShopSettingType::STRING, 'https://oxid-eshop.com/');
        $this->saveSetting('sMallSSLShopURL', ShopSettingType::STRING, '');
        $this->get(SslUrlConfigurationMigratorInterface::class)->migrate();

        $this->assertSame('https://oxid-eshop.com/', $this->getSettingValue('sMallShopURL'));
    }

    public function testSslMallUrlOverwritesEmptyMallUrl(): void
    {
        $this->saveSetting('sMallShopURL', ShopSettingType::STRING, '');
        $this->saveSetting('sMallSSLShopURL', ShopSettingType::STRING, 'https://ssl-shop.com/');

        $this->get(SslUrlConfigurationMigratorInterface::class)->migrate();

        $this->assertSame('https://ssl-shop.com/', $this->getSettingValue('sMallShopURL'));
    }

    public function testMallUrlIsMigratedForAllShops(): void
    {
        $this->saveSetting('sMallSSLShopURL', ShopSettingType::STRING, 'https://oxid-eshop-one.com/', 1);
        $this->saveSetting('sMallSSLShopURL', ShopSettingType::STRING, 'https://oxid-eshop-two.com/', 2);

        $this->createMigratorForShops([1, 2])
            ->migrate();

        $this->assertSame('https://oxid-eshop-one.com/', $this->getSettingValue('sMallShopURL', 1));
        $this->assertSame('https://oxid-eshop-two.com/', $this->getSettingValue('sMallShopURL', 2));
    }

    public function testAllShopsAreMigratedWhenMallUrlAlreadyExists(): void
    {
        $this->saveSetting('sMallShopURL', ShopSettingType::STRING, 'http://oxid-eshop-one.com/', 1);
        $this->saveSetting('sMallSSLShopURL', ShopSettingType::STRING, 'https://oxid-eshop-one.com/', 1);
        $this->saveSetting('sMallSSLShopURL', ShopSettingType::STRING, 'https://oxid-eshop-two.com/', 2);

        $this->createMigratorForShops([1, 2])->migrate();

        $this->assertSame('https://oxid-eshop-one.com/', $this->getSettingValue('sMallShopURL', 1));
        $this->assertSame('https://oxid-eshop-two.com/', $this->getSettingValue('sMallShopURL', 2));
    }

    public function testSslLanguageUrlsOverwriteLanguageUrlsPerLanguage(): void
    {
        $this->saveSetting('aLanguageURLs', ShopSettingType::ARRAY, [
            0 => 'http://oxid-eshop.de/',
            1 => 'http://oxid-eshop.com/'
        ]);
        $this->saveSetting('aLanguageSSLURLs', ShopSettingType::ARRAY, [
            0 => 'https://oxid-eshop.de/',
            1 => ''
        ]);

        $this->get(SslUrlConfigurationMigratorInterface::class)->migrate();

        $this->assertSame(
            [
                0 => 'https://oxid-eshop.de/',
                1 => 'http://oxid-eshop.com/'
            ],
            $this->getSettingValue('aLanguageURLs')
        );
    }

    public function testNullSslLanguageUrlKeepsLanguageUrl(): void
    {
        $this->saveSetting('aLanguageURLs', ShopSettingType::ARRAY, [
            0 => 'https://oxid-eshop.de/',
            1 => 'https://oxid-eshop.com/'
        ]);
        $this->saveSetting('aLanguageSSLURLs', ShopSettingType::ARRAY, [
            0 => '',
            1 => null
        ]);

        $this->get(SslUrlConfigurationMigratorInterface::class)->migrate();

        $this->assertSame(
            [
                0 => 'https://oxid-eshop.de/',
                1 => 'https://oxid-eshop.com/'
            ],
            $this->getSettingValue('aLanguageURLs')
        );
    }

    public function testSslLanguageUrlsWithoutValuesDoNotCreateLanguageUrls(): void
    {
        $this->saveSetting('aLanguageSSLURLs', ShopSettingType::ARRAY, [
            0 => '',
            1 => null
        ]);

        $this->get(SslUrlConfigurationMigratorInterface::class)->migrate();
        $this->assertNull($this->getSettingValue('aLanguageURLs'));
    }

    public function testSslVariablesAreRemovedForAllShops(): void
    {
        $this->saveSetting('sMallSSLShopURL', ShopSettingType::STRING, 'https://oxid-eshop-one.com/', 1);
        $this->saveSetting('sMallSSLShopURL', ShopSettingType::STRING, '', 2);
        $this->saveSetting('aLanguageSSLURLs', ShopSettingType::ARRAY, [0 => 'https://oxid-eshop.de/'], 1);
        $this->saveSetting('aLanguageSSLURLs', ShopSettingType::ARRAY, [0 => '', 1 => null], 2);

        $this->createMigratorForShops([1, 2])->migrate();

        foreach ([1, 2] as $shopId) {
            $this->assertNull($this->getSettingValue('sMallSSLShopURL', $shopId));
            $this->assertNull($this->getSettingValue('aLanguageSSLURLs', $shopId));
        }
    }

    private function saveSetting(string $name, string $type, mixed $value, int $shopId = self::SHOP_ID): void
    {
        $this->get(ShopConfigurationSettingDaoInterface::class)->save(
            new ShopConfigurationSetting()
                ->setShopId($shopId)
                ->setName($name)
                ->setType($type)
                ->setValue($value)
        );
    }

    private function getSettingValue(string $name, int $shopId = self::SHOP_ID): mixed
    {
        try {
            return $this->get(ShopConfigurationSettingDaoInterface::class)->get($name, $shopId)->getValue();
        } catch (EntryDoesNotExistDaoException) {
            return null;
        }
    }

    private function createMigratorForShops(array $shopIds): SslUrlConfigurationMigrator
    {
        $context = $this->createStub(ContextInterface::class);
        $context->method('getAllShopIds')->willReturn($shopIds);

        return new SslUrlConfigurationMigrator($context, $this->get(ShopConfigurationSettingDaoInterface::class));
    }

    private function deleteUrlVariables(): void
    {
        foreach ([1, 2] as $shopId) {
            foreach (self::URL_VARIABLES as $name) {
                $this->get(ShopConfigurationSettingDaoInterface::class)->delete(
                    new ShopConfigurationSetting()
                        ->setShopId($shopId)
                        ->setName($name)
                );
            }
        }
    }
}
