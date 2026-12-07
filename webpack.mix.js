const fs = require('fs');
const mix = require('laravel-mix');
const path = require('path');

/**
 * Consumers publish public/ to public/vendor/nexus and resolve assets with
 * mix('/assets/...', 'vendor/nexus'), which reads public/mix-manifest.json.
 * Mix writes the root manifest (public path './'), so mirror its /public/*
 * entries there with the prefix stripped to keep the ?id= hashes current.
 */
function syncPublishedManifest() {
    const manifest = JSON.parse(fs.readFileSync(path.resolve('mix-manifest.json'), 'utf8'));
    const published = {};

    for (const [key, value] of Object.entries(manifest)) {
        if (key.startsWith('/public/')) {
            published[key.slice('/public'.length)] = value.slice('/public'.length);
        }
    }

    fs.writeFileSync(path.resolve('public/mix-manifest.json'), JSON.stringify(published, null, 4) + '\n');
}

/*
 |--------------------------------------------------------------------------
 | Mix Asset Management
 |--------------------------------------------------------------------------
 |
 | Mix provides a clean, fluent API for defining some Webpack build steps
 | for your Laravel application. By default, we are compiling the Sass
 | file for the application as well as bundling up all the JS files.
 |
 */

mix
    // Config
    .setPublicPath(path.resolve('./'))

    // Fonts
    // .copy('node_modules/boxicons/fonts', 'resources/assets/fonts/vendor/boxicons')
    // .copy('resources/assets/fonts', 'public/assets/fonts')
    .copy('node_modules/boxicons/fonts', 'public/assets/fonts/vendor/boxicons')

    // Copy
    .copy('resources/assets/css', 'public/assets/css')
    .copy('resources/assets/libs', 'public/assets/libs')
    // From npm rather than resources/assets/libs, so Dependabot reports its vulnerabilities
    .copy('node_modules/jquery/dist/jquery.min.js', 'public/assets/libs/jquery/dist/jquery.min.js')
    .copy('resources/assets/img', 'public/assets/img')

    // App
    .js('resources/assets/js/app.js', 'public/assets/js')
    // charset: false keeps Sass from emitting a BOM that postcss >= 8.5.x preserves mid-file
    .sass('resources/assets/scss/app.scss', 'public/assets/css', {
        sassOptions: { precision: 8, outputStyle: 'expanded', charset: false },
    })
    // .sass('resources/assets/scss/mango.scss', 'public/assets/css')
    // .sass('resources/assets/scss/berry.scss', 'public/assets/css')

    // .setPublicPath('public') // Reset the public path before versioning
    .version()
    .then(syncPublishedManifest)
;
