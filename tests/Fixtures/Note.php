<?php

namespace Nexus\Tests\Fixtures;

use Illuminate\Database\Eloquent\SoftDeletes;
use Nexus\Models\BaseModel;

class Note extends BaseModel
{
    use SoftDeletes;

    protected $fillable = ['title', 'body', 'is_public', 'color', 'category_id'];
}
