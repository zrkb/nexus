<?php

namespace Nexus\Tests\Fixtures;

use Illuminate\Database\Eloquent\Collection;
use Laravel\Scout\Builder;
use Laravel\Scout\Engines\NullEngine;
use RuntimeException;

/**
 * A search server that answers with the ids of $found, the best first.
 */
class FakeEngine extends NullEngine
{
    /** @var array<int, int> */
    public array $found = [];

    /** @var array<int, array{query: string, wheres: array<int, mixed>, limit: int|null}> */
    public array $asked = [];

    public bool $isDown = false;

    /**
     * {@inheritDoc}
     */
    public function search(Builder $builder)
    {
        $this->asked[] = ['query' => $builder->query, 'wheres' => $builder->wheres, 'limit' => $builder->limit];

        if ($this->isDown) {
            throw new RuntimeException('Connection refused');
        }

        return $this->found;
    }

    /**
     * {@inheritDoc}
     */
    public function map(Builder $builder, $results, $model)
    {
        return $model->getScoutModelsByIds($builder, $results)
            ->sortBy(fn ($found) => array_search($found->getKey(), $results))
            ->values();
    }
}
