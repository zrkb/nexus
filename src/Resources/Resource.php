<?php

namespace Nexus\Resources;

use Illuminate\Support\Str;
use Nexus\Exceptions\MissingModelException;
use Nexus\Traits\ResourceFields;

abstract class Resource
{
    use ResourceFields;
    
    /**
     * The underlying model resource instance.
     *
     * @var \Illuminate\Database\Eloquent\Model
     */
    public $resource;

    /**
     * @var string
     */
    public $viewForIndex = 'nexus::resources/index';

    /**
     * @var string
     */
    public $viewForDetail = 'nexus::resources/show';

    /**
     * @var string
     */
    public $viewForCreation = 'nexus::resources/create';

    /**
     * @var string
     */
    public $viewForUpdate = 'nexus::resources/edit';

    /**
     * @var string
     */
    public $viewForForm = 'nexus::resources/form';

    /**
     * The columns that should be searched. A dot reaches a relationship: "artist.name".
     *
     * @var array
     */
    public static $search = [];

    /**
     * The most results of this resource that the search bar shows.
     *
     * @var int
     */
    public static $searchLimit = 5;

    /**
     * Search with Laravel Scout instead of in the columns of $search. The model
     * must use Scout's Searchable trait. If Scout is off or fails, the database answers.
     *
     * @var bool
     */
    public static $searchWithScout = false;

    /**
     * Create a new resource instance.
     *
     * @param  \Illuminate\Database\Eloquent\Model  $resource
     * @return void
     */
    public function __construct($resource)
    {
        $this->resource = $resource;
    }

    /**
     * Get the underlying model instance for the resource.
     *
     * @return \Illuminate\Database\Eloquent\Model
     */
    public function model()
    {
        return $this->resource;
    }

    /**
     * Get the displayable label of the resource.
     *
     * @return string
     */
    public static function label()
    {
        return Str::plural(class_basename(get_called_class()));
    }

    /**
     * Get the displayable singular label of the resource.
     *
     * @return string
     */
    public static function singularLabel()
    {
        return Str::singular(static::label());
    }

    /**
     * Get the value that should be displayed to represent the resource.
     *
     * @return string
     */
    public function title()
    {
        return $this->model()->getAttribute(static::$title);
    }

    /**
     * Get the search result subtitle for the resource.
     *
     * @return string|null
     */
    public function subtitle()
    {
        //
    }

    /**
     * Get the URL of the image shown next to the search result.
     *
     * @return string|null
     */
    public function image()
    {
        //
    }

    /**
     * Get the page that the search result opens.
     *
     * @return string
     */
    public function url()
    {
        return route(static::uriKey() . '.show', $this->model()->getKey());
    }

    /**
     * Adjust the query that gets the search results, with or without Scout:
     * scopes, relationships to load, and order.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @return void
     */
    public static function searchQuery($query)
    {
        //
    }

    /**
     * Adjust the Scout query, to add filters.
     *
     * @param  \Laravel\Scout\Builder  $query
     * @return \Laravel\Scout\Builder
     */
    public static function scoutQuery($query)
    {
        return $query;
    }

    /**
     * Get a fresh instance of the model represented by the resource.
     *
     * @return mixed
     */
    public static function newModel(...$args)
    {
        $model = static::$model;

        return new $model(...$args);
    }

    /**
     * Get the URI key for the resource.
     *
     * @return string
     */
    public static function uriKey()
    {
        return Str::plural(Str::kebab(class_basename(get_called_class())));
    }

    /**
     * Get the fields displayed by the resource.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    protected function fields()
    {
        return [];
    }

    public function createRules() : array
    {
        return [];
    }

    public function updateRules($resourceId) : array
    {
        return [];
    }
}
