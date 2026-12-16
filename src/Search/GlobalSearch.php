<?php

namespace Nexus\Search;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Nexus\Models\AuthorizeAction;
use Throwable;

/**
 * Finds records of the resources listed in config('nexus.global_search') for
 * the search bar: in the database, or with Scout if the resource asks for it.
 */
class GlobalSearch
{
    /**
     * Determine if there is anything the signed-in admin can search.
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        return $this->resources()->isNotEmpty();
    }

    /**
     * Get the resources the signed-in admin can see.
     *
     * @return \Illuminate\Support\Collection<int, class-string<\Nexus\Resources\Resource>>
     */
    public function resources(): Collection
    {
        return collect(config('nexus.global_search'))
            ->filter(fn (string $resource) => admin()->can(AuthorizeAction::View . '_' . $resource::uriKey()))
            ->values();
    }

    /**
     * Find what matches in each resource, leaving out the ones without results.
     *
     * @param  string  $search
     * @return \Illuminate\Support\Collection<class-string<\Nexus\Resources\Resource>, \Illuminate\Support\Collection<int, \Nexus\Resources\Resource>>
     */
    public function find(string $search): Collection
    {
        // People paste numbers as they read them: "#1234"
        $search = ltrim(Str::squish($search), '# ');

        if ($search === '') {
            return collect();
        }

        return $this->resources()
            ->mapWithKeys(fn (string $resource) => [$resource => $this->findIn($resource, $search)])
            ->filter(fn (Collection $results) => $results->isNotEmpty());
    }

    /**
     * Find what matches in a resource. The record with that exact id goes first.
     *
     * @param  class-string<\Nexus\Resources\Resource>  $resource
     * @param  string  $search
     * @return \Illuminate\Support\Collection<int, \Nexus\Resources\Resource>
     */
    private function findIn(string $resource, string $search): Collection
    {
        return collect($this->byId($resource, $search))
            ->concat($this->withScout($resource, $search) ?? $this->inDatabase($resource, $search))
            ->unique(fn (Model $model) => $model->getKey())
            ->take($resource::$searchLimit)
            ->map(fn (Model $model) => new $resource($model))
            ->values();
    }

    /**
     * Find the record with a numeric id, if the resource is searched by it.
     *
     * @param  class-string<\Nexus\Resources\Resource>  $resource
     * @param  string  $search
     * @return iterable<int, \Illuminate\Database\Eloquent\Model>
     */
    private function byId(string $resource, string $search): iterable
    {
        $model = $resource::newModel();

        if (! ctype_digit($search) || $model->getKeyType() !== 'int' || ! in_array($model->getKeyName(), $resource::$search)) {
            return [];
        }

        return $this->restrict($model->newQuery(), $resource)->whereKey($search)->get();
    }

    /**
     * Find the records that have every word in any of the resource's columns.
     *
     * @param  class-string<\Nexus\Resources\Resource>  $resource
     * @param  string  $search
     * @return iterable<int, \Illuminate\Database\Eloquent\Model>
     */
    private function inDatabase(string $resource, string $search): iterable
    {
        $model = $resource::newModel();

        // "12" is the record 12, not also the 112 and the 1200: see byId()
        $columns = $model->getKeyType() === 'int'
            ? array_diff($resource::$search, [$model->getKeyName()])
            : $resource::$search;

        if (empty($columns)) {
            return [];
        }

        $query = $this->restrict($model->newQuery(), $resource);

        foreach (explode(' ', $search) as $word) {
            $query->where(function (Builder $query) use ($columns, $word, $model) {
                foreach ($columns as $column) {
                    if (str_contains($column, '.')) {
                        $query->orWhereRelation(Str::beforeLast($column, '.'), Str::afterLast($column, '.'), 'like', "%{$word}%");
                    } elseif ($column === $model->getKeyName()) {
                        // Short numbers use an end of the UUID. In the middle, "ada" would match by chance
                        $query->orWhereLike($query->qualifyColumn($column), "{$word}%")
                            ->orWhereLike($query->qualifyColumn($column), "%{$word}");
                    } else {
                        $query->orWhereLike($query->qualifyColumn($column), "%{$word}%");
                    }
                }
            });
        }

        return $query->limit($resource::$searchLimit)->get();
    }

    /**
     * Find the records with Scout, if the resource uses it and it works.
     *
     * @param  class-string<\Nexus\Resources\Resource>  $resource
     * @param  string  $search
     * @return iterable<int, \Illuminate\Database\Eloquent\Model>|null
     */
    private function withScout(string $resource, string $search): ?iterable
    {
        if (! $resource::$searchWithScout || in_array(config('scout.driver'), [null, false, 'null'], true)) {
            return null;
        }

        try {
            return $resource::scoutQuery($resource::$model::search($search))
                ->query(fn (Builder $query) => $this->restrict($query, $resource))
                ->take($resource::$searchLimit)
                ->get();
        } catch (Throwable $e) {
            // The bar asks while the admin writes: one report is enough
            if (Cache::add('nexus:global-search-failed', true, now()->addMinutes(10))) {
                report($e);
            }

            return null;
        }
    }

    /**
     * Apply the resource's own conditions, and leave the deleted records out.
     *
     * @param  \Illuminate\Database\Eloquent\Builder  $query
     * @param  class-string<\Nexus\Resources\Resource>  $resource
     * @return \Illuminate\Database\Eloquent\Builder
     */
    private function restrict(Builder $query, string $resource): Builder
    {
        // Scout brings them back, and so can a model's global scope
        if (method_exists($query->getModel(), 'trashed')) {
            $query->withoutTrashed();
        }

        $resource::searchQuery($query);

        return $query;
    }
}
