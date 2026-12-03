<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\OxidEshopUpdateComponent\SslUrl\Migration;

use OxidEsales\EshopCommunity\Internal\Framework\Config\Dao\ShopConfigurationSettingDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Config\DataObject\ShopConfigurationSetting;
use OxidEsales\EshopCommunity\Internal\Framework\Config\DataObject\ShopSettingType;
use OxidEsales\EshopCommunity\Internal\Framework\Dao\EntryDoesNotExistDaoException;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;

readonly class SslUrlConfigurationMigrator implements SslUrlConfigurationMigratorInterface
{
    private const MALL_URL = 'sMallShopURL';
    private const MALL_SSL_URL = 'sMallSSLShopURL';
    private const LANGUAGE_URLS = 'aLanguageURLs';
    private const LANGUAGE_SSL_URLS = 'aLanguageSSLURLs';

    public function __construct(
        private ContextInterface $context,
        private ShopConfigurationSettingDaoInterface $shopConfigurationSettingDao,
    ) {}

    public function migrate(): void
    {
        foreach ($this->context->getAllShopIds() as $shopId) {
            $this->migrateMallUrl($shopId);
            $this->migrateLanguageUrls($shopId);
            $this->removeSslVariables($shopId);
        }
    }

    private function migrateMallUrl(int $shopId): void
    {
        $sslShopUrl = $this->getSettingValue($shopId, self::MALL_SSL_URL);
        if (!is_string($sslShopUrl) || $sslShopUrl === '') {
            return;
        }

        $this->saveSetting($shopId, self::MALL_URL, ShopSettingType::STRING, $sslShopUrl);
    }

    private function migrateLanguageUrls(int $shopId): void
    {
        $languageSslUrls = $this->getSettingValue($shopId, self::LANGUAGE_SSL_URLS);
        if (!is_array($languageSslUrls)) {
            return;
        }

        $languageSslUrls = array_filter(
            $languageSslUrls,
            static fn ($url): bool => is_string($url) && $url !== ''
        );

        if ($languageSslUrls === []) {
            return;
        }

        $languageUrls = $this->getSettingValue($shopId, self::LANGUAGE_URLS);

        $this->saveSetting(
            $shopId,
            self::LANGUAGE_URLS,
            ShopSettingType::ARRAY,
            array_replace(is_array($languageUrls) ? $languageUrls : [], $languageSslUrls)
        );
    }

    private function saveSetting(int $shopId, string $name, string $type, mixed $value): void
    {
        $this->shopConfigurationSettingDao->save(
            new ShopConfigurationSetting()
                ->setShopId($shopId)
                ->setName($name)
                ->setType($type)
                ->setValue($value)
        );
    }

    private function getSettingValue(int $shopId, string $name): mixed
    {
        try {
            return $this->shopConfigurationSettingDao->get($name, $shopId)->getValue();
        } catch (EntryDoesNotExistDaoException) {
            return null;
        }
    }

    private function removeSslVariables(int $shopId): void
    {
        foreach ([self::MALL_SSL_URL, self::LANGUAGE_SSL_URLS] as $name) {
            $this->shopConfigurationSettingDao->delete(
                new ShopConfigurationSetting()
                    ->setShopId($shopId)
                    ->setName($name)
            );
        }
    }
}
