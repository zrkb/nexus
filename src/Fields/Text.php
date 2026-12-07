<?php

namespace Nexus\Fields;

use Illuminate\Support\HtmlString;

class Text extends Field
{
    /**
     * The field's component.
     *
     * @var string
     */
    public $component = 'text-field';

    /**
     * The meta data for the element.
     *
     * @var array
     */
    public $meta = [
        'extraAttributes' => [
            'class' => 'form-control',
        ],
    ];

    /**
     * Display the value as a link to the item's edit page, struck through when trashed.
     *
     * @return $this
     */
    public function linkable()
    {
        return $this->displayUsing(function ($item, $value) {
            $text = e($value);

            if ($item->hasSoftDelete() && $item->trashed()) {
                $text = "<s class=\"text-danger\">{$text}</s>";
            }

            return new HtmlString('<a href="' . e(resource('edit', $item->id)) . '">' . $text . '</a>');
        });
    }

    /**
     * Group the digits by thousands as the user types, e.g. 1.234.567.
     *
     * @return $this
     */
    public function asAmount()
    {
        $this->withExtraAttributes([
            'data-inputmask' => "'alias': 'numeric', 'groupSeparator': '.', 'radixPoint': ',', 'digits': 0",
        ]);

        return $this;
    }
}
