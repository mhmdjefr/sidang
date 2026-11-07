# PWL Sample

A minimal native PHP MVC skeleton — used for teaching Advanced Web Programming. No framework (Laravel, CodeIgniter, etc.) — routing, controllers, models, and views are all written by hand.

## Requirements

* PHP 8.1+ (with the `pdo_mysql` extension — already enabled in XAMPP)
* Composer
* MySQL

## Setup

```
composer install
```

Create the database (empty — tables get created later as you generate resources):

```
CREATE DATABASE pbl_sidang;
```

The connection uses `DB_HOST`, `DB_USER`, and `DB_PASSWORD` environment variables when set. Otherwise it defaults to `localhost` / `root` / no password, which works with a typical XAMPP setup. Docker users can provide those variables in their container configuration.

> **Which terminal?** Run every `composer ...` command in the same environment that runs your app. With XAMPP on Windows, use a Windows terminal (PowerShell / CMD) with `C:\xampp\php` in your `PATH`. A WSL terminal uses a different PHP (usually without `pdo_mysql`) and cannot reach XAMPP's MySQL through `localhost`, so commands that touch the database (like `composer seed`) fail there. See [Troubleshooting](#troubleshooting).

## Running

```
composer serve
```

Open `http://localhost:5000`.

## Generating a new resource

This project ships with no resources at all (no Products/Categories/etc.) — it's empty, ready to generate whatever you need:

```
composer makeMVC ResourceName
```

Example:

```
composer makeMVC Categories
```

This creates:

```
models/CategoriesModel.php
controllers/Categories.php
views/categories/index.php
views/categories/form.php
```

It's a minimal template (just an `id` + `name` field). The generator prints the `CREATE TABLE` query at the end — you still have to run that yourself. If the resource needs more fields, just edit the generated files directly.

Naming rules:

* Write the resource name in CamelCase. The **table name** is the snake_case version, the **URL** is the kebab-case version. Example: `ProgramStudi` → table `program_studi`, URL `/program-studi`.
* The template assumes a table with a UUID `id` and a `name` column. If your table is different (e.g. auto-increment `id`, a `nama` column), edit the generated model, controller and views to match.

To add it to the sidebar, edit `views/layout/header.php`.

## Seeding (dummy / initial data)

Seeders put dummy or initial data into your tables from PHP code, so everyone on the team can get the same data with one command. Seeders only **insert rows** — the tables must already exist (import your `.sql` file or run the `CREATE TABLE` query first).

```
composer makeSeeder ProgramStudi    # create database/seeders/ProgramStudiSeeder.php
composer seed                       # run DatabaseSeeder (every seeder, in order)
composer seed ProgramStudi          # run only ProgramStudiSeeder
```

`makeSeeder` uses the same naming rule as `makeMVC` (`ProgramStudi` → table `program_studi`) and registers the new seeder in `database/seeders/DatabaseSeeder.php`.

### Filling a seeder

The generated file is empty (the code is commented out) — seeding does nothing until you fill it in:

1. Remove the `//` in front of `truncate` and `insert`.
2. Use the column names of your table as array keys. Columns that are `NOT NULL` without a default value are required (check phpMyAdmin → table → *Structure*).
3. Leave out `id` when it is `AUTO_INCREMENT` — MySQL fills it. For tables with a UUID `id`, pass `true` as the third argument: `$this->insert('categories', $rows, true)`.
4. For foreign keys, look the parent row up with `idOf()` instead of typing an id by hand.

```php
class ProgramStudiSeeder extends Seeder
{
    public function run()
    {
        $this->truncate('program_studi');

        $tik = $this->idOf('jurusan', 'kode', 'TIK');   // id of the jurusan whose kode is 'TIK'

        $this->insert('program_studi', [
            ['jurusan_id' => $tik, 'kode' => 'TI',  'nama' => 'Teknik Informatika'],
            ['jurusan_id' => $tik, 'kode' => 'TMD', 'nama' => 'Teknik Multimedia Digital'],
        ]);
    }
}
```

### Order matters

`DatabaseSeeder.php` runs seeders from top to bottom, so **parent tables go first** (`JurusanSeeder` before `ProgramStudiSeeder`). `makeSeeder` always adds new seeders at the bottom — move the line if needed. Keep the `// [makeSeeder]` comment, that's where new seeders get inserted.

```php
$this->call([
    JurusanSeeder::class,
    ProgramStudiSeeder::class,
    // [makeSeeder] <- do not remove
]);
```

