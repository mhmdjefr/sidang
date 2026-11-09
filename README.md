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

Adjust the credentials in `config/database.php` if they differ from the default (`root` / no password / `localhost`).

> **Which terminal?** Run every `composer ...` command in the same environment that runs your app. With XAMPP on Windows, use a Windows terminal (PowerShell / CMD) with `C:\xampp\php` in your `PATH`. A WSL terminal uses a different PHP (usually without `pdo_mysql`) and cannot reach XAMPP's MySQL through `localhost`, so commands that touch the database (like `composer seed`) fail there. See [Troubleshooting](#troubleshooting).

## Running

```
composer serve
```

Open `http://localhost:5000`.

## Project conventions

Pages are grouped **per user (role)**. Models are shared: one per table.

```
controllers/
  Auth.php                    shared by every user (login / logout)
  komite/     Dashboard.php  Mahasiswa.php ...     -> /komite/dashboard, /komite/mahasiswa
  dosen/      ...
  mahasiswa/  ...
models/       MahasiswaModel.php  BimbinganModel.php ...    one per table, used by every role
views/
  layout/                     header.php, footer.php
  komite/mahasiswa/           index.php, form.php
  dosen/ ...  mahasiswa/ ...
```

| What | Rule | Example |
|---|---|---|
| Page (controller + view folder) | The menu name in CamelCase, inside the role folder | `controllers/komite/Mahasiswa.php`, `views/komite/mahasiswa/` |
| URL | `/role/page-name` | `/komite/mahasiswa`, `/komite/bimbingan-proposal` |
| Model | Table name in CamelCase + `Model`, directly in `models/` | `ProgramStudiModel` (table `program_studi`) |
| Seeder | Table name + `Seeder` | `ProgramStudiSeeder` |
| Shared by every role | Outside the role folders | `Auth.php`, `AuthModel.php` |

Menu groups (e.g. "Manajemen Akun") exist only in the sidebar, not as folders. A lecturer who is supervisor, examiner or both is still the single role `dosen`: show the supervision / examiner menus depending on the data (`dosen_pembimbing_kelompok`, `penguji_sidang`), not by creating a new role.

### Using models in a controller

```php
$this->load  = new Loader();
$this->model = $this->load->model('Mahasiswa');   // models/MahasiswaModel.php
```

`Loader::model()` loads the file and returns `new MahasiswaModel()`, so the code does not depend on the folder the controller lives in.

* One controller can use several models.
* SQL (including JOINs) lives in the model only. Controllers and views contain no SQL.
* Two roles that need the same data use the same model, with a different method (e.g. `getAll()` for komite, `getByDosen($id)` for dosen).

<details>
<summary>Loader::model() (already in core/Loader.php)</summary>

```php
public function model($name)
{
    if (!preg_match('/^[A-Za-z]+$/', $name)) {
        throw new InvalidArgumentException("Invalid model name: {$name}");
    }

    $class = $name . 'Model';
    require_once __DIR__ . '/../models/' . $class . '.php';

    return new $class();
}
```

</details>

## Generating a new resource

Create a page (controller + views, and the model when it does not exist yet) with:

```
composer makeMVC [role/]ResourceName
```

Example:

```
composer makeMVC komite/Categories
```

This creates:

```
models/CategoriesModel.php            (only when it does not exist yet, it is shared by every role)
controllers/komite/Categories.php
views/komite/categories/index.php
views/komite/categories/form.php
```

The page is then available at `/komite/categories`. The allowed roles are listed in `tools/roles.php` (same names as the `role` table). Without a role (`composer makeMVC Categories`) the files go directly to `controllers/` and `views/`: use that only for pages shared by every role.

It's a minimal template (just an `id` + `name` field). The generator prints the `CREATE TABLE` query at the end — you still have to run that yourself. If the resource needs more fields, just edit the generated files directly.

Naming rules:

