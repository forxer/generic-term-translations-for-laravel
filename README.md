Generic term translations for Laravel
=====================================

A plugin for [Laravel Lang](https://laravel-lang.com/) that provides generic term translations for Laravel project.

Consult [the glossary](GLOSSARY.md) to see all the terms available for translation.

Installation
------------

Require the project using Composer:

```
composer require forxer/generic-term-translations-for-laravel --dev
```

> **Upgrading from 1.x?** Read the [upgrade guide](UPGRADE.md) first.

Then use the locales publisher of [Laravel Lang](https://laravel-lang.com/) to add/update/reset or remove translations of this package:
- If you have never used [Laravel Lang](https://laravel-lang.com/): [add locales](https://laravel-lang.com/usage/add-locales.html).
- If you are already using [Laravel Lang](https://laravel-lang.com/): just [update the locales](https://laravel-lang.com/usage/update-locales.html).

Requirements
------------

- PHP `^8.4`
- `laravel-lang/publisher` `^16.0 || ^20.5`

Laravel Lang 16 and 20
----------------------

Both versions of the publisher publish the same `en` and `fr` values, through two mechanisms:

- `laravel-lang/publisher` 16 loads the plugin registered by the package's service provider, which reads `source/` and `locales/{locale}/php.json`.
- `laravel-lang/publisher` 20 discovers the package through its `laravel_lang.json` manifest, which points to generated copies of the sources (`source/publisher-20/`) and to dictionaries keyed by source value (`locales/{locale}/default.json`).

With both versions, `php artisan lang:update` rewrites every key this package provides in your `lang/{locale}/` files, so a hand-edited wording is lost on the next update; keys your application added to those files are kept. Keep your own wording in a separate translation file (with version 20, adding the file to `localization_main.skip` also lets you manage it yourself).

With `laravel-lang/publisher` 20, mind these differences:

- A package installed through a symlinked `path` repository is ignored: the publisher rejects linked manifests. Use `"symlink": false` in the repository options.
- A locale this package does not translate receives Laravel-Lang's shared translation of the English value where one exists, and the English value otherwise, where version 16 publishes the English values. Its 12 `_fem` terms show their generated source value instead (`all (feminine)` rather than `all`).

Usage
-----

This package provides translations for terms regularly used in projects.

You will find all the terms provided by this package in [the glossary](GLOSSARY.md).

Terms are categorized into different sections by source files. For example there is an `action.php` source file that defines `the add_something` key, you can use it like this:

```php
// "en" locale
trans('action.add_something', [
    'something' => 'a post',
]);

// return: "Add a post"

// "fr" locale
trans('action.add_something', [
    'something' => 'un article',
]);

// return: "Ajouter un article"
```

Be careful to escape the data that you do not control:

```php
trans('action.delete_something', [
    'something' => e($post->title),
]);
```

### Feminine and masculine gender

Some languages distinguish between feminine and masculine genders, for the same term the feminine key will then be suffixed by `_fem`. For example:

In English we use "all", while in French we use "toutes" in the feminine and "tous" in the masculine (see it on [Google Translate](https://translate.google.fr/?sl=en&tl=fr&text=all&op=translate)).

```php
// "en" locale
trans('misc.all'); // return: "all"

trans('misc.all_fem'); // return: "all"

// "fr" locale
trans('misc.all'); // return: "tous"

trans('misc.all_fem'); // return: "toutes"
```

Development steps
-----------------

1. From the package directory, run `composer update`
2. Update the sources as needed in `source/` files
3. Run the console command `php vendor/bin/lang sync`
4. Translate modifications in `locales/{locale}/php.json`
5. Run `composer glossary` to regenerate [GLOSSARY.md](GLOSSARY.md)
6. Run `composer publisher-20` to regenerate the `laravel-lang/publisher` 20 files
7. Run `composer test` to check key consistency across locales, the French typography, and that the generated files are up to date
8. Run `composer lint` to format the code
9. Commit changes

`GLOSSARY.md`, `laravel_lang.json`, `source/publisher-20/` and `locales/{locale}/default.json`
are generated files: they are built from `source/` and `locales/{locale}/php.json`, and must
never be edited by hand. `composer test` fails when they no longer match them.
