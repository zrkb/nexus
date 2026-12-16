<?php

namespace Nexus\Tests\Fixtures\Resources;

use Nexus\Fields\BelongsTo;
use Nexus\Fields\Boolean;
use Nexus\Fields\ID;
use Nexus\Fields\Text;
use Nexus\Fields\Textarea;
use Nexus\Resources\Resource;

class Note extends Resource
{
    public static $model = \Nexus\Tests\Fixtures\Note::class;

    public static $title = 'title';

    /**
     * {@inheritDoc}
     */
    public function fields()
    {
        return [
            ID::make(),
            Text::make('Título', 'title')->linkable(),
            Textarea::make('Texto', 'body'),
            Boolean::make('Pública', 'is_public')->trueLabel('Publicada')->falseLabel('Borrador'),
            BelongsTo::make('Categoría', 'category_id', Category::class)->nullable(),
        ];
    }

    /**
     * {@inheritDoc}
     */
    public function createRules(): array
    {
        return ['title' => 'required|max:50'];
    }

    /**
     * {@inheritDoc}
     */
    public function updateRules($resourceId): array
    {
        return ['title' => 'required|max:50'];
    }
}
