<?php
/**
 * Copyright since 2007 PrestaShop SA and Contributors
 * PrestaShop is an International Registered Trademark & Property of PrestaShop SA
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Academic Free License version 3.0
 * that is bundled with this package in the file LICENSE.md.
 * It is also available through the world-wide-web at this URL:
 * https://opensource.org/licenses/AFL-3.0
 * If you did not receive a copy of the license and are unable to
 * obtain it through the world-wide-web, please send an email
 * to license@prestashop.com so we can send you a copy immediately.
 *
 * @author    PrestaShop SA and Contributors <contact@prestashop.com>
 * @copyright Since 2007 PrestaShop SA and Contributors
 * @license   https://opensource.org/licenses/AFL-3.0 Academic Free License version 3.0
 */

declare(strict_types=1);

namespace PrestaShop\Module\APIResources\ApiPlatform\Resources\Store;

use ApiPlatform\Metadata\ApiProperty;
use ApiPlatform\Metadata\ApiResource;
use PrestaShop\PrestaShop\Core\Domain\Store\Exception\StoreNotFoundException;
use PrestaShop\PrestaShop\Core\Search\Filters\StoreFilters;
use PrestaShopBundle\ApiPlatform\Metadata\PaginatedList;
use PrestaShopBundle\ApiPlatform\Provider\QueryListProvider;
use Symfony\Component\HttpFoundation\Response;

#[ApiResource(
    operations: [
        new PaginatedList(
            uriTemplate: '/stores',
            provider: QueryListProvider::class,
            scopes: ['store_read'],
            ApiResourceMapping: self::MAPPING,
            gridDataFactory: 'prestashop.core.grid.data.factory.store',
            filtersClass: StoreFilters::class,
            filtersMapping: self::FILTERS_MAPPING,
        ),
    ],
    normalizationContext: ['skip_null_values' => false],
    exceptionToStatus: [
        StoreNotFoundException::class => Response::HTTP_NOT_FOUND,
    ],
)]
class StoreList
{
    #[ApiProperty(identifier: true)]
    public int $storeId;

    public string $name;

    public string $address;

    public string $city;

    public string $postcode;

    public ?string $state;

    public ?string $country;

    public string $phone;

    public string $fax;

    public bool $enabled;

    /**
     * Maps the columns returned by StoreQueryBuilder to the API field names.
     */
    public const MAPPING = [
        '[id_store]' => '[storeId]',
        '[name]' => '[name]',
        '[address]' => '[address]',
        '[city]' => '[city]',
        '[postcode]' => '[postcode]',
        '[state]' => '[state]',
        '[country]' => '[country]',
        '[phone]' => '[phone]',
        '[fax]' => '[fax]',
        '[active]' => '[enabled]',
    ];

    /**
     * Maps the API field names used in filters and orderBy back to the grid filter names.
     */
    public const FILTERS_MAPPING = [
        '[storeId]' => '[id_store]',
        '[enabled]' => '[active]',
    ];
}
