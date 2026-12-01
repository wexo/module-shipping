<?php

namespace Wexo\Shipping\Model\Cache\Type;

use Magento\Framework\App\Cache\Type\FrontendPool;
use Magento\Framework\Cache\Frontend\Decorator\TagScope;

/**
 * Cache type holding OpenStreetMap tiles for the parcel shop map
 */
class MapTile extends TagScope
{
    public const TYPE_IDENTIFIER = 'wexo_shipping_map_tiles';
    public const CACHE_TAG = 'WEXO_SHIPPING_MAP_TILES';

    /**
     * @param FrontendPool $cacheFrontendPool
     */
    public function __construct(FrontendPool $cacheFrontendPool)
    {
        parent::__construct($cacheFrontendPool->get(self::TYPE_IDENTIFIER), self::CACHE_TAG);
    }
}
