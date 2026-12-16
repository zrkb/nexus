<?php

namespace Nexus\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Scout\Searchable;

class Book extends Model
{
    use Searchable, SoftDeletes;

    protected $guarded = [];

    /**
     * Get who wrote the book.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo<\Nexus\Tests\Fixtures\Author, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }
}
