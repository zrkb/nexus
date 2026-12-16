<?php

namespace Nexus\Tests\Fixtures;

use Nexus\Http\Controllers\BaseResourceController;

class NoteController extends BaseResourceController
{
    protected $resource = Resources\Note::class;
}