* Write the resource name in CamelCase. The **table name** is the snake_case version, the **URL** is the kebab-case version. Example: `komite/ProgramStudi` → table `program_studi`, URL `/komite/program-studi`.
* The template assumes a table with a UUID `id` and a `name` column. If your table is different (e.g. auto-increment `id`, a `nama` column), edit the generated model, controller and views to match.
* When the model already exists (for example `dosen/Mahasiswa` after `komite/Mahasiswa`), it is reused and never overwritten.

To add it to the sidebar, edit `views/layout/header.php`.

### Pages that combine several tables

Some menu pages show data from more than one table (e.g. *Bimbingan Proposal* = `bimbingan` + `jadwal_bimbingan` + `mahasiswa` + `dosen`). `makeMVC` is built around one table, so use these two generators instead:

```
composer makeModel Bimbingan                                 # models/BimbinganModel.php (table: bimbingan)
composer makeController komite/BimbinganProposal Bimbingan   # controllers/komite/BimbinganProposal.php + views/komite/bimbinganproposal/index.php
```

* `makeModel <Name>` creates the model of one table (`DosenPembimbingKelompok` -> table `dosen_pembimbing_kelompok`) with `getAll()` and `getById()`. Write the JOIN queries yourself, inside that model.
* `makeController [role/]<PageName> [Model[,Model2]]` creates the page: the name gives the controller, the view folder, the URL (`komite/BimbinganProposal` -> `/komite/bimbingan-proposal`) and the page title. The second argument is the model(s) the page uses (default: a model with the same name as the page). Several models are separated by a comma, without spaces.
* The starter view shows every column as-is. Call your own model method in `index()` (instead of `getAll()`) and pick the columns in the view.
* One model can serve many pages and roles. *Bimbingan Proposal* and *Bimbingan Skripsi* both use `BimbinganModel`, so run `makeModel Bimbingan` once and `makeController` twice.

### Which command do I use?

| I want... | Command |
|---|---|
| A page to add / edit / delete rows (CRUD) | `composer makeMVC role/Name`, then change the columns to match your table |
| A page that only lists / shows data (often several tables) | `composer makeModel Table`, then `composer makeController role/PageName Table` |
| A form that saves into several tables | `makeMVC` as the starting point, then write the extra tables in the model, inside one transaction |
| Dummy data for a table | `composer makeSeeder Name` |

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

## Folder structure

```
index.php                front controller -- EVERY request goes through here
config/database.php      PDO connection
core/Loader.php          helper for loading views and models from a controller
core/Seeder.php          base class for every seeder (insert, idOf, truncate, ...)
controllers/             Auth.php (shared) + one folder per role: komite/, dosen/, mahasiswa/
models/                  one class per table (shared by every role), talks to the database
views/
  layout/                header.php & footer.php, shared by every page
  errors/                error page (unhandled exceptions)
  auth/                  login page
  <role>/<page>/         index.php & form.php per page
database/seeders/        DatabaseSeeder + one seeder per table
tools/make-mvc.php       generator behind composer makeMVC
tools/make-model.php     generator behind composer makeModel
tools/make-controller.php generator behind composer makeController
tools/roles.php          role names allowed as a prefix (komite/..., dosen/...)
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

With a role folder the URL starts with the role: `GET /komite/mahasiswa` -> `Mahasiswa::index()` in `controllers/komite/`, `POST /komite/mahasiswa/store` -> `Mahasiswa::store()`. The first segment is treated as a role only when `controllers/<role>/<Page>.php` exists, so a shared page whose name equals a role (e.g. `/komite/create` handled by `controllers/Komite.php`) keeps working.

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
| `Unknown role '...'` (makeMVC / makeController) | The role is not in `tools/roles.php`. Use `komite`, `dosen` or `mahasiswa`, or add the new role to that file. |
| `404 - Page not found` on `/komite/xyz` | The router needs `controllers/komite/Xyz.php` (the page name, dashes are ignored). Check the file name and its folder. |
| `Call to undefined method Loader::model()` | `core/Loader.php` is missing the `model()` method. Copy it from *Project conventions* above. |
| `Model not found yet: ...` (after `makeController`) | The page uses a model that does not exist. Run the `composer makeModel ...` line it prints. |
