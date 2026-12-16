<?php

namespace Nexus\Tests\Feature;

use Nexus\Facades\Nexus;
use Nexus\Fields\BelongsTo;
use Nexus\Fields\Boolean;
use Nexus\Fields\Field;
use Nexus\Fields\ID;
use Nexus\Fields\Select;
use Nexus\Fields\Text;
use Nexus\Fields\Textarea;
use Nexus\Tests\Fixtures\Category;
use Nexus\Tests\Fixtures\Note;
use Nexus\Tests\Fixtures\NoteController;
use Nexus\Tests\Fixtures\Resources;
use Nexus\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

class FieldsTest extends TestCase
{
    private const EVIL = '"><script>alert(1)</script>';

    /**
     * Add the pages that the links of the fields open.
     *
     * @param  \Illuminate\Routing\Router  $router
     * @return void
     */
    protected function defineRoutes($router)
    {
        Nexus::resource('notes', '\\' . NoteController::class);
    }

    /**
     * Render a field in each of the places it can be.
     *
     * @param  \Nexus\Fields\Field  $field
     * @param  \Nexus\Tests\Fixtures\Note  $note
     * @return array{index: string, show: string, form: string}
     */
    private function render(Field $field, Note $note): array
    {
        $this->app['request']->setRouteResolver(fn () => $this->app['router']->getRoutes()->getByName('notes.index'));
        form()->setModel($note);
        $resource = new Resources\Note($note);

        return [
            'index' => $field->renderForIndex($note, $resource)->render(),
            'show' => $field->renderForShow($note)->render(),
            'form' => $field->renderForForm($note, $resource)->render(),
        ];
    }

    /**
     * Each type of field.
     *
     * @return array<string, array{\Closure(): \Nexus\Fields\Field}>
     */
    public static function fields(): array
    {
        return [
            'ID' => [fn () => ID::make()],
            'Text' => [fn () => Text::make('Título', 'title')],
            'linkable Text' => [fn () => Text::make('Título', 'title')->linkable()],
            'Text with a callback' => [fn () => Text::make('Título', 'title')->displayUsing(fn ($item, $value) => "«{$value}»")],
            'Textarea' => [fn () => Textarea::make('Texto', 'body')],
            'Boolean' => [fn () => Boolean::make('Pública', 'is_public')],
            'Select' => [fn () => Select::make('Color', 'color')->withOptions(['red' => 'Rojo', self::EVIL => self::EVIL])],
            'Select without options' => [fn () => Select::make('Color', 'color')],
            'BelongsTo' => [fn () => BelongsTo::make('Categoría', 'category_id', Resources\Category::class)],
        ];
    }

    /**
     * Whatever people write is shown as text, not run.
     *
     * @param  \Closure(): \Nexus\Fields\Field  $make
     */
    #[Test]
    #[DataProvider('fields')]
    public function fields_show_in_every_page_without_running_what_people_wrote(\Closure $make): void
    {
        $category = Category::create(['name' => self::EVIL]);
        $note = Note::create(['title' => self::EVIL, 'body' => self::EVIL, 'color' => self::EVIL, 'category_id' => $category->id]);

        foreach ($this->render($make(), $note) as $place => $html) {
            $this->assertStringNotContainsString('<script>', $html, $place);
        }
    }

    #[Test]
    public function linkable_fields_open_the_form_and_cross_out_the_disabled(): void
    {
        $note = Note::create(['title' => 'Uno']);
        $field = Text::make('Título', 'title')->linkable();

        $this->assertStringContainsString('<a href="' . route('notes.edit', $note->id) . '">Uno</a>', $this->render($field, $note)['index']);

        $note->delete();
        $this->assertStringContainsString('<s class="text-danger">Uno</s>', $this->render($field, $note)['index']);
    }

    #[Test]
    public function a_select_shows_the_name_of_the_current_option_and_marks_it_in_the_form(): void
    {
        $field = Select::make('Color', 'color')->withOptions(['red' => 'Rojo', 'blue' => 'Azul']);
        $html = $this->render($field, Note::create(['title' => 'Uno', 'color' => 'blue']));

        $this->assertSame('Azul', trim($html['index']));
        $this->assertSame('Azul', trim($html['show']));
        $this->assertStringContainsString('<select class="form-control"', $html['form']);
        $this->assertStringContainsString('<option value="red">Rojo</option>', $html['form']);
        $this->assertStringContainsString('<option value="blue" selected="selected">Azul</option>', $html['form']);
    }

    #[Test]
    public function a_select_shows_values_that_are_no_longer_an_option_and_nothing_without_a_value(): void
    {
        $field = Select::make('Color', 'color')->withOptions(['red' => 'Rojo']);

        $this->assertSame('green', trim($this->render($field, Note::create(['title' => 'Uno', 'color' => 'green']))['index']));
        $this->assertSame('', trim($this->render($field, Note::create(['title' => 'Dos']))['index']));
    }

    #[Test]
    public function the_form_of_a_relationship_has_its_options_and_marks_the_current_one(): void
    {
        $ideas = Category::create(['name' => 'Ideas']);
        $tasks = Category::create(['name' => 'Tareas']);
        $note = Note::create(['title' => 'Uno', 'category_id' => $tasks->id]);

        $html = $this->render(BelongsTo::make('Categoría', 'category_id', Resources\Category::class)->nullable(), $note)['form'];

        $this->assertStringContainsString("<option value=\"{$ideas->id}\">Ideas</option>", $html);
        $this->assertStringContainsString("<option value=\"{$tasks->id}\" selected=\"selected\">Tareas</option>", $html);
        $this->assertStringContainsString('<option value="">--</option>', $html);
    }

    #[Test]
    public function each_page_only_has_its_fields(): void
    {
        $place = fn (Field $field) => array_keys(array_filter([
            'index' => $field->showOnIndex,
            'detail' => $field->showOnDetail,
            'create' => $field->showOnCreation,
            'update' => $field->showOnUpdate,
        ]));

        $this->assertSame(['index', 'detail', 'create', 'update'], $place(Text::make('x')));
        $this->assertSame(['index'], $place(Text::make('x')->onlyOnIndex()));
        $this->assertSame(['detail'], $place(Text::make('x')->onlyOnDetail()));
        $this->assertSame(['create', 'update'], $place(Text::make('x')->onlyOnForms()));
        $this->assertSame(['index', 'detail'], $place(Text::make('x')->exceptOnForms()));
        $this->assertSame(['index', 'detail', 'create'], $place(Text::make('x')->hideWhenUpdating()));
        $this->assertSame(['index', 'detail', 'update'], $place(Text::make('x')->hideWhenCreating()));
        $this->assertSame(['detail', 'create', 'update'], $place(Text::make('x')->hideFromIndex()));
        $this->assertSame(['index', 'create', 'update'], $place(Text::make('x')->hideFromDetail()));
        $this->assertSame(['index'], $place(ID::make()));
        $this->assertSame(['create', 'update'], $place(Textarea::make('x')));
    }
}
