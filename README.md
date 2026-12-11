# PWL Sample

A minimal native PHP MVC skeleton — used for teaching Advanced Web Programming. No framework (Laravel, CodeIgniter, etc.) — routing, controllers, models, and views are all written by hand.

## Requirements

- PHP 8.1+ (with the `pdo_mysql` extension — already enabled in XAMPP)
- Composer
- MySQL

## Setup

```
composer install
```

Create the database and import your `.sql` file (the generators read the table structure from the database, so the tables must exist first):

```sql
CREATE DATABASE pbl_sidang;
```

Adjust the credentials in `config/database.php` if they differ from the default (root / no password / localhost).
If `config/database.local.php` exists, it overrides these defaults for that machine; keep the local file and its credentials out of Git.

> **Which terminal?** Run every `composer ...` command in the same environment that runs your app. With XAMPP on Windows, use a Windows terminal (PowerShell / CMD) with `C:\xampp\php` in your PATH. A WSL terminal uses a different PHP (usually without `pdo_mysql`) and cannot reach XAMPP's MySQL through `localhost`, so commands that touch the database (like `composer makeMVC` and `composer seed`) fail there. See [Troubleshooting](#troubleshooting).

## Running

```
composer serve
```

Open http://localhost:5000.

The root URL shows the public SIDANG landing page. The navigation links open `/tentang` and `/fitur` as separate pages; use `/auth` to sign in.

After importing an existing database, run `composer migrate` to enable the required first-login password change and profile page permissions. New student and lecturer accounts receive a randomly generated temporary password by email and must change it at first login. Login accepts an account email; students can use their NIM and lecturers can use their NIP.

## Project conventions

Pages are grouped per user (role). Models are shared: one per table.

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

### Roles

The allowed roles are listed in `tools/roles.php` (same names as the `role` table in the database):

```php
return ['komite', 'dosen', 'mahasiswa'];
```

Add a new role there to use it with the generators. The name `shared` is reserved (it means "no role folder").

### Using models in a controller

```php
$this->load  = new Loader();
$this->model = $this->load->model('Mahasiswa');   // models/MahasiswaModel.php
```

`Loader::model()` loads the file and returns `new MahasiswaModel()`, so the code does not depend on the folder the controller lives in.

- One controller can use several models.
- SQL (including JOINs) lives in the model only. Controllers and views contain no SQL.
- Two roles that need the same data use the same model, with a different method (e.g. `getAll()` for komite, `getByDosen($id)` for dosen).
- `Loader::model()` is already in `core/Loader.php`.

## Generating a new resource

Create a CRUD page (controller + views, and the model when it does not exist yet) with:

```
composer makeMVC [role/]PageName [Table]
```

### Choosing the role (path)

| Command | Result |
|---|---|
| `composer makeMVC komite/Jurusan` | `controllers/komite/Jurusan.php`, `views/komite/jurusan/` |
| `composer makeMVC Jurusan` | the terminal asks which role you want (pick a number or type the name) |
| `composer makeMVC shared/Jurusan` | no role folder: `controllers/Jurusan.php`, `views/jurusan/` (only for pages shared by every role) |

If the role is missing and the command is not running in an interactive terminal, it stops with an error instead of guessing. A page without a role must always be written as `shared/Name`.

### Table name and model

By default the table is the snake_case version of the page name: `komite/ProgramStudi` → table `program_studi`, URL `/komite/program-studi`.

When the page name and the table name are different, give the table as the second argument (CamelCase):

```
composer makeMVC komite/Kegiatan JadwalKegiatan
```

This creates the page `Kegiatan` (URL `/komite/kegiatan`) on top of table `jadwal_kegiatan` and `JadwalKegiatanModel`. If the table does not exist, the command stops with `Table '...' not found`.

### What it creates

