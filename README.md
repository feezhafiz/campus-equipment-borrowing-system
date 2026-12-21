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

## Akaun pengguna

### Akaun demo (untuk pembangunan dan pembentangan)

Jalankan `php artisan db:seed` (akaun demo dan peralatan contoh) atau `php artisan db:seed --class=DemoAccountsSeeder` (akaun sahaja). Akaun yang sudah wujud tidak diubah, dan seeder ini enggan berjalan apabila `APP_ENV=production`.

| Matric / Staff No. | Password | Peranan |
| --- | --- | --- |
| `admin` | `admin123` | Administrator |
| `student` | `student123` | Student |

Tukar password akaun ini (atau nyahaktifkannya) sebelum sistem digunakan secara sebenar.

### Daftar akaun pelajar

Pelajar boleh mendaftar sendiri melalui pautan **Create account** di halaman log masuk (`/register`). Akaun baharu sentiasa berperanan Student; akaun admin hanya dicipta oleh admin atau melalui terminal.

### Admin pertama pada pemasangan sebenar

Admin pertama dicipta di terminal:

```powershell
php artisan app:create-admin
```

Selepas itu, admin mengurus semua akaun di halaman Users:

- Tambah pelajar atau admin. Password sementara dipaparkan sekali sahaja dan mesti ditukar semasa login pertama.
- Reset password bagi pengguna yang terlupa.
- Nyahaktifkan akaun yang tidak lagi digunakan. Akaun yang mempunyai sejarah pinjaman tidak boleh dipadam.

Jangan taip password terus dalam phpMyAdmin kerana ia mesti disimpan sebagai hash. Database yang digunakan ialah campus_equipment_laravel.

## Aliran pinjaman

Pending → Approved → Collected → Returned, atau Pending → Rejected. Permohonan yang diluluskan boleh dibatalkan (Cancelled) oleh pelajar atau admin sebelum barang dikutip.

- Pelajar memilih peralatan daripada inventori. Tarikh lampau, tempoh melebihi 14 hari dan tarikh yang sudah penuh ditolak.
- Admin melihat bilangan unit yang masih ada sebelum membuat keputusan. Sebab wajib diisi apabila menolak permohonan.
- Admin merekodkan kutipan (hanya dalam tempoh pinjaman) dan pemulangan. Keadaan barang (Good, Damaged atau Parts missing) dicatat semasa pemulangan; nota wajib jika ada masalah.
- Setiap peralatan mempunyai kalendar unit yang tersedia. Pelajar boleh memilih tarikh terus daripada kalendar.
- Pelajar menerima notifikasi di halaman Updates apabila permohonan diluluskan, ditolak, dibatalkan oleh admin atau dipulangkan. Tiada e-mel dihantar.
- Pinjaman yang belum dipulangkan selepas tarikhnya dipaparkan sebagai Overdue, dan unitnya kekal tidak tersedia sehingga dipulangkan.
- Admin menambah atau mengemas kini peralatan di halaman Equipment. Peralatan boleh berhenti ditawarkan tanpa memadam sejarahnya, dan hanya boleh dipadam jika belum pernah dipohon.

Admin boleh memuat naik gambar (JPG, PNG atau WebP, sehingga 2 MB) bagi setiap peralatan. Fail disimpan dalam `public/uploads`, yang tidak termasuk dalam Git, jadi sertakan folder itu dalam backup.

Untuk mengisi 8 peralatan contoh berserta ilustrasi (pilihan), jalankan `php artisan db:seed --class=SampleEquipmentSeeder`. Item yang sudah wujud tidak diubah.

Had tempoh dan bilangan rekod setiap halaman boleh diubah dalam `config/borrowing.php`.

## Kemas kini daripada versi sebelumnya

1. Sandarkan (export) database melalui phpMyAdmin.
2. Jalankan `php artisan migrate`.

Rekod lama dikekalkan. Setiap nama peralatan lama menjadi satu item berkategori Uncategorised dengan 1 unit, jadi semak kuantiti dan kategorinya di halaman Equipment.

## Peta kod untuk penerangan kepada pensyarah

