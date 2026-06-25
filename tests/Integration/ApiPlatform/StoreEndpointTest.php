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

namespace PsApiResourcesTest\Integration\ApiPlatform;

use Store;
use Symfony\Component\HttpFoundation\Response;
use Tests\Resources\DatabaseDump;

class StoreEndpointTest extends ApiTestCase
{
    public static int $countryIdFR;

    public static \Store $store1;

    public static \Store $store2;

    public static \Store $store3;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::createApiClient(['store_read', 'store_write']);

        self::$countryIdFR = \Db::getInstance()->getValue('SELECT id_country FROM `' . _DB_PREFIX_ . 'country` WHERE iso_code="FR"');

        // @todo : Replace it when the endpoint POST /store will be available.
        self::$store1 = new \Store();
        self::$store1->name = [1 => 'Store 1'];
        self::$store1->address1 = [1 => 'Store Address 1'];
        self::$store1->address2 = [1 => 'Store Address 2'];
        self::$store1->postcode = '50320';
        self::$store1->city = 'La Haye-Pesnel';
        self::$store1->latitude = '48.79652506';
        self::$store1->longitude = '-1.39708137';
        self::$store1->phone = '0233000000';
        self::$store1->email = 'store1@domain.tld';
        self::$store1->active = true;
        self::$store1->id_country = self::$countryIdFR;
        self::$store1->save();

        self::$store2 = new \Store();
        self::$store2->name = [1 => 'Store 2'];
        self::$store2->address1 = [1 => 'Store Address 3'];
        self::$store2->address2 = [1 => 'Store Address 4'];
        self::$store2->postcode = '62720';
        self::$store2->city = 'Rinxent';
        self::$store2->latitude = '50.80461760';
        self::$store2->longitude = '1.73905362';
        self::$store2->phone = '0321000000';
        self::$store2->email = 'store2@domain.tld';
        self::$store2->active = true;
        self::$store2->id_country = self::$countryIdFR;
        self::$store2->save();