```
models/JadwalKegiatanModel.php        (only when it does not exist yet, it is shared by every role)
controllers/komite/Kegiatan.php
views/komite/kegiatan/index.php       table, search, sort, pagination, detail
views/komite/kegiatan/form.php        one modal for add / edit / detail
```

Everything is built from the **columns of the table** (read from the database), so the page works right after generating. It follows the same structure as the finished pages (e.g. `Mahasiswa`):

- `index.php` is configuration driven: `$slug`, `$columns`, `$formFields`, `$sortOptions` at the top.
- `form.php` is the modal. Edit the inputs between the `INPUT` markers.
- The controller has `index`, `store`, `update`, `delete` with validation, flash messages and readable database error messages. The login check is commented out in the constructor: enable it when auth is ready.
- When the model already exists (for example `dosen/Mahasiswa` after `komite/Mahasiswa`), it is reused and never overwritten.

How a column becomes an input:

| Column | Form input |
|---|---|
| `varchar` | text (`email` in the name → email input) |
| `text`, `json` | textarea |
| `int`, `bigint`, `year` | number |
| `decimal`, `float`, `double` | number (decimal) |
| `date`, `time`, `datetime` | date, time, datetime-local |
| `enum` (up to 3 options, NOT NULL) | radio buttons |
| `enum` (other) | select |
| `tinyint(1)` | Ya / Tidak |
| foreign key to `<table>.id` | select filled from the parent table |

Not put in the form: `id`, `created_at` / `updated_at`, `password` columns (hash them in the model), binary and generated columns. They are listed as warnings when the command finishes.

Requirements for the table: a single `id` column that is `AUTO_INCREMENT` or a UUID (`char(36)`). Database views (`v_...`) and tables without that `id` cannot be used with `makeMVC`: use `makeModel` + `makeController` instead.

### After generating (check these)

1. Add the menu link in `views/layout/header.php` (the command prints the line to copy).
2. **Foreign key dropdown shows ids?** The label is the first column found in the parent table among `nama`, `name`, `nama_kelompok`, `judul`, `kode`, `username`, `nim`, `nip`, `email`; if none exists, it falls back to `id`. Change it in `getOptions()` of the model, for example `CONCAT(tahun_ajaran, ' - ', semester) AS label`.
3. **Want a select or radio for a `varchar` column** (e.g. `status`)? Only `enum` columns get one automatically. Edit the input in `form.php`.
4. **Column order / which columns show in the table:** change `$columns` in `index.php` (at most 5 are generated). Sort options must also exist in `$sorts` of the model.
5. There is **no delete button** (same as the finished pages). `delete()` still exists in the controller and model: add a button in `index.php` if you need it.

Naming rules: write the page name in CamelCase. The table name is the snake_case version, the URL is the kebab-case version.

## Pages that combine several tables

Some menu pages only show data from more than one table (e.g. Bimbingan Proposal = `bimbingan` + `jadwal_bimbingan` + `mahasiswa` + `dosen`). `makeMVC` is built around one table, so use these two generators instead:

```
composer makeModel Bimbingan                                 # models/BimbinganModel.php (table: bimbingan)
composer makeController komite/BimbinganProposal Bimbingan   # controllers/komite/BimbinganProposal.php + views/komite/bimbinganproposal/index.php
```

- `makeModel <Name>` creates the model of one table (`DosenPembimbingKelompok` → table `dosen_pembimbing_kelompok`) with `getAll()` and `getById()`. Write the JOIN queries yourself, inside that model.
- `makeController [role/]<PageName> [Model[,Model2]]` creates the page. The name gives the controller, the view folder, the URL (`komite/BimbinganProposal` → `/komite/bimbingan-proposal`) and the page title. The second argument is the model(s) the page uses (default: a model with the same name as the page). Several models are separated by a comma, without spaces.
- The role is chosen the same way as in `makeMVC` (`role/Name`, `Name` to be asked, or `shared/Name`).
- The starter view shows every column as-is. Call your own model method in `index()` (instead of `getAll()`) and pick the columns in the view.
- One model can serve many pages and roles. Bimbingan Proposal and Bimbingan Skripsi both use `BimbinganModel`, so run `makeModel Bimbingan` once and `makeController` twice.