| Lokasi | Fungsi |
| --- | --- |
| routes/web.php | URL dan pemetaan ke controller |
| app/Http/Controllers/AuthController.php | Login dan logout |
| app/Http/Controllers/BorrowingRecordController.php | Senarai, tambah, edit, delete, approve/reject, kutipan dan pemulangan |
| app/Http/Controllers/UserController.php | Pengurusan akaun oleh admin |
| app/Http/Middleware/EnsureAccountReady.php | Semakan akaun aktif dan password sementara |
| app/Console/Commands/CreateAdmin.php | Cipta admin pertama |
| app/Http/Controllers/PasswordController.php | Tukar password |
| app/Http/Controllers/DashboardController.php | Ringkasan pelajar dan admin |
| app/Http/Controllers/EquipmentController.php | Inventori peralatan |
| app/Http/Controllers/NotificationController.php | Senarai notifikasi pelajar |
| app/Notifications/RequestUpdated.php | Teks notifikasi apabila status berubah |
| app/Http/Requests/BorrowingRecordRequest.php | Validasi borang tambah/edit |
| app/Models/User.php | Model akaun, primary key user_id dan password_hash |
| app/Models/BorrowingRecord.php | Model permohonan dan versi semakan admin |
| app/Models/Equipment.php | Model peralatan dan kiraan unit tersedia |
| app/Http/Requests/EquipmentRequest.php | Validasi borang peralatan |
| app/Policies | Kebenaran Student/Administrator |
| resources/views/auth/login.blade.php | Paparan login |
| resources/views/dashboard | Dashboard pelajar dan admin |
| resources/views/components/layout.blade.php | Susun atur dan menu yang dikongsi semua halaman |
| resources/views/equipment | Senarai dan borang peralatan |
| resources/views/requests/fields.blade.php | Medan borang tambah/edit |
| resources/views/requests/edit.blade.php | Paparan edit |
| resources/views/requests/delete.blade.php | Pengesahan delete |
| resources/views/requests/review.blade.php | Semakan admin dan butang keputusan |
| public/logo.svg | Logo sistem (kotak peralatan dengan anak panah pinjam dan pulang) |
| public/style.css | Tema putih-biru dan animasi |
| public/script.js | Had tarikh, stok langsung, dialog pengesahan dan kiraan aksara |
| database/migrations | Struktur database |
| .env | Tetapan tempatan dan database; tidak termasuk dalam ZIP/Git |
| tests/Feature/BorrowingWorkflowTest.php | Ujian permohonan dan kebenaran |
| tests/Feature/EquipmentLoanTest.php | Ujian stok, kutipan, pemulangan dan inventori |
| tests/Feature/CalendarNotificationTest.php | Ujian kalendar, notifikasi dan keadaan pemulangan |
| tests/Feature/AccountManagementTest.php | Ujian akaun pengguna dan pembatalan |

Contoh aliran: routes/web.php → BorrowingRecordController → BorrowingRecordRequest/Policy → BorrowingRecord → database → Blade view.

## Pemasangan pada laptop lain

Perlu PHP 8.3 atau lebih baharu, Composer, MySQL dan extension PHP biasa Laravel. Tiada npm build diperlukan kerana CSS/JS dimuatkan terus daripada public.

1. Extract sumber dan buka folder dalam terminal.
2. Jalankan `composer install`.
3. Salin `.env.example` kepada `.env` dan sesuaikan username/password database.
4. Cipta database MySQL kosong bernama campus_equipment_laravel dalam phpMyAdmin.
5. Jalankan `php artisan key:generate`.
6. Jalankan `php artisan migrate`.
7. Jalankan `php artisan app:create-admin` untuk mencipta admin pertama.
8. Jalankan `php artisan serve` dan buka alamat yang dipaparkan.

Data permohonan asal pengguna tidak dimasukkan ke dalam ZIP sumber. Jangan gunakan migrate:fresh pada database yang mempunyai rekod yang mahu disimpan.

## Sebelum digunakan secara umum

Tetapan `.env` sekarang adalah untuk komputer pembangunan. Pada server sebenar:

- Tetapkan `APP_ENV=production`, `APP_DEBUG=false` dan `APP_URL` kepada alamat https sebenar, serta `SESSION_SECURE_COOKIE=true`.
- Gunakan akaun MySQL khas dengan password, bukan `root` tanpa password.
- Gunakan Apache atau Nginx dengan folder `public` sebagai root, bukan `php artisan serve`.
- Jadualkan backup database.

## Semakan

- 40 ujian workflow, inventori, kalendar, notifikasi, laporan, akaun dan password lulus menggunakan SQLite in-memory, berasingan daripada MySQL sebenar.
- Migrasi dan rollback diuji pada MariaDB sementara dengan contoh rekod lama.
- `HTTP-TEST-RESULTS.md` merekodkan semakan versi asal (15 November 2026), sebelum inventori ditambah.

Ujian workflow boleh dijalankan dengan `php artisan test`. Dalam sandbox automasi, pemeriksaan is_readable PHP memulangkan false walaupun fail boleh dimuatkan; suite dijalankan secara programatik menggunakan kelas PHPUnit yang sama. Fail vendor tidak diubah untuk mengatasi isu itu.

Repositori GitHub, laporan kumpulan dan UAT perlu dilengkapkan berdasarkan aktiviti sebenar.
