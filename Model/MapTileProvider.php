<?php

namespace Wexo\Shipping\Model;

use Magento\Framework\App\Cache\StateInterface;
use Magento\Framework\HTTP\Client\CurlFactory;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;
use Throwable;
use Wexo\Shipping\Model\Cache\Type\MapTile;

/**
 * Fetches OpenStreetMap tiles and caches them, as required by the OSM tile usage policy:
 * https://operations.osmfoundation.org/policies/tiles/
 */
class MapTileProvider
{
    public const MAX_ZOOM = 19;

    /**
     * Policy: cache according to HTTP caching headers, or at least 7 days
     */
    public const MIN_TTL_SECONDS = 604800;

    private const TILE_URL = 'https://tile.openstreetmap.org/%d/%d/%d.png';
    private const TIMEOUT_SECONDS = 5;

    /**
     * @param CurlFactory $curlFactory
     * @param MapTile $cache
     * @param StateInterface $cacheState
     * @param StoreManagerInterface $storeManager
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly CurlFactory $curlFactory,
        private readonly MapTile $cache,
        private readonly StateInterface $cacheState,
        private readonly StoreManagerInterface $storeManager,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Whether the tile coordinates exist at the given zoom level
     *
     * @param int $zoom
     * @param int $x
     * @param int $y
     * @return bool
     */
    public function isValid(int $zoom, int $x, int $y): bool
    {
        if ($zoom < 0 || $zoom > self::MAX_ZOOM) {
            return false;
        }

        $tiles = 2 ** $zoom;

        return $x >= 0 && $x < $tiles && $y >= 0 && $y < $tiles;
    }

    /**
     * Get PNG contents of a tile, null when OpenStreetMap could not deliver it
     *
     * @param int $zoom
     * @param int $x
     * @param int $y
     * @return string|null
     */
    public function getTile(int $zoom, int $x, int $y): ?string
    {
        $cacheId = sprintf('wexo_shipping_map_tile_%d_%d_%d', $zoom, $x, $y);
        $useCache = $this->cacheState->isEnabled(MapTile::TYPE_IDENTIFIER);

        if ($useCache && ($tile = $this->cache->load($cacheId))) {
            return $tile;
        }

        $result = $this->fetch($zoom, $x, $y);
        if ($result === null) {
            return null;
        }

        [$tile, $ttl] = $result;
        if ($useCache) {
            $this->cache->save($tile, $cacheId, [MapTile::CACHE_TAG], $ttl);
        }

        return $tile;
    }

    /**
     * Download a tile from OpenStreetMap
     *
     * @param int $zoom
     * @param int $x
     * @param int $y
     * @return array{0: string, 1: int}|null Tile contents and cache lifetime in seconds
     */
    private function fetch(int $zoom, int $x, int $y): ?array
    {
        $url = sprintf(self::TILE_URL, $zoom, $x, $y);

        try {
            $curl = $this->curlFactory->create();
            $curl->setTimeout(self::TIMEOUT_SECONDS);
            $curl->addHeader('User-Agent', $this->getUserAgent());
            $curl->get($url);

            $headers = array_change_key_case($curl->getHeaders(), CASE_LOWER);
            $contentType = (string)($headers['content-type'] ?? '');

            if ($curl->getStatus() !== 200 || !str_starts_with($contentType, 'image/')) {
                $this->logger->warning('Shipping map tile request failed', [
                    'url' => $url,
                    'status' => $curl->getStatus(),
                    'content_type' => $contentType
                ]);
                return null;
            }

            return [$curl->getBody(), $this->getTtl($headers)];
        } catch (Throwable $e) {
            $this->logger->warning('Shipping map tile request failed', ['url' => $url, 'exception' => $e]);
        }

        return null;
    }

    /**
     * Lifetime from the tile's caching headers, never below the policy minimum
     *
     * @param array $headers Lowercased response headers
     * @return int
     */
    private function getTtl(array $headers): int
    {
        $ttl = 0;

        if (preg_match('/max-age=(\d+)/i', (string)($headers['cache-control'] ?? ''), $matches)) {
            $ttl = (int)$matches[1];
        } elseif (!empty($headers['expires']) && ($expires = strtotime((string)$headers['expires']))) {
            $ttl = $expires - time();
        }

        return max($ttl, self::MIN_TTL_SECONDS);
    }

    /**
     * Policy: identify the application with a valid User-Agent
     *
     * @return string
     */
    private function getUserAgent(): string
    {
        try {
            $baseUrl = $this->storeManager->getStore()->getBaseUrl();
        } catch (Throwable) {
            $baseUrl = '';
        }

        return trim('Wexo-Shipping-Magento/2 (parcel shop map; ' . $baseUrl . ')');
    }
}
