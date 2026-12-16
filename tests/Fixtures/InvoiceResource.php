<?php

namespace Nexus\Tests\Fixtures;

use Nexus\Resources\Resource;

class InvoiceResource extends Resource
{
    public static $model = Invoice::class;

    public static $title = 'customer';

    public static $search = ['id', 'customer'];

    /**
     * {@inheritDoc}
     */
    public static function uriKey()
    {
        return 'invoices';
    }

    /**
     * {@inheritDoc}
     */
    public static function label()
    {
        return 'Facturas';
    }

    /**
     * {@inheritDoc}
     */
    public function image()
    {
        return 'https://example.com/invoice.png';
    }
}
