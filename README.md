# Nexus

> Nexus is an Admin Panel based on Laravel Framework

## Installation

### Requirements

* Composer
* PHP 8.3+
* Laravel Framework 12.x/13.x (use Nexus 1.x for Laravel 8–11)

### Installing Nexus

Run the following command in your console terminal:

```bash
$ composer require zrkb/nexus
```

Or if you want to download the files, add the following configuration to the composer.json file:

```json
    "repositories": [
        {
            "type": "path",
            "url": "../nexus"
        }
    ],
```

Now run:

```bash
$ composer require zrkb/nexus @dev
```

### Database Credentials

Next make sure to create a new database and add your database credentials to your `.env` file:

```ruby
DB_HOST=localhost
DB_DATABASE=laravel
DB_USERNAME=laravel
DB_PASSWORD=secret
```

### Run the installer

Finally, run the install command and migrate Artisan commands.

```bash
$ php artisan nexus:install
```

### Admin User

In order to create an user for the admin panel, run the next command:

```bash
$ php artisan nexus:user
```

### Admin User Provider

Your admin user must subclass from Nexus Admin Model, you can change this in `nexus.php` config file:

```php
'providers' => [
    'admins' => [
        'driver' => 'eloquent',
        'model' => \Nexus\Models\Admin::class,
    ],

    // ...
],
```

## Usage

### Defining resources

You may want to generate a new resource using the `nexus:crud` Artisan command:

```bash
$ php artisan nexus:crud Bookmark
```

This will create the following files:

```php
// Model
app/Models/Bookmark.php

// Controller
app/Http/Controllers/Backend/BookmarkController.php

// Migration
database/migrations/YYYY_MM_DD_HHIISS_create_bookmarks_table.php

// Views
resources/views/bookmarks/create.blade.php
resources/views/bookmarks/edit.blade.php
resources/views/bookmarks/form.blade.php
resources/views/bookmarks/index.blade.php
resources/views/bookmarks/show.blade.php
```

> **Note:** You may want to run `php artisan migrate` command to create the table in the database.

### Register Resources

Once the resource are created, we need to add them to the project:

#### 1. Add route

Edit your `routes/web.php` and the new resource:

```php
Nexus::resource('bookmarks', 'BookmarkController');
```

or the equivalent:

```php
Nexus::group(function () {
    Route::resource('bookmarks', 'BookmarkController');
});
```

#### 2. Add to sidebar

Edit your `resources/views/vendor/nexus/sidebar/user.blade.php` file and add the code below:

```php
<li>
    <a href="{{ route('bookmarks.index') }}"
        class="nav-link {{ is_route('bookmarks.index') ? 'active' : '' }}"
        role="button">
        <i class='bx bx-bookmarks'></i>
        <span>Bookmarks</span>
    </a>
</li>
```

That's all! You may refresh your dashboard page and you'll see a new item in the sidebar, click on it and explore your new resource.


### Search bar

The top bar has a search of every resource you list in `config/nexus.php`, in the order the results are shown:

```php
'global_search' => [
    \App\Resources\Order::class,
    \App\Resources\Bookmark::class,
],
```

Each admin only finds what they have permission to view (`view_bookmarks`). Without resources there is no search bar. `Ctrl`/`⌘` + `K` focuses it.

Each resource says how it's searched and shown:

```php
class Bookmark extends Resource
{
    public static $model = \App\Models\Bookmark::class;

    public static $title = 'name';

    // Columns. A dot reaches a relationship
    public static $search = ['id', 'name', 'author.name'];

    // All of these are optional
    public static $searchLimit = 5;

    public function subtitle()
    {
        return $this->model()->author?->name;
    }

    public function image()
    {
        return $this->model()->cover_url;
    }

    // The "show" page by default
    public function url()
    {
        return route('bookmarks.edit', $this->model()->getKey());
    }

    // Scopes, relationships to load, and order
    public static function searchQuery($query)
    {
        $query->with('author')->latest();
    }
}
```

A record is found when it has every word, each in any of the columns. Numeric ids match whole, and UUIDs by how they start or end. Deleted records are never found.

#### With Laravel Scout

If the model uses Scout's `Searchable` trait, the resource can search with it. When Scout is off (`SCOUT_DRIVER=null`) or fails, the columns of `$search` are searched instead:

```php
public static $searchWithScout = true;

// Optional filters
public static function scoutQuery($query)
{
    return $query->where('type', 'bookmark');
}
```

It's off by default because an index made for customers can leave out records that admins need.


## Upgrading to 4.2

To get the search bar, republish the assets with `php artisan vendor:publish --tag=nexus-assets --force` and add `global_search` to your `config/nexus.php`. If you published `layouts/nav-start` or `layouts/nav`, refresh them.


## Upgrading to 4.0

Nexus no longer ships jQuery or anything that depends on it. Republish the assets with `php artisan vendor:publish --tag=nexus-assets --force`, refresh any views you published to `resources/views/vendor/nexus`, and replace what your own code used:

| Removed | Use instead |
|---|---|
| `$` / `jQuery` | Plain JavaScript, or load jQuery yourself |
| DataTables | Nothing to change: `table.datatable` now gets search, sorting, CSV and print from List.js. Copy, Excel and PDF export are gone |
| jQuery Mask (`data-mask`) | [Inputmask](https://robinherbots.github.io/Inputmask) (`data-inputmask`) |
| Select2 | [Choices.js](https://github.com/Choices-js/Choices) (`data-choices`) |
| bootbox | `confirmModal({ title, message, cancelLabel, confirmLabel, onConfirm })` |
| daterangepicker, Moment.js | Nothing to change: `nexus::misc/scripts/daterangepicker` now uses flatpickr. Listen for `change` instead of `apply.daterangepicker` |
| fancybox | No replacement |


## Todo

* [x] Assign permissions automatically to role Developer when creating a resource
* [x] Add middleware for [auth routes redirect](https://laracasts.com/discuss/channels/general-discussion/l5-register-a-route-middleware-at-package?page=1) when login
* [x] Migration file stub
* [ ] Menus Admin
* [ ] Media Library Admin
* [ ] Conditionals for stubs files (Case: not all models will use SoftDelete feature)
* [ ] Analyze Scaffold vs Runtime Gen
* [ ] Separate blog as a package


## Tests

```bash
$ composer install
$ vendor/bin/phpunit
```


## Security

If you discover any security related issues, please use the issue tracker.

## Credits

- [Felix Ayala](http://felixaya.la)

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
