<?php

namespace Wexo\Shipping\Controller\Tile;

use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\Result\Raw;
use Magento\Framework\Controller\Result\RawFactory;
use Wexo\Shipping\Model\MapTileProvider;

/**
 * Serves cached OpenStreetMap tiles to the parcel shop map: /wexoshippingmap/tile/get/z/{z}/x/{x}/y/{y}
 */
class Get implements HttpGetActionInterface
{
    /**
     * @param RequestInterface $request
     * @param RawFactory $rawFactory
     * @param MapTileProvider $mapTileProvider
     */
    public function __construct(
        private readonly RequestInterface $request,
        private readonly RawFactory $rawFactory,
        private readonly MapTileProvider $mapTileProvider
    ) {
    }

    /**
     * @inheritDoc
     */
    public function execute(): Raw
    {
        $result = $this->rawFactory->create();
        $params = [];

        foreach (['z', 'x', 'y'] as $name) {
            $value = (string)$this->request->getParam($name);
            if (!ctype_digit($value)) {
                return $this->error($result, 404);
            }
            $params[] = (int)$value;
        }

        [$zoom, $x, $y] = $params;
        if (!$this->mapTileProvider->isValid($zoom, $x, $y)) {
            return $this->error($result, 404);
        }

        $tile = $this->mapTileProvider->getTile($zoom, $x, $y);
        if ($tile === null) {
            return $this->error($result, 502);
        }

        $maxAge = MapTileProvider::MIN_TTL_SECONDS;

        return $result
            ->setHeader('Content-Type', 'image/png', true)
            ->setHeader('Cache-Control', 'public, max-age=' . $maxAge, true)
            ->setHeader('Pragma', 'cache', true)
            ->setHeader('Expires', gmdate('D, d M Y H:i:s', time() + $maxAge) . ' GMT', true)
            ->setContents($tile);
    }

    /**
     * Empty, uncached error response
     *
     * @param Raw $result
     * @param int $code
     * @return Raw
     */
    private function error(Raw $result, int $code): Raw
    {
        return $result
            ->setHttpResponseCode($code)
            ->setHeader('Cache-Control', 'no-store', true)
            ->setContents('');
    }
}
