# Internals

## Demo

The `demo/` directory contains a small standalone demo app that uses the package directly from `src/` and demonstrates
`GridView`, `ListView`, and `DetailView` with the bundled `bootstrap5` theme. It relies on the root `vendor/` directory,
so install the package dependencies first if needed:

```shell
composer install
```

Run the demo with the system PHP built-in server:

```shell
cd demo
make up
```

The demo is available at `http://127.0.0.1:8080/`. PHP binary, host, and port can be overridden, for example:

```shell
make up PHP=php8.5 PORT=8081
```

## Unit testing

The package is tested with [PHPUnit](https://phpunit.de/). To run tests:

```shell
./vendor/bin/phpunit
```

## Mutation testing

The package tests are checked with [Infection](https://infection.github.io/) mutation framework. To run it:

```shell
./vendor/bin/infection
```

## Static analysis

The code is statically analyzed with [Psalm](https://psalm.dev/). To run static analysis:

```shell
./vendor/bin/psalm
```

## Code style

Use [Rector](https://github.com/rectorphp/rector) to make codebase follow some specific rules or
use either newest or any specific version of PHP:

```shell
./vendor/bin/rector
```

## Dependencies

Use [Composer Dependency Analyser](https://github.com/shipmonk-rnd/composer-dependency-analyser) to detect unknown,
shadow, and unused [Composer](https://getcomposer.org) dependencies:

```shell
./vendor/bin/composer-dependency-analyser
```
