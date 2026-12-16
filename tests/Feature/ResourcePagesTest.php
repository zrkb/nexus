<?php

namespace Nexus\Tests\Feature;

use Nexus\Facades\Nexus;
use Nexus\Tests\Fixtures\Category;
use Nexus\Tests\Fixtures\CategoryController;
use Nexus\Tests\Fixtures\Note;
use Nexus\Tests\Fixtures\NoteController;
use Nexus\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

/**
 * The pages a host app gets from a Resource and BaseResourceController.
 */
class ResourcePagesTest extends TestCase
{
    /**
     * Add the resources as a host app does.
     *
     * @param  \Illuminate\Routing\Router  $router
     * @return void
     */
    protected function defineRoutes($router)
    {
        Nexus::resource('notes', '\\' . NoteController::class);
        Nexus::resource('categories', '\\' . CategoryController::class);
    }

    /**
     * Sign in as an admin who can do everything with both resources.
     *
     * @return void
     */
    private function actingAsEditor(): void
    {
        $this->actingAsAdmin(...array_merge(...array_map(
            fn (string $action) => ["{$action}_notes", "{$action}_categories"],
            ['view', 'add', 'edit', 'delete'],
        )));
    }

    #[Test]
    public function each_action_asks_for_its_permission(): void
    {
        $note = Note::create(['title' => 'Uno']);
        $this->actingAsAdmin('view_notes');

        $this->get(route('notes.index'))->assertOk();
        $this->get(route('notes.show', $note->id))->assertOk();

        $this->get(route('notes.create'))->assertForbidden();
        $this->post(route('notes.store'), ['title' => 'Dos'])->assertForbidden();
        $this->get(route('notes.edit', $note->id))->assertForbidden();
        $this->put(route('notes.update', $note->id), ['title' => 'Dos'])->assertForbidden();
        $this->delete(route('notes.destroy', $note->id))->assertForbidden();
        $this->post(route('notes.restore', $note->id))->assertForbidden();
        $this->get(route('categories.index'))->assertForbidden();

        $this->assertSame(['Uno'], Note::pluck('title')->all());
    }

    #[Test]
    public function a_record_is_created(): void
    {
        $this->actingAsEditor();
        $category = Category::create(['name' => 'Ideas']);

        $this->get(route('notes.create'))->assertOk()->assertSee('name="title"', false)->assertSee('Ideas');
        $this->post(route('notes.store'), ['title' => ''])->assertSessionHasErrors('title');
        $this->post(route('notes.store'), ['title' => 'Uno', 'body' => 'Texto', 'is_public' => 1, 'category_id' => $category->id, 'secret' => 'x', 'id' => 50])
            ->assertRedirect(route('notes.index'))
            ->assertSessionHas('success');

        // Only what the model lets fill
        $note = Note::sole();
        $this->assertSame(['Uno', 'Texto', null], [$note->title, $note->body, $note->secret]);
        $this->assertNotSame(50, $note->id);
        $this->assertEquals($category->id, $note->category_id);
    }

    #[Test]
    public function a_record_is_listed_shown_and_edited(): void
    {
        $this->actingAsEditor();
        $category = Category::create(['name' => 'Ideas']);
        $note = Note::create(['title' => 'Uno', 'body' => 'Texto', 'is_public' => true, 'category_id' => $category->id]);

        $this->get(route('notes.index'))->assertOk()->assertSeeInOrder(['Título', 'Pública', 'Categoría', 'Uno', 'Publicada', 'Ideas', 'Activo']);
        $this->get(route('notes.show', $note->id))->assertOk()->assertSee('Uno')->assertSee('Publicada')->assertSee('Ideas');

        $this->get(route('notes.edit', $note->id))->assertOk()->assertSee('value="Uno"', false)->assertSee('>Texto</textarea>', false);
        $this->put(route('notes.update', $note->id), ['title' => str_repeat('a', 51)])->assertSessionHasErrors('title');
        $this->put(route('notes.update', $note->id), ['title' => 'Dos', 'is_public' => 0, 'secret' => 'x'])->assertRedirect(route('notes.show', $note->id));

        $note->refresh();
        $this->assertSame(['Dos', 'Texto', null], [$note->title, $note->body, $note->secret]);
        $this->get(route('notes.show', $note->id))->assertSee('Borrador');
    }

    #[Test]
    public function a_record_is_disabled_before_it_is_deleted(): void
    {
        $this->actingAsEditor();
        $note = Note::create(['title' => 'Uno']);

        $this->delete(route('notes.destroy', $note->id))->assertRedirect()->assertSessionHas('success');
        $this->assertSoftDeleted($note);

        // It's still in the panel, to bring it back
        $this->get(route('notes.index'))->assertSee('Uno')->assertSee('Inactivo');
        $this->get(route('notes.show', $note->id))->assertOk()->assertSee('Restaurar');
        $this->get(route('notes.edit', $note->id))->assertOk();
        $this->post(route('notes.restore', $note->id))->assertRedirect();
        $this->assertNotSoftDeleted($note);

        $this->delete(route('notes.destroy', $note->id));
        $this->delete(route('notes.destroy', $note->id))->assertRedirect(route('notes.index'));
        $this->assertModelMissing($note);
    }

    /**
     * Without soft deletes there is no second chance.
     */
    #[Test]
    public function a_record_that_can_not_be_disabled_is_deleted_at_once(): void
    {
        $this->actingAsEditor();
        $category = Category::create(['name' => 'Ideas']);

        $this->get(route('categories.index'))->assertOk()->assertSee('Ideas')->assertDontSee('Activo');
        $this->get(route('categories.show', $category->id))->assertOk();
        $this->delete(route('categories.destroy', $category->id))->assertRedirect(route('categories.index'));
        $this->assertModelMissing($category);
    }

    #[Test]
    public function what_does_not_exist_is_not_found(): void
    {
        $this->actingAsEditor();

        $this->get(route('notes.show', 999))->assertNotFound();
        $this->get(route('notes.edit', 999))->assertNotFound();
        $this->put(route('notes.update', 999), ['title' => 'Uno'])->assertNotFound();
        $this->delete(route('notes.destroy', 999))->assertNotFound();
        $this->post(route('notes.restore', 999))->assertNotFound();
        $this->delete(route('categories.destroy', 999))->assertNotFound();
    }
}