### Which command do I use?

| I want... | Command |
|---|---|
| A page to add / edit rows of one table (CRUD) | `composer makeMVC role/Name [Table]` |
| A page that only lists / shows data (often several tables) | `composer makeModel Table`, then `composer makeController role/PageName Table` |
| A form that saves into several tables | `makeMVC` as the starting point, then write the extra tables in the model, inside one transaction |
| Dummy data for a table | `composer makeSeeder Name` |

## Seeding (dummy / initial data)

Seeders put dummy or initial data into your tables from PHP code, so everyone on the team can get the same data with one command. Seeders only insert rows — the tables must already exist (import your `.sql` file or run the `CREATE TABLE` query first).

```
composer makeSeeder ProgramStudi    # create database/seeders/ProgramStudiSeeder.php
composer seed                       # run DatabaseSeeder (every seeder, in order)
composer seed ProgramStudi          # run only ProgramStudiSeeder
```

`makeSeeder` uses the same naming rule as `makeMVC` (`ProgramStudi` → table `program_studi`) and registers the new seeder in `database/seeders/DatabaseSeeder.php`.

### Filling a seeder

The generated file is empty (the code is commented out) — seeding does nothing until you fill it in:

1. Remove the `//` in front of `truncate` and `insert`.
2. Use the column names of your table as array keys. Columns that are `NOT NULL` without a default value are required (check phpMyAdmin → table → Structure).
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

`DatabaseSeeder.php` runs seeders from top to bottom, so parent tables go first (`JurusanSeeder` before `ProgramStudiSeeder`). `makeSeeder` always adds new seeders at the bottom — move the line if needed. Keep the `// [makeSeeder]` comment, that's where new seeders get inserted.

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
| `$this->insert($table, $rows)` | Insert rows (array of column => value). Returns the list of new ids. |
| `$this->idOf($table, $column, $value)` | Get the id of an existing row, e.g. for a foreign key. |
| `$this->idWhere($table, ['a' => 1, 'b' => 2])` | Same as `idOf`, with several conditions. |
| `$this->truncate($table)` | Empty a table (or an array of tables); ids start from 1 again. |
| `$this->call([...])` | Run other seeders (used by `DatabaseSeeder`). |

### Good to know

- Every seeder empties its own table first, so running `composer seed` again does not create duplicates — but rows typed in manually through the app are removed too.
- Run `composer seed` (everything) rather than seeding a parent table alone, otherwise rows in child tables are left pointing at ids that no longer exist.
- Triggers and constraints in your database also apply to seeded rows. If a rule rejects your data (e.g. a status that must start as `draft`), fix the data so it follows the rule.
- Data that is already inside your `.sql` dump (e.g. roles and permissions) does not need a seeder.
- The scripts in `tools/` only run from the terminal. Opening them in the browser returns 403.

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
tools/role-picker.php    chooses the role / path for makeMVC and makeController (required by both)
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

```
GET  /categories              -> Categories::index()
GET  /categories/create       -> Categories::create()
POST /categories/store        -> Categories::store()
GET  /categories/{id}/edit    -> Categories::edit($id)
POST /categories/{id}/update  -> Categories::update($id)
POST /categories/{id}/delete  -> Categories::delete($id)
```

With a role folder the URL starts with the role: `GET /komite/mahasiswa` -> `Mahasiswa::index()` in `controllers/komite/`, `POST /komite/mahasiswa/store` -> `Mahasiswa::store()`. The first segment is treated as a role only when `controllers/<role>/<Page>.php` exists, so a shared page whose name equals a role (e.g. `/komite/create` handled by `controllers/Komite.php`) keeps working.

`store`, `update`, and `delete` must go through POST — accessing them via GET returns 404.

