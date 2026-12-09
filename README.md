# Spryker PHPStan Extensions
[![Build Status](https://github.com/spryker-sdk/phpstan-spryker/workflows/CI/badge.svg?branch=master)](https://github.com/spryker-sdk/phpstan-spryker/actions?query=workflow%3ACI+branch%3Amaster)
[![Minimum PHP Version](http://img.shields.io/badge/php-%3E%3D%208.3-8892BF.svg)](https://php.net/)
[![License](https://poser.pugx.org/spryker/code-sniffer/license.svg)](https://packagist.org/packages/spryker-sdk/phpstan-spryker)

* [PHPStan](https://github.com/phpstan/phpstan)
* [Spryker](https://spryker.com/)

This extension provides following features:

* Notifies you when you try to use `getConfig()`, `getClient()`, `getFacade()`, `getFactory()`, `getSharedConfig()`, `getQueryContainer()` methods without specifying theirs types in a class's DocBlock.
* Opt-in (`rules.neon`): `sprykerSuite.propelConvertedColumnRawWrite` flags writes of Propel ENUM, ARRAY and SET columns that skip the value conversion: `update([...])` with such a column as key and `Criteria::add()`, `addAnd()`, `addOr()`, `addCond()` with its `COL_*` constant. These columns are stored in a converted form (an ENUM as the index of its value), which only the entity setters and the generated `filterBy*()` methods apply. MariaDB casts the raw value by luck, PostgreSQL rejects it. The column types are read from the `*.schema.xml` files listed in the `sprykerPropelSchemaFilePatterns` parameter (relative to the working directory; the defaults fit the Spryker suite and projects), so no built ORM is needed. `where()` is flagged only with a binding type and a raw `table.column` name; a phpName clause (`Status = ?`) is converted by Propel. `update([...], null, true)` is accepted because it saves through the entity setters.


## Usage

### How to use in Spryker projects
To use this extension, require it in [Composer](https://getcomposer.org/). Make sure you include the repo as `require-dev` dependency:
```
composer require --dev spryker-sdk/phpstan-spryker
```

You can use [phpstan/extension-installer](https://github.com/phpstan/extension-installer) to automatically load the configuration:
```
composer require --dev phpstan/extension-installer
```

Or include the `extension.neon` manually in your project's PHPStan config:

```
includes:
    - vendor/spryker-sdk/phpstan-spryker/extension.neon
```