### Helpers available in a seeder

| Method | What it does |
|---|---|
| `$this->insert($table, $rows)` | Insert rows (array of `column => value`). Returns the list of new ids. |
| `$this->idOf($table, $column, $value)` | Get the `id` of an existing row, e.g. for a foreign key. |
| `$this->idWhere($table, ['a' => 1, 'b' => 2])` | Same as `idOf`, with several conditions. |
| `$this->truncate($table)` | Empty a table (or an array of tables); ids start from 1 again. |
| `$this->call([...])` | Run other seeders (used by `DatabaseSeeder`). |

### Good to know

* Every seeder empties its own table first, so running `composer seed` again does not create duplicates — but rows typed in manually through the app are removed too.
* Run `composer seed` (everything) rather than seeding a parent table alone, otherwise rows in child tables are left pointing at ids that no longer exist.
* Triggers and constraints in your database also apply to seeded rows. If a rule rejects your data (e.g. a status that must start as `draft`), fix the data so it follows the rule.
* Data that is already inside your `.sql` dump (e.g. roles and permissions) does not need a seeder.
* The scripts in `tools/` only run from the terminal. Opening them in the browser returns 403.
* The demo seeders create sample academic data and demo accounts (`demo.mhs01@example.invalid`, `demo.mhs02@example.invalid`, `demo.dosen01@example.invalid`; password `Demo123!`). Use these accounts only in a local development database.
* IDs in this schema are `BIGINT AUTO_INCREMENT`, so seeders pass `false` as the third argument to `insert()`. Use `idWhere()` to find a row by a composite key.

## Folder structure

```
index.php              front controller -- EVERY request goes through here
config/database.php     PDO connection
core/Loader.php          helper for loading views from a controller
core/Seeder.php          base class for every seeder (insert, idOf, truncate, ...)
controllers/             one class per resource
models/                  one class per resource, talks to the database
views/
  layout/                header.php & footer.php, shared by every page
  errors/                error page (unhandled exceptions)
  <resource>/             index.php & form.php per resource
database/seeders/        DatabaseSeeder + one seeder per table
tools/make-mvc.php       generator behind composer makeMVC
tools/make-seeder.php    generator behind composer makeSeeder
tools/seed.php           runner behind composer seed
docs/                    learning material, numbered 01 - 08
```

## Routing convention

The URL `/resource-name/{id?}/{action?}` gets translated by `index.php` into:

```
$controllerName->$action($id)
```

* `GET /categories` -> `Categories::index()`
* `GET /categories/create` -> `Categories::create()`
* `POST /categories/store` -> `Categories::store()`
* `GET /categories/{id}/edit` -> `Categories::edit($id)`
* `POST /categories/{id}/update` -> `Categories::update($id)`
* `POST /categories/{id}/delete` -> `Categories::delete($id)`

`store`, `update`, and `delete` must go through POST — accessing them via GET returns 404.

If the URL has no third segment (e.g. just `/categories/{id}`), the default action is `detail`. Controllers generated by `composer makeMVC` don't get a `detail()` method automatically — add it yourself if you need it (`public function detail($id) { ... }`), otherwise that URL pattern will just 404.

## Learn more

The full walkthrough of the MVC concepts, routing, and a complete request trace lives in `docs/`, numbered `01-kenapa-mvc.txt` through `08-tools-tambahan.txt`.

## Troubleshooting

| Message | Cause and fix |
|---|---|
| `could not find driver` | The PHP running the command has no `pdo_mysql`. This happens in WSL. Run the command from a Windows terminal that uses XAMPP's PHP (`php -m` should list `pdo_mysql`). |
| `Connection refused` / `No such file or directory` (SQLSTATE 2002) | PHP cannot reach MySQL. Make sure MySQL is started in XAMPP and you run the command from the same environment as the app. |
| `Table '...' doesn't exist` (SQLSTATE 42S02) | The table has not been created yet. Import your `.sql` file or run the `CREATE TABLE` query first. |
| `Unknown column '...'` | A column name in the seeder (or generated model) does not match the table. Compare with the table's *Structure* in phpMyAdmin. |
| `No row in 'x' where ... Seed that table first.` | A parent seeder runs after the child seeder. Reorder the list in `DatabaseSeeder.php`. |
| `Seeder file not found: ...` | A name listed in `DatabaseSeeder.php` has no file in `database/seeders/`. Check the spelling. |