Pages generated by `makeMVC` use one modal for add / edit / detail, so there is no `create()` or `edit()` method. If the URL has no third segment (e.g. just `/categories/{id}`), the default action is `detail`. Controllers generated by `composer makeMVC` don't get a `detail()` method automatically — add it yourself if you need it (`public function detail($id) { ... }`), otherwise that URL pattern will just 404.

## Panduan menambahkan halaman

### Membuka halaman berdasarkan role

Jalankan aplikasi melalui localhost server dan database mu, lalu buka halaman berikut:

- Komite: http://localhost/sidang/komite
- Dosen: http://localhost/sidang/dosen
- Mahasiswa: http://localhost/sidang/mahasiswa

### File yang diperlukan

Halaman baru biasanya terdiri dari controller dan view. Tambahkan model jika halaman perlu membaca atau mengubah data di database.

- **Controller** — Buat `controllers/<role>/<NamaHalaman>.php`. Nama class harus sama dengan nama file. Method publik seperti `index()` menangani halaman; method lain menangani action sesuai aturan URL di bagian [Routing convention](#routing-convention). Controller mengambil data melalui model dan mengirimkannya ke view dengan `$this->load->view('views/<role>/<folder-halaman>/index.php', $data)`.
- **View** — Simpan file tampilan di `views/<role>/<folder-halaman>/`, biasanya `index.php` dan, bila diperlukan, file form atau detail. View menampilkan data yang dikirim controller; query database dan logika pengambilan data diletakkan di model, bukan di view.
- **Model** — Jika diperlukan, buat `models/<NamaModel>Model.php` dengan class `<NamaModel>Model`. Model mengelola akses database dan menyediakan method data yang dipanggil controller. Model dimuat di controller menggunakan `$this->load->model('<NamaModel>')`.

Contoh: controller `controllers/komite/Mahasiswa.php` menggunakan model `models/MahasiswaModel.php` dan menampilkan view `views/komite/mahasiswa/index.php`.

**Satu model dapat digunakan oleh beberapa controller**, termasuk controller dari role berbeda. Contohnya, controller komite dan dosen dapat sama-sama memuat `MahasiswaModel`; tambahkan atau gunakan method model yang sesuai kebutuhan masing-masing halaman, jangan membuat model duplikat hanya karena controllernya berbeda.

## Learn more

The full walkthrough of the MVC concepts, routing, and a complete request trace lives in `docs/`, numbered `01-kenapa-mvc.txt` through `08-tools-tambahan.txt`.

## Troubleshooting

| Message | Cause and fix |
|---|---|
| `could not find driver` | The PHP running the command has no `pdo_mysql`. This happens in WSL. Run the command from a Windows terminal that uses XAMPP's PHP (`php -m` should list `pdo_mysql`). |
| `Connection refused` / `No such file or directory (SQLSTATE 2002)` | PHP cannot reach MySQL. Make sure MySQL is started in XAMPP and you run the command from the same environment as the app. |
| `Table '...' not found in the database` (makeMVC) | Either the table is not imported yet, or the page name does not match the table name. Check the table name in phpMyAdmin; if it is different, pass it as the second argument: `composer makeMVC komite/Kegiatan JadwalKegiatan`. |
| `No role given for '...'` | You wrote only the page name and the terminal is not interactive. Write the role in front (`komite/Name`) or `shared/Name` for a page without a role. |
| `Unknown role '...'` (makeMVC / makeController) | The role is not in `tools/roles.php`. Use `komite`, `dosen` or `mahasiswa`, or add the new role to that file. |
| `Table '...' has no single 'id' primary key column` / `column id is neither AUTO_INCREMENT nor a UUID` | `makeMVC` needs a single `id` that is `AUTO_INCREMENT` or `char(36)`. Views and tables without it: use `makeModel` + `makeController`. |
| `Table '...' doesn't exist (SQLSTATE 42S02)` | The table has not been created yet. Import your `.sql` file or run the `CREATE TABLE` query first. |
| `Unknown column '...'` | A column name in the seeder (or generated model) does not match the table. Compare with the table's Structure in phpMyAdmin. |
| `Failed opening required '.../role-picker.php'` | `tools/role-picker.php` is missing. `make-mvc.php` and `make-controller.php` both need it in the same folder. |
| `No row in 'x' where ... Seed that table first.` | A parent seeder runs after the child seeder. Reorder the list in `DatabaseSeeder.php`. |
| `Seeder file not found: ...` | A name listed in `DatabaseSeeder.php` has no file in `database/seeders/`. Check the spelling. |
| `404 - Page not found` on `/komite/xyz` | The router needs `controllers/komite/Xyz.php` (the page name, dashes are ignored). Check the file name and its folder. |
| Foreign key dropdown shows numbers / ids | The parent table has no `nama`, `judul`, `kode`, ... column, so the id is used as label. Change `getOptions()` in the model. |
| `Call to undefined method Loader::model()` | `core/Loader.php` is missing the `model()` method. Copy it from [Using models in a controller](#using-models-in-a-controller). |
| `Model not found yet: ...` (after makeController) | The page uses a model that does not exist. Run the `composer makeModel ...` line it prints. |



# Panduan Setup & Penggunaan Phinx (migrate/migrasi database)

## 1. Instalasi Dependensi (Unduh Phinx)

## PASTIKAN DATABASE DALAM KEADAAN KOSONG
Untuk rekan-rekan yang baru melakukan *clone* repositori atau belum memiliki folder `vendor/` di perangkat masing-masing, silakan jalankan perintah berikut pada terminal di direktori utama (*root*) proyek:

```bash

composer require robmorgan/phinx

```

lalu, jalankan:
composer migrate (untuk masukkan database)

lalu, jalankan:
composer seed (untuk masukkan data)

Perintah ini akan otomatis mengunduh **Phinx** (`robmorgan/phinx` versi `^0.16.12`) beserta seluruh dependensi lain yang dibutuhkan proyek ke dalam folder `vendor/`.
> **Catatan:** File konfigurasi utama `phinx.php` sudah tersedia di *root* proyek. Kalian **tidak perlu** menjalankan perintah `vendor/bin/phinx init` secara manual.

## 2. Nonaktifkan composer.json dan composer.lock

Jalankan:
git update-index --assume-unchanged composer.json

git update-index --assume-unchanged composer.lock


## 3. Daftar Perintah Pintasan (*Scripts*)
Agar alur kerja pengelolaan tabel database lebih praktis tanpa perlu mengetik jalur `vendor/bin/phinx` secara berulang, silakan gunakan perintah pintasan Composer berikut:

### A. Menjalankan Migrasi Database
```bash

composer migrate

```
* **Perintah asli:** `vendor/bin/phinx migrate`

* **Kegunaan:** Mengeksekusi seluruh file migrasi baru yang berada di dalam folder `db/migrations` ke database lokal masing-masing. Jalankan perintah ini setiap kali kalian melakukan `git pull` dan terdapat pembaruan struktur tabel dari rekan tim lain.

### B. Membatalkan Migrasi Terakhir
```bash

composer rollback

```
* **Perintah asli:** `vendor/bin/phinx rollback`

* **Kegunaan:** Membatalkan (*undo*) satu langkah eksekusi migrasi terakhir yang baru saja dijalankan.

### C. Mereset Seluruh Migrasi Database

```bash

composer rollbackAll

```
* **Perintah asli:** `vendor/bin/phinx rollback -t 0`

* **Kegunaan:** Membatalkan seluruh riwayat migrasi hingga kembali ke titik awal (`0`). Gunakan perintah ini dengan hati-hati saat tahap *development* lokal apabila kalian perlu membersihkan dan membangun ulang struktur tabel dari awal.
