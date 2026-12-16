<?php

namespace Nexus\Tests\Feature;

use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Laravel\Scout\EngineManager;
use Nexus\Tests\Fixtures\Author;
use Nexus\Tests\Fixtures\Book;
use Nexus\Tests\Fixtures\BookResource;
use Nexus\Tests\Fixtures\FakeEngine;
use Nexus\Tests\Fixtures\Invoice;
use Nexus\Tests\Fixtures\InvoiceResource;
use Nexus\Tests\Fixtures\ScoutBookResource;
use Nexus\Tests\TestCase;
use PHPUnit\Framework\Attributes\Test;

class GlobalSearchTest extends TestCase
{
    /**
     * Add the routes of the host app's resources.
     *
     * @param  \Illuminate\Routing\Router  $router
     * @return void
     */
    protected function defineRoutes($router)
    {
        Route::get('admin/books/{book}')->name('books.show');
        Route::get('admin/invoices/{invoice}')->name('invoices.show');
    }

    /**
     * List the resources the search bar looks in.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        config(['nexus.global_search' => [BookResource::class, InvoiceResource::class]]);
    }

    /**
     * Search as the search bar does.
     *
     * @param  string  $search
     * @return \Illuminate\Testing\TestResponse
     */
    private function search(string $search): TestResponse
    {
        return $this->get(route('nexus.search', ['q' => $search]), ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => '*/*']);
    }

    /**
     * Turn Scout on, with a search server that only exists here.
     *
     * @param  int  ...$found
     * @return \Nexus\Tests\Fixtures\FakeEngine
     */
    private function useScout(int ...$found): FakeEngine
    {
        $engine = new FakeEngine;
        $engine->found = $found;

        $this->app->make(EngineManager::class)->extend('fake', fn () => $engine);
        config(['scout.driver' => 'fake', 'nexus.global_search' => [ScoutBookResource::class]]);

        return $engine;
    }

    #[Test]
    public function results_are_grouped_by_resource_and_link_to_the_record(): void
    {
        $this->actingAsAdmin('view_books', 'view_invoices');
        $book = Book::create(['name' => 'Rayuela', 'author_id' => Author::create(['name' => 'Julio Cortázar'])->id]);
        $invoice = Invoice::create(['customer' => 'Rayuela SA']);

        $this->search('rayu')
            ->assertOk()
            ->assertSeeInOrder([
                'Libros', route('books.show', $book->id), 'Rayuela', 'Julio Cortázar',
                'Facturas', route('invoices.show', $invoice->id), 'https://example.com/invoice.png', 'Rayuela SA',
            ]);
    }

    #[Test]
    public function every_word_has_to_match_in_any_column(): void
    {
        $this->actingAsAdmin('view_books');
        $author = Author::create(['name' => 'Julio Cortázar']);
        Book::create(['name' => 'Rayuela', 'author_id' => $author->id]);
        Book::create(['name' => 'Bestiario', 'author_id' => $author->id]);

        $this->search('  julio   rayuela ')->assertSee('Rayuela')->assertDontSee('Bestiario');
        $this->search('julio')->assertSee('Rayuela')->assertSee('Bestiario');
        $this->search('rayuela borges')->assertSee('Sin resultados')->assertDontSee('Libros');
    }

    #[Test]
    public function admins_only_find_what_they_can_see(): void
    {
        $this->actingAsAdmin('view_invoices');
        Book::create(['name' => 'Rayuela']);
        Invoice::create(['customer' => 'Rayuela SA']);

        $this->search('rayuela')->assertSee('Facturas')->assertDontSee('Libros');
    }

    #[Test]
    public function the_record_with_that_id_goes_first(): void
    {
        $this->actingAsAdmin('view_books');
        Book::insert(array_map(fn (int $id) => ['id' => $id, 'name' => "Tomo {$id}"], [2, 12, 120]));
        Book::insert(array_map(fn (int $id) => ['id' => $id, 'name' => 'Edición 2'], [300, 301, 302]));

        $response = $this->search('#2')->assertSeeInOrder(['Tomo 2<', 'Edición 2'], false);

        // The limit of the resource is 3
        $this->assertSame(3, substr_count($response->getContent(), 'role="option"'));

        // The id of another record is not a match by containing the number
        $this->search('30')->assertSee('Sin resultados');
    }

    #[Test]
    public function ids_that_are_text_match_by_how_they_start_or_end(): void
    {
        $this->actingAsAdmin('view_invoices');
        Invoice::create(['customer' => 'Ana'])->forceFill(['id' => '7ea73ae4-a5e5-4da7-9576-9a3ad3682fca'])->save();
        Invoice::create(['customer' => 'Bruno']);

        $this->search('#82FCA')->assertSee('Ana')->assertDontSee('Bruno');
        $this->search('7ea73')->assertSee('Ana')->assertDontSee('Bruno');
        $this->search('4da7-9576')->assertSee('Sin resultados');
    }

    #[Test]
    public function deleted_records_and_the_ones_the_resource_leaves_out_are_not_found(): void
    {
        $this->actingAsAdmin('view_books');
        $deleted = Book::create(['name' => 'Rayuela borrada']);
        $deleted->delete();
        $hidden = Book::create(['name' => 'Rayuela oculta', 'is_hidden' => true]);

        $this->search('rayuela')->assertSee('Sin resultados');
        $this->search($deleted->id)->assertSee('Sin resultados');
        $this->search($hidden->id)->assertSee('Sin resultados');

        $this->useScout($deleted->id, $hidden->id);
        $this->search('rayuela')->assertSee('Sin resultados');
    }

    #[Test]
    public function names_are_escaped(): void
    {
        $this->actingAsAdmin('view_books');
        Book::create(['name' => 'Rayuela <script>alert(1)</script>']);

        $this->search('rayuela')->assertSee('&lt;script&gt;', false)->assertDontSee('<script>', false);
    }

    #[Test]
    public function scout_answers_when_the_resource_uses_it(): void
    {
        $this->actingAsAdmin('view_books');
        $first = Book::create(['name' => 'Bestiario']);
        $second = Book::create(['name' => 'Rayuela']);
        $engine = $this->useScout($first->id, $second->id);

        $this->search('rayeula')->assertSeeInOrder(['Bestiario', 'Rayuela']);

        $this->assertSame('rayeula', $engine->asked[0]['query']);
        $this->assertSame('shelf', $engine->asked[0]['wheres'][0]['field']);
        $this->assertSame(3, $engine->asked[0]['limit']);
    }

    #[Test]
    public function the_database_answers_when_scout_fails(): void
    {
        Exceptions::fake();
        $this->actingAsAdmin('view_books');
        Book::create(['name' => 'Rayuela']);
        $this->useScout()->isDown = true;

        $this->search('rayu')->assertOk()->assertSee('Rayuela');
        $this->search('rayue')->assertOk()->assertSee('Rayuela');

        // The bar asks while the admin writes: one report, not one for each
        Exceptions::assertReportedCount(1);
    }

    #[Test]
    public function the_database_answers_when_scout_is_off(): void
    {
        $this->actingAsAdmin('view_books');
        Book::create(['name' => 'Rayuela']);
        config(['nexus.global_search' => [ScoutBookResource::class], 'scout.driver' => 'null']);

        $this->search('rayu')->assertOk()->assertSee('Rayuela');
    }

    #[Test]
    public function the_search_bar_only_shows_with_something_to_search(): void
    {
        $this->actingAsAdmin('view_books');
        $bar = 'data-global-search="' . route('nexus.search') . '"';

        $this->assertStringContainsString($bar, view('nexus::layouts/nav-start')->render());

        config(['nexus.global_search' => [InvoiceResource::class]]);
        $this->assertStringNotContainsString($bar, view('nexus::layouts/nav-start')->render());

        config(['nexus.global_search' => []]);
        $this->assertStringNotContainsString($bar, view('nexus::layouts/nav-start')->render());
    }

    #[Test]
    public function guests_go_to_the_login_and_come_back_to_the_page_they_were_on(): void
    {
        $this->from('/admin/books/1')->search('rayuela')->assertRedirect('/admin/login');

        $this->assertStringEndsWith('/admin/books/1', session('url.intended'));
    }
}
