<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

use OxidEsales\Eshop\Core\DatabaseProvider;
use OxidEsales\OxidEshopUpdateComponent\Module\Rector\Rules\DatabaseNumericFieldAccessToStringKeyRule;
use OxidEsales\OxidEshopUpdateComponent\Module\Rector\Rules\DatabaseParameterPrefixRule;
use OxidEsales\OxidEshopUpdateComponent\Module\Rector\Rules\DatabaseRemoveSetFetchModeRule;
use OxidEsales\OxidEshopUpdateComponent\Module\Rector\Rules\DatabaseRowNumericIndexAccessToArrayValuesRule;
use OxidEsales\OxidEshopUpdateComponent\Module\Rector\Rules\QueryBuilderRule;
use Rector\Config\RectorConfig;
use Rector\Doctrine\Set\DoctrineSetList;
use Rector\Removing\Rector\ClassMethod\ArgumentRemoverRector;
use Rector\Removing\ValueObject\ArgumentRemover;

return static function (RectorConfig $rectorConfig): void {
    $rectorConfig->import(DoctrineSetList::COMPOSER_BASED);

    $rectorConfig->rule(DatabaseParameterPrefixRule::class);
    $rectorConfig->rule(DatabaseRemoveSetFetchModeRule::class);
    $rectorConfig->rule(DatabaseNumericFieldAccessToStringKeyRule::class);
    $rectorConfig->rule(DatabaseRowNumericIndexAccessToArrayValuesRule::class);
    $rectorConfig->rule(QueryBuilderRule::class);

    $rectorConfig->ruleWithConfiguration(
        ArgumentRemoverRector::class,
        [
            new ArgumentRemover(DatabaseProvider::class, 'getDb', 0, null),
            new ArgumentRemover(DatabaseProvider::class, 'getMaster', 0, null),
        ]
    );
};
