<?php

namespace Nexus\Tests\Fixtures;

use Nexus\Resources\Resource;

class BookResource extends Resource
{
    public static $model = Book::class;

    public static $title = 'name';

    public static $search = ['id', 'name', 'author.name'];

    public static $searchLimit = 3;

    /**
     * {@inheritDoc}
     */
    public static function uriKey()
    {
        return 'books';
    }

    /**
     * {@inheritDoc}
     */
    public static function label()
    {
        return 'Libros';
    }

    /**
     * {@inheritDoc}
     */
    public function subtitle()
    {
        return $this->model()->author?->name;
    }

    /**
     * {@inheritDoc}
     */
    public static function searchQuery($query)
    {
        $query->with('author')->where('is_hidden', false)->latest('id');
    }
}
