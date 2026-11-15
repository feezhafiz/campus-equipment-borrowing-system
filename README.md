# Campus Equipment Borrowing System Laravel

Versi Laravel 13.6.0. Semua fungsi FR1–FR5 dipindahkan ke MVC Laravel, dengan tema putih-biru dan JavaScript sedia ada.

## Jalankan pada laptop ini

1. Hidupkan MySQL dalam XAMPP.
2. Buka folder projek ini dalam VS Code.
3. Pilih Terminal > New Terminal.
4. Jalankan `php artisan serve --host=127.0.0.1 --port=8000`.
5. Buka http://127.0.0.1:8000/.

Server sudah dihidupkan semasa persediaan. Jika port 8000 sedang digunakan oleh server itu, terus buka alamat tersebut. Jika terminal tidak mengenali PHP, gunakan:

```powershell
& 'C:\xampp\php\php.exe' artisan serve --host=127.0.0.1 --port=8000
```

Apache tidak diperlukan untuk `artisan serve`; MySQL mesti berjalan.

## Akaun demo

| Peranan | Matric / Staff No. | Password |
| --- | --- | --- |
| Student | student01 | Student@123 |
| Student kedua | student02 | Student@123 |
| Administrator | admin01 | Admin@123 |

Database baharu ialah campus_equipment_laravel. Tiga akaun dan satu rekod sedia ada telah disalin daripada database PHP asal. Selepas pemindahan, kedua-dua versi menggunakan database berasingan dan perubahan tidak diselaraskan secara automatik.

## Peta kod untuk penerangan kepada pensyarah

| Lokasi | Fungsi |
| --- | --- |
| routes/web.php | URL dan pemetaan ke controller |
| app/Http/Controllers/AuthController.php | Login dan logout |
| app/Http/Controllers/BorrowingRecordController.php | Dashboard, tambah, edit, delete dan approve/reject |
| app/Http/Requests/BorrowingRecordRequest.php | Validasi borang tambah/edit |
| app/Models/User.php | Model akaun, primary key user_id dan password_hash |
| app/Models/BorrowingRecord.php | Model permohonan dan versi semakan admin |
| app/Policies/BorrowingRecordPolicy.php | Kebenaran Student/Administrator |
| resources/views/auth/login.blade.php | Paparan login |
| resources/views/dashboard.blade.php | Dashboard pelajar/admin |
| resources/views/requests/fields.blade.php | Medan borang tambah/edit |
| resources/views/requests/edit.blade.php | Paparan edit |
| resources/views/requests/delete.blade.php | Pengesahan delete |
| resources/views/requests/review.blade.php | Semakan admin dan butang keputusan |
| public/style.css | Tema putih-biru |
| public/script.js | Had tarikh dan kiraan aksara |
| database/migrations | Struktur database |
| database/seeders/DatabaseSeeder.php | Akaun demo untuk pemasangan baharu |
| .env | Tetapan tempatan dan database; tidak termasuk dalam ZIP/Git |
| tests/Feature/BorrowingWorkflowTest.php | Ujian fungsi aliran pinjaman |

Contoh aliran: routes/web.php → BorrowingRecordController → BorrowingRecordRequest/Policy → BorrowingRecord → database → Blade view.

## Pemasangan pada laptop lain

Perlu PHP 8.3 atau lebih baharu, Composer, MySQL dan extension PHP biasa Laravel. Tiada npm build diperlukan kerana CSS/JS dimuatkan terus daripada public.

1. Extract sumber dan buka folder dalam terminal.
2. Jalankan `composer install`.
3. Salin `.env.example` kepada `.env` dan sesuaikan username/password database.
4. Cipta database MySQL kosong bernama campus_equipment_laravel dalam phpMyAdmin.
5. Jalankan `php artisan key:generate`.
6. Jalankan `php artisan migrate --seed`.
7. Jalankan `php artisan serve` dan buka alamat yang dipaparkan.

Seed mencipta akaun demo tanpa mengubah akaun yang sudah ada. Data permohonan asal pengguna tidak dimasukkan ke dalam ZIP sumber. Jangan gunakan migrate:fresh pada database yang mempunyai rekod yang mahu disimpan.

## Semakan

- 10 ujian workflow Laravel, 75 assertions: lulus menggunakan SQLite in-memory, berasingan daripada MySQL sebenar.
- 20 semakan HTTP/MySQL: lulus, termasuk CSRF, login akaun import, tambah/edit/delete, approve dan sekatan rekod diproses.
- Semakan browser: login, dashboard, borang Blade dan kiraan aksara JavaScript.
- Composer validate: lulus.

Ujian workflow boleh dijalankan dengan `php artisan test`. Dalam sandbox automasi, pemeriksaan is_readable PHP memulangkan false walaupun fail boleh dimuatkan; suite dijalankan secara programatik menggunakan kelas PHPUnit yang sama. Fail vendor tidak diubah untuk mengatasi isu itu.

Repositori GitHub, laporan kumpulan dan UAT perlu dilengkapkan berdasarkan aktiviti sebenar.
