<?php

namespace Nexus\Tests\Feature;

use Nexus\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ErrorPagesTest extends TestCase
{
    /**
     * The errors that have a page.
     *
     * @return array<int, array{int}>
     */
    public static function codes(): array
    {
        return [401 => [401], 403 => [403], 404 => [404], 419 => [419], 429 => [429], 500 => [500], 503 => [503]];
    }

    #[Test]
    #[DataProvider('codes')]
    public function each_error_has_its_page_for_guests_and_in_the_panel(int $code): void
    {
        $data = ['exception' => new HttpException($code)];

        $this->assertStringContainsString('<h1', view("nexus::errors/{$code}", $data)->render());

        $this->actingAsAdmin();
        $this->assertStringContainsString('<h1', view("nexus::errors/{$code}", $data)->render());
    }
}