        self::$store3 = new \Store();
        self::$store3->name = [1 => 'Store 3'];
        self::$store3->address1 = [1 => 'Store Address 5'];
        self::$store3->address2 = [1 => 'Store Address 6'];
        self::$store3->postcode = '35340';
        self::$store3->city = 'Liffre';
        self::$store3->latitude = '48.21403115';
        self::$store3->longitude = '-1.50542581';
        self::$store3->phone = '0321000000';
        self::$store3->email = 'store3@domain.tld';
        self::$store3->active = true;
        self::$store3->id_country = self::$countryIdFR;
        self::$store3->save();
    }

    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();
        DatabaseDump::restoreTables(['store', 'store_lang', 'store_shop']);
    }

    public static function getProtectedEndpoints(): iterable
    {
        yield 'get endpoint' => [
            'GET',
            '/stores/1',
        ];

        yield 'toggle status endpoint' => [
            'PUT',
            '/stores/1/toggle-status',
        ];

        yield 'delete endpoint' => [
            'DELETE',
            '/stores/1',
        ];

        yield 'bulk set status endpoint' => [
            'PUT',
            '/stores/bulk-update-status',
        ];

        yield 'bulk delete endpoint' => [
            'DELETE',
            '/stores/bulk-delete',
        ];

        yield 'list endpoint' => [
            'GET',
            '/stores',
        ];
    }

    /**
     * Runs before the destructive tests below so the three stores created in
     * setUpBeforeClass are still present in the listing.
     */
    public function testListStores(): void
    {
        // Plain listing returns a paginated, structured collection.
        $stores = $this->listItems('/stores', ['store_read']);
        $this->assertGreaterThanOrEqual(3, $stores['totalItems']);
        $this->assertNotEmpty($stores['items']);

        // Filtering by city isolates store 2 created in setUpBeforeClass.
        $filtered = $this->listItems('/stores', ['store_read'], ['city' => 'Rinxent']);
        $this->assertEquals(1, $filtered['totalItems']);
        $this->assertEquals(['city' => 'Rinxent'], $filtered['filters']);

        $store = $filtered['items'][0];
        $this->assertEquals((int) self::$store2->id, $store['storeId']);
        $this->assertEquals('Store 2', $store['name']);
        $this->assertEquals('Store Address 3', $store['address']);
        $this->assertEquals('Rinxent', $store['city']);
        $this->assertEquals('62720', $store['postcode']);
        $this->assertEquals('0321000000', $store['phone']);
        $this->assertTrue($store['enabled']);
        // state and country come from LEFT JOINs; the French stores created here
        // have no state, so it is returned as null (skip_null_values is disabled).
        $this->assertArrayHasKey('state', $store);
        $this->assertNull($store['state']);
        $this->assertArrayHasKey('country', $store);
        $this->assertNotEmpty($store['country']);
        $this->assertArrayHasKey('fax', $store);

        // Filtering by the boolean status returns only matching stores.
        $enabled = $this->listItems('/stores', ['store_read'], ['city' => 'Rinxent', 'enabled' => true]);
        $this->assertNotEmpty($enabled['items']);
        foreach ($enabled['items'] as $enabledStore) {
            $this->assertTrue($enabledStore['enabled']);
        }

        // Sorting parameters are honoured and echoed back in the response.
        $sorted = $this->listItems('/stores?orderBy=storeId&sortOrder=desc', ['store_read']);
        $this->assertEquals('storeId', $sorted['orderBy']);
        $this->assertEquals('desc', $sorted['sortOrder']);

        // Pagination: a single-item first page, then the second page returns a different store.
        $firstPage = $this->listItems('/stores?limit=1&offset=0&orderBy=storeId&sortOrder=asc', ['store_read']);
        $this->assertCount(1, $firstPage['items']);
        $this->assertEquals(1, $firstPage['limit']);
        $this->assertEquals($stores['totalItems'], $firstPage['totalItems']);

        $secondPage = $this->listItems('/stores?limit=1&offset=1&orderBy=storeId&sortOrder=asc', ['store_read']);
        $this->assertCount(1, $secondPage['items']);
        $this->assertNotEquals(
            $firstPage['items'][0]['storeId'],
            $secondPage['items'][0]['storeId']
        );
    }

    public function testGetStore(): int
    {
        $storeId = (int) self::$store1->id;

        $store = $this->getItem('/stores/' . $storeId, ['store_read']);
        $this->assertEquals(
            [
                'storeId' => $storeId,
                'enabled' => true,
            ],
            $store
        );

        return $storeId;
    }

    /**
     * @depends testGetStore
     */
    public function testToggleStatusStore(int $storeId): int
    {
        $this->updateItem('/stores/' . $storeId . '/toggle-status', [], ['store_write'], Response::HTTP_NO_CONTENT);
        $updatedStore = $this->getItem('/stores/' . $storeId, ['store_read']);
        $this->assertEquals(
            [
                'storeId' => $storeId,
                'enabled' => false,
            ],
            $updatedStore
        );

        return $storeId;
    }

    /**
     * @depends testToggleStatusStore
     */
    public function testDeleteStore(int $storeId): void
    {
        $return = $this->deleteItem('/stores/' . $storeId, ['store_write']);
        // This endpoint return empty response and 204 HTTP code
        $this->assertNull($return);

        // Getting the item should result in a 404 now
        $this->getItem('/stores/' . $storeId, ['store_read'], Response::HTTP_NOT_FOUND);
    }

    /**
     * @depends testDeleteStore
     *
     * @return array<int>
     */
    public function testBulkStatusStore(): array
    {
        $bulkStoresId = [
            self::$store2->id,
            self::$store3->id,
        ];

        $this->updateItem('/stores/bulk-update-status', [
            'storeIds' => $bulkStoresId,
            'enabled' => false,
        ], ['store_write'], Response::HTTP_NO_CONTENT);

        foreach ($bulkStoresId as $storeId) {
            $store = $this->getItem('/stores/' . $storeId, ['store_read']);
            $this->assertEquals(false, $store['enabled']);
        }

        return $bulkStoresId;
    }

    /**
     * @depends testBulkStatusStore
     *
     * @param array<int> $bulkStoresId
     */
    public function testBulkDeleteStore(array $bulkStoresId): void
    {
        $this->bulkDeleteItems('/stores/bulk-delete', [
            'storeIds' => $bulkStoresId,
        ], ['store_write']);

        // Assert the provided stores have been removed
        foreach ($bulkStoresId as $storeId) {
            $this->getItem('/stores/' . $storeId, ['store_read'], Response::HTTP_NOT_FOUND);
        }
    }
}
