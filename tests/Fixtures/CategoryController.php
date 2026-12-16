<?php

namespace Nexus\Tests\Fixtures;

use Nexus\Http\Controllers\BaseResourceController;

class CategoryController extends BaseResourceController
{
    protected $resource = Resources\Category::class;
}
