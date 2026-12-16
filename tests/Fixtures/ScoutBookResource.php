<?php

namespace Nexus\Tests\Fixtures;

class ScoutBookResource extends BookResource
{
    public static $searchWithScout = true;

    /**
     * {@inheritDoc}
     */
    public static function scoutQuery($query)
    {
        return $query->where('shelf', 'admin');
    }
}
