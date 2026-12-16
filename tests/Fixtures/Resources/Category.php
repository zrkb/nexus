<?php

namespace Nexus\Tests\Fixtures\Resources;

use Nexus\Fields\ID;
use Nexus\Fields\Text;
use Nexus\Resources\Resource;

class Category extends Resource
{
    public static $model = \Nexus\Tests\Fixtures\Category::class;

    public static $title = 'name';

    /**
     * {@inheritDoc}
     */
    public function fields()
    {
        return [
            ID::make(),
            Text::make('Nombre', 'name'),
        ];
    }
}
