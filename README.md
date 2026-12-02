**# Sistem Informasi Manajemen Klinik Pratama "Sehat Bersama"**



Dokumentasi resmi, spesifikasi teknis, dan alur kerja GitHub untuk proyek Uji Kompetensi Keahlian (UKK) Rekayasa Perangkat Lunak Tahun Pelajaran 2026/2027 — Soal 1 Varian A (Klinik), hasil kerja sama SMKN 1 Katapang dan PT Niaga Expert Teknologi.



**---**



**## 1. Ringkasan Sistem (100% Web-Only)**



Sistem Informasi Manajemen Klinik Pratama "Sehat Bersama" dirancang untuk menyelesaikan masalah operasional manual klinik yang dikelola oleh dr. Maya. Seluruh antarmuka sistem dibangun **\*\*sepenuhnya berbasis Web (Web-Only / Tanpa Aplikasi Mobile APK)\*\*** menggunakan pendekatan responsif *\*mobile-first\** untuk portal pasien:



1\. **\*\*Web Desktop View (Staf Klinik):\*\*** Digunakan oleh Admin, Petugas Klinik, dan Dokter (Poli Umum \`U-xxx\` & Poli Gigi \`G-xxx\`) melalui browser komputer/laptop.

2\. **\*\*Web Mobile Responsive Portal (Pasien):\*\*** Digunakan oleh Pasien melalui browser smartphone (Chrome, Safari, Firefox) atau PC tanpa perlu menginstal APK tambahan. Pasien dapat mengambil nomor antrean mandiri, mengecek status antrean *\*real-time\**, melihat riwayat kunjungan, serta mengunduh/mencetak struk pembayaran digital.



**---**



**## 2. Fitur Autentikasi & Manajemen Pengguna (Login/Register/Reset)**



Sistem menggunakan **\*\*Role-Based Access Control (RBAC)\*\*** dan autentikasi multi-guard (Staf & Pasien):



\* **\*\*Admin (Staf):\*\***

&#x20; \* Login dengan \`username\` dan \`password\`.

&#x20; \* Membuat, mengedit, menonaktifkan, dan mereset password akun Petugas & Dokter.

&#x20; \* Menentukan penugasan Poli Dokter (Umum/Gigi).

&#x20; \* Tidak dapat menonaktifkan akun Admin milik sendiri.

\* **\*\*Petugas (Staf):\*\***

&#x20; \* Login dengan \`username\` dan \`password\`.

&#x20; \* Mengisi pendaftaran pasien baru (Validasi NIK 16 digit & auto No. RM).

&#x20; \* Mereset password akun pasien jika pasien lupa password.

\* **\*\*Dokter (Staf):\*\***

&#x20; \* Login dengan \`username\` dan \`password\`.

&#x20; \* Hanya dapat melihat antrean dan rekam medis pasien sesuai Polikliniknya.

\* **\*\*Pasien (Portal Web Responsif):\*\***

&#x20; \* **\*\*Registrasi & Akun Awal:\*\*** Dibuatkan oleh Petugas Klinik dengan password sementara, atau diimpor otomatis dari data awal CSV.

&#x20; \* **\*\*Login Web:\*\*** Menggunakan **\*\*Nomor Rekam Medis (No. RM)\*\*** dan **\*\*password\*\*** (minimal 8 karakter).

&#x20; \* **\*\*Wajib Ganti Password (Middleware):\*\*** Saat login pertama kali di portal web, sistem secara otomatis mengarahkan pasien ke halaman **\*\*Ganti Password\*\*** (\`must_change_password = true\`) sebelum dapat mengakses Dashboard.

&#x20; \* Pasien dapat mengganti password kapan saja melalui Portal Web Pasien.



**---**



**## 3. Integrasi & Manajemen Repositori GitHub**



Seluruh kode program (Laravel 11), aset Tailwind CSS, serta berkas dokumentasi \`.md\` dikelola dalam **\*\*Satu Repositori GitHub Utama\*\*** (*\*Monorepo\**).



**### A. Struktur Tautan Berkas Dokumentasi Markdown (\`/docs\`)**

Dalam repositori GitHub, seluruh dokumen perancangan tersimpan pada folder \`docs/\` sehingga mudah ditinjau oleh penguji:

\* \`README.md\` (Panduan Instalasi, Self-Check, & Penggunaan)

\* \`docs/konsep_sistem_klinik_lengkap.md\` (Spesifikasi Arsitektur & DDL Schema Database)

\* \`docs/uml_diagrams_specifications.md\` (Spesifikasi & Diagram UML System)



**### B. Alur Inisialisasi & Hubungkan ke GitHub**

Jalankan perintah berikut di terminal VS Code untuk menghubungkan proyek lokal ke GitHub:



\`\`\`bash

\# 1. Inisialisasi Repositori Git Lokal

git init



\# 2. Tambahkan Remote GitHub

git remote add origin https\://github.com/iki882/Latihan_klinik.git



\# 3. Buat Branch Utama (main)

git branch -M main



\# 4. Tambahkan Seluruh Berkas & Lakukan Commit Perdana

git add .

git commit -m "feat: inisialisasi struktur proyek web klinik dan dokumentasi lengkap"



\# 5. Push ke Repositori GitHub

git push -u origin main

\`\`\`



**### C. Standar Pesan Commit (Conventional Commits)**

Gunakan format commit terstruktur berikut untuk merapikan riwayat pengembangan di GitHub:

\* \`feat(auth):\` Implementasi login multi-role dan middleware mandatory ganti password pasien.

\* \`feat(antrian):\` Penomoran antrean otomatis U-001/G-001 dan validasi 1 antrean aktif per hari.

\* \`feat(apotek):\` Algoritma pemotongan stok obat berbasis FEFO dan penandaan Beli di Luar.

\* \`docs:\` Pembaruan file README.md dan spesifikasi konsep sistem klinik.

\* \`fix:\` Perbaikan bug validasi NIK 16 digit pada pendaftaran pasien.



**---**



**## 4. Pemetaan File & Folder Modul Autentikasi & User (VS Code)**



Tabel berikut menjadi acuan penempatan file saat koding di Visual Studio Code:



\| Fitur / Komponen | Jenis File | Jalur File di VS Code (\`Path\`) | Keterangan Fungsi |

\| :--- | :--- | :--- | :--- |

\| **\*\*Login Multi-Role\*\*** | View (Blade) | \`resources/views/auth/login.blade.php\` | Form login universal Web untuk Staf (Admin, Petugas, Dokter) dan Pasien (No. RM). |

\| | Controller | \`app/Http/Controllers/AuthController.php\` | Melakukan verifikasi login, membuat session, dan handle logout. |

\| **\*\*Register Pasien Baru\*\*** | View (Blade) | \`resources/views/petugas/pasien_index.blade.php\` | Form input data pasien baru (NIK 16 digit) oleh Petugas Klinik. |

\| | Controller | \`app/Http/Controllers/PasienController.php\` | Menyimpan data pasien baru, auto-generate No. RM (\`RM-000001\`), dan password sementara. |

\| **\*\*Ganti Password Pasien\*\*** | View (Blade) | \`resources/views/pasien/ganti_password.blade.php\` | Form mandatory ganti password web saat login pertama pasien. |

\| | Middleware | \`app/Http/Middleware/CheckMustChangePassword.php\` | Memaksa pasien yang belum ganti password awal untuk masuk ke form ini. |

\| **\*\*Reset Password Pasien\*\*** | View (Blade) | \`resources/views/auth/reset_password.blade.php\` | Form Petugas mereset password pasien jika pasien lupa password. |

\| **\*\*Kelola User Staf\*\*** | View (Blade) | \`resources/views/admin/kelola_staf.blade.php\`\<br>\`resources/views/admin/edit_staf.blade.php\` | Halaman Admin menambah, mengedit, menonaktifkan, & menetapkan poli Dokter. |

\| | Controller | \`app/Http/Controllers/AdminController.php\` | Logika CRUD akun Petugas dan Dokter. |

\| **\*\*Model Data User\*\*** | Model Eloquent | \`app/Models/User.php\`\<br>\`app/Models/Pasien.php\` | Model database Staf (tabel \`users\`) dan Pasien (tabel \`pasiens\`). |

\| **\*\*Skema Database\*\*** | Migration | \`database/migrations/2026_01_01_000001_create_users_table.php\`\<br>\`database/migrations/2026_01_01_000002_create_pasiens_table.php\` | Struktur DDL tabel MySQL untuk user staf dan pasien. |

\| **\*\*Pembatasan Hak Akses\*\***| Middleware | \`app/Http/Middleware/CheckRole.php\` | Membatasi akses rute berdasarkan role (\`admin\`, \`petugas\`, \`dokter\`, \`pasien\`). |

\| **\*\*Definisi Route\*\*** | Routing Web | \`routes/web.php\` | Menghubungkan URL browser dengan Controller. |



**---**



**## 5. Pemetaan Skema Database & File Migrasi (VS Code)**



Tabel berikut merinci struktur file migrasi database MySQL untuk 8 tabel relasional utama sistem klinik:



\| Nama Tabel Database | Jenis File | Jalur File di VS Code (\`Path\`) | Keterangan Fungsi & Relasi |

\| :--- | :--- | :--- | :--- |

\| **\*\*\`users\`\*\*** | Migration | \`database/migrations/xxxx_xx_xx_create_users_table.php\` | Menyimpan akun staf klinik (Admin, Petugas, Dokter) dengan pengaturan Poli. |

\| **\*\*\`pasiens\`\*\*** | Migration | \`database/migrations/xxxx_xx_xx_create_pasiens_table.php\` | Menyimpan data profil pasien, NIK 16 digit, No. RM, dan status wajib ganti password. |

\| **\*\*\`obats\`\*\*** | Migration | \`database/migrations/xxxx_xx_xx_create_obats_table.php\` | Menyimpan master data obat, satuan, stok minimum, dan harga jual satuan. |

\| **\*\*\`stock_batches\`\*\*** | Migration | \`database/migrations/xxxx_xx_xx_create_stock_batches_table.php\` | Menyimpan data masuk obat per batch beserta tanggal kedaluwarsa (Metode FEFO). |

\| **\*\*\`kunjungans\`\*\*** | Migration | \`database/migrations/xxxx_xx_xx_create_kunjungans_table.php\` | Menyimpan data antrean harian (\`U-001\`/\`G-001\`), status kunjungan, & total biaya. |

\| **\*\*\`rekam_medis\`\*\*** | Migration | \`database/migrations/xxxx_xx_xx_create_rekam_medis_table.php\` | Menyimpan catatan anamnesis, keluhan, dan diagnosis penyakit oleh Dokter. |

\| **\*\*\`resep_details\`\*\*** | Migration | \`database/migrations/xxxx_xx_xx_create_resep_details_table.php\` | Menyimpan rincian obat yang diresepkan, jumlah diserahkan, dan status "Beli di Luar". |

\| **\*\*\`resep_batch_allocations\`\*\*** | Migration | \`database/migrations/xxxx_xx_xx_create_resep_batch_allocations_table.php\` | Menyimpan log pelacakan pemotongan stok batch spesifik berdasarkan aturan FEFO. |



**---**



**## 6. Aturan Bisnis Utama (Sesuai Lampiran A Naskah Soal)**



\* **\*\*Peran (RBAC):\*\***

&#x20; \* **\*\*Admin:\*\*** Mengelola akun Petugas & Dokter, menentukan poli Dokter; Dilarang melihat data pasien, rekam medis, dan laporan; Tidak dapat menonaktifkan akun sendiri.

&#x20; \* **\*\*Petugas:\*\*** Pendaftaran pasien baru (Validasi NIK 16 digit & Auto RM-000001), antrean (termasuk pembatalan status \`Menunggu\`), penyerahan obat, stok masuk batch, isi/ubah harga jual obat, buat/reset password pasien; Dilarang melihat diagnosis.

&#x20; \* **\*\*Dokter:\*\*** Mengelola antrean polinya sendiri (\`Menunggu\` -> \`Diperiksa\` -> \`Menunggu Obat\`), diagnosis, resep, riwayat medis pasien, dan Laporan (Eksklusif Dokter).

&#x20; \* **\*\*Pasien:\*\*** Akses portal web responsive di HP/PC untuk antrean, status, riwayat (tanpa diagnosis), dan struk digital (Tanpa aplikasi APK).

\* **\*\*Akun Pasien:\*\***

&#x20; \* Login dengan Nomor RM & Password (minimal 8 karakter).

&#x20; \* Wajib mengganti password saat login pertama kali via portal web.

&#x20; \* Lupa password direset oleh Petugas menjadi password sementara.

\* **\*\*Aturan Antrean & Nomor:\*\***

&#x20; \* Reset nomor antrean per poli setiap hari (\`U-001\` untuk Poli Umum, \`G-001\` untuk Poli Gigi).

&#x20; \* Maksimal **\*\*1 Antrean Aktif\*\*** per pasien per hari di seluruh poli (status \`Menunggu\`, \`Diperiksa\`, \`Menunggu Obat\`).

&#x20; \* Pembatalan antrean hanya oleh Petugas dan hanya untuk status \`Menunggu\`.

\* **\*\*Aturan Stok FEFO & Obat "Beli di Luar":\*\***

&#x20; \* Pengeluaran obat menggunakan metode **\*\*FEFO\*\*** (First Expired, First Out) dari batch yang belum kedaluwarsa.

&#x20; \* Pengurangan stok terjadi saat **\*\*Petugas menyerahkan obat\*\*** di apotek (bukan saat Dokter menulis resep).

&#x20; \* Jika stok kurang atau harga jual belum terisi: Obat tidak diserahkan sama sekali (stok 0 tidak berkurang) dan ditandai \`"Beli di Luar"\`. Obat lain yang tersedia tetap diserahkan dan kunjungan menjadi \`Selesai\`.

\* **\*\*Biaya & Struk:\*\***

&#x20; \* Konsultasi Poli Umum Rp50.000, Poli Gigi Rp100.000, BPJS Rp0.

&#x20; \* Pasien BPJS tetap membayar obat yang diserahkan.

&#x20; \* Harga obat pada struk dikunci (*\*price snapshot\**) saat obat diserahkan. Perubahan harga master obat di kemudian hari tidak mengubah struk lama.



**---**



**## 7. Spesifikasi Teknologi & Tools**



\| Komponen | Teknologi / Tools | Keterangan |

\| --- | --- | --- |

\| **\*\*Code Editor\*\*** | Visual Studio Code (VS Code) | Editor utama pengembangan sistem |

\| **\*\*Backend Framework\*\*** | Laravel 11.x (PHP 8.2+) | Framework MVC & Provider Web Portal |

\| **\*\*Frontend & Asset\*\*** | Tailwind CSS & Vite | Asset Bundler & Styling UI Responsif (Web-Only) |

\| **\*\*Database\*\*** | MySQL 8.0 / MariaDB | Database Relasional dengan *\*Foreign Key Constraints\** |

\| **\*\*Version Control\*\*** | Git & GitHub | Repositori terpusat dengan riwayat commit bertahap |

\| **\*\*Integrasi Eksternal\*\*** | Guzzle HTTP Client | Integrasi API Pusat Farmasi (Acuan Obat & Harga) |



**---**



**## 8. Cara Menjalankan Server & Eksekusi Program**



Berikut adalah langkah lengkap dari clone repositori GitHub hingga server berjalan di VS Code (Windows / Linux):



**### Prasyarat Sistem**

\* Node.js (v18+) & NPM

\* PHP >= 8.2 (Extension: \`pdo_mysql\`, \`mbstring\`, \`openssl\`, \`curl\`)

\* Composer >= 2.x

\* Database MySQL / MariaDB (XAMPP / Laragon)



**### Langkah Eksekusi Perintah Terminal**

1\. **\*\*Clone Repositori GitHub & Masuk Ke Folder Proyek:\*\***

&#x20;  \`\`\`bash

&#x20;  git clone https\://github.com/iki882/Latihan_klinik.git

&#x20;  cd Latihan_klinik

&#x20;  \`\`\`



2\. **\*\*Instal Dependensi PHP & Node.js:\*\***

&#x20;  \`\`\`bash

&#x20;  composer install

&#x20;  npm install

&#x20;  \`\`\`



3\. **\*\*Konfigurasi Environment File (\`.env\`):\*\***

&#x20;  Salin file \`.env.example\` menjadi \`.env\`:

&#x20;  \`\`\`bash

&#x20;  cp .env.example .env

&#x20;  \`\`\`

&#x20;  Buka \`.env\` dan atur koneksi database MySQL serta API Pusat Farmasi:

&#x20;  \`\`\`env

&#x20;  APP_NAME="Klinik Sehat Bersama"

&#x20;  APP_ENV=local

&#x20;  APP_URL=http\://localhost:8000



&#x20;  DB_CONNECTION=mysql

&#x20;  DB_HOST=127.0.0.1

&#x20;  DB_PORT=3306

&#x20;  DB_DATABASE=db_klinik_ukk

&#x20;  DB_USERNAME=root

&#x20;  DB_PASSWORD=



&#x20;  \# Integrasi Layanan Pusat Farmasi

&#x20;  PUSAT_FARMASI_URL="https\://api-farmasi.example.com/v1"

&#x20;  PUSAT_FARMASI_API_KEY="YOUR_API_KEY_HERE"

&#x20;  \`\`\`



4\. **\*\*Generate Application Key:\*\***

&#x20;  \`\`\`bash

&#x20;  php artisan key:generate

&#x20;  \`\`\`



5\. **\*\*Eksekusi Migrasi Database MySQL:\*\***

&#x20;  \`\`\`bash

&#x20;  php artisan migrate:fresh

&#x20;  \`\`\`



6\. **\*\*Impor Data Awal CSV (Pasien, Obat, Stok Batch):\*\***

&#x20;  \`\`\`bash

&#x20;  php artisan db:seed --class=CsvImportSeeder

&#x20;  \`\`\`



7\. **\*\*Jalankan Seeder Data Demo (Wajib Sebelum Demo UKK):\*\***

&#x20;  \`\`\`bash

&#x20;  php artisan db:seed --class=DemoSeeder

&#x20;  \`\`\`



8\. **\*\*Kompilasi Asset Tailwind CSS & Menjalankan Server Aplikasi Web:\*\***

&#x20;  Buka 2 tab terminal di VS Code:

&#x20;  \* **\*\*Terminal 1 (Tailwind Build/Dev):\*\***

&#x20;    \`\`\`bash

&#x20;    npm run dev

&#x20;    \`\`\`

&#x20;  \* **\*\*Terminal 2 (Laravel Server):\*\***

&#x20;    \`\`\`bash

&#x20;    php artisan serve

&#x20;    \`\`\`

&#x20;  \* Aplikasi Web (Staf & Portal Pasien) dapat diakses di browser melalui \`http\://127.0.0.1:8000\`.



**---**



**## 9. Akun Penguji & Akun Demo**



Gunakan daftar kredensial berikut untuk menguji setiap peran pengguna di browser Web:



\| Peran (Role) | Username / No. RM | Password | Tampilan / Platform | Keterangan / Poliklinik |

\| --- | --- | --- | --- | --- |

\| **\*\*Admin\*\*** | \`admin\` | \`admin123\` | Web Desktop | Kelola akun staf (Petugas & Dokter) |

\| **\*\*Petugas\*\*** | \`petugas\` | \`petugas123\` | Web Desktop | Antrean, Penyerahan Obat, Stok Batch, Reset Pass Pasien |

\| **\*\*Dokter Umum\*\*** | \`dr_maya\` | \`dokter123\` | Web Desktop | Poli Umum (Pemeriksaan, Resep, Laporan) |

\| **\*\*Dokter Gigi\*\*** | \`drg_rahmat\` | \`dokter123\` | Web Desktop | Poli Gigi (Pemeriksaan, Resep, Laporan) |

\| **\*\*Pasien (Lama)\*\*** | \`RM-000001\` | \`pasien123\` | Web Responsive (HP/PC) | Wajib ganti password saat login pertama |

\| **\*\*Pasien (Baru)\*\*** | \`RM-000002\` | \`pasien123\` | Web Responsive (HP/PC) | Akun hasil impor CSV data awal |



**---**



**## 10. Perintah Generator Artisan & Instalasi Tailwind CSS**



**### A. Membuat File Migrasi Database (\`make:migration\`)**

\`\`\`bash

php artisan make:migration create_users_table                                                        &#x20;

php artisan make:migration create_pasiens_table

php artisan make:migration create_obats_table

php artisan make:migration create_stock_batches_table

php artisan make:migration create_kunjungans_table

php artisan make:migration create_rekam_medis_table

php artisan make:migration create_resep_details_table

php artisan make:migration create_resep_batch_allocations_table

\`\`\`



**### B. Membuat Model Eloquent (\`make:model\`)**

\`\`\`bash

php artisan make:model User

php artisan make:model Pasien

php artisan make:model Obat

php artisan make:model StockBatch

php artisan make:model Kunjungan

php artisan make:model RekamMedis

php artisan make:model ResepDetail

php artisan make:model ResepBatchAllocation

\`\`\`



**### C. Membuat Controller Utama (\`make:controller\`)**

\`\`\`bash

php artisan make:controller AuthController

php artisan make:controller AdminController

php artisan make:controller PasienController

php artisan make:controller AntrianController

php artisan make:controller DokterController

php artisan make:controller ApotekController

php artisan make:controller KasirController

php artisan make:controller LaporanController

\`\`\`



**### D. Membuat Middleware RBAC & Antrean Aktif (\`make:middleware\`)**

\`\`\`bash

php artisan make:middleware CheckRole

php artisan make:middleware CheckMustChangePassword

php artisan make:middleware CheckAntrianAktif

\`\`\`



**### E. Membuat Seeder Data (\`make:seeder\`)**

\`\`\`bash

php artisan make:seeder CsvImportSeeder

php artisan make:seeder DemoSeeder

\`\`\`



**### F. Langkah Instalasi & Konfigurasi Tailwind CSS (via Vite)**

Jalankan perintah instalasi Tailwind CSS beserta dependensinya di terminal VS Code:



1\. **\*\*Instal Tailwind CSS, PostCSS, & Autoprefixer:\*\***

&#x20;  \`\`\`bash

&#x20;  npm install -D tailwindcss postcss autoprefixer

&#x20;  npx tailwindcss init -p

&#x20;  \`\`\`



2\. **\*\*Konfigurasi \`tailwind.config.js\`:\*\***

&#x20;  Buka file \`tailwind.config.js\` lalu sesuaikan atribut \`content\`:

&#x20;  \`\`\`javascript

&#x20;  /\*\* @type {import('tailwindcss').Config} \*/

&#x20;  export default {

&#x20;    content: [

&#x20;      "./resources/\*\*/\*.blade.php",

&#x20;      "./resources/\*\*/\*.js",

&#x20;      "./resources/\*\*/\*.vue",

&#x20;    ],

&#x20;    theme: {

&#x20;      extend: {},

&#x20;    },

&#x20;    plugins: [],

&#x20;  }

&#x20;  \`\`\`



3\. **\*\*Tambahkan Directive Tailwind di \`resources/css/app.css\`:\*\***

&#x20;  Buka file \`resources/css/app.css\` dan tambahkan baris berikut di bagian paling atas:

&#x20;  \`\`\`css

&#x20;  @tailwind base;

&#x20;  @tailwind components;

&#x20;  @tailwind utilities;

&#x20;  \`\`\`



4\. **\*\*Panggil Directive \`@vite\` di Blade Layout (\`resources/views/layouts/app.blade.php\`):\*\***

&#x20;  \`\`\`html

&#x20;  \<head>

&#x20;      \<meta charset="utf-8">

&#x20;      \<meta name="viewport" content="width=device-width, initial-scale=1.0">

&#x20;      \<title>Klinik Sehat Bersama\</title>

&#x20;      @vite(['resources/css/app.css', 'resources/js/app.js'])

&#x20;  \</head>

&#x20;  \`\`\`



**---**



**## 11. Struktur Folder & File Proyek (Monorepo GitHub)**



Berikut adalah struktur folder dan file proyek yang tersimpan di repositori GitHub:



\`\`\`text

klinik-app/

├── app/

│   ├── Http/

│   │   ├── Controllers/

│   │   │   ├── AuthController.php          # Auth Login, Logout, Ganti Pass & Reset Password

│   │   │   ├── AdminController.php         # Kelola Akun Staf (CRUD Petugas/Dokter)

│   │   │   ├── PasienController.php        # Registrasi Pasien Baru, Validasi NIK & Portal Pasien

│   │   │   ├── AntrianController.php       # Buat/Cetak Antrean (U-001/G-001) & Batalkan Antrean

│   │   │   ├── DokterController.php        # Antrean Poli, Anamnesis, Diagnosis & Resep

│   │   │   ├── ApotekController.php        # Stok Batch Masuk, Set Harga, & Penyerahan Obat (FEFO)

│   │   │   ├── KasirController.php         # Kalkulasi Tagihan & Cetak Struk Pembayaran

│   │   │   └── LaporanController.php       # Laporan Kunjungan, Stok, & Pendapatan (Eksklusif Dokter)

│   │   └── Middleware/

│   │       ├── CheckRole.php               # Middleware RBAC (Admin, Petugas, Dokter, Pasien)

│   │       ├── CheckMustChangePassword.php # Middleware Cek Mandatory Change Password Pertama

│   │       └── CheckAntrianAktif.php       # Middleware Validasi Max 1 Antrean Aktif per Pasien/Hari

│   └── Models/

│       ├── User.php                        # Model Staf (Admin, Petugas, Dokter)

│       ├── Pasien.php                      # Model Pasien (No. RM, NIK, Password)

│       ├── Kunjungan.php                   # Model Antrean & Kunjungan Poli Harian

│       ├── Obat.php                        # Model Master Obat & Harga Jual

│       ├── StockBatch.php                  # Model Stok Batch & Tanggal Kedaluwarsa

│       ├── RekamMedis.php                  # Model Anamnesis, Diagnosis & Status Pembayaran

│       ├── ResepDetail.php                 # Model Detail Resep (Terhubung ke Batch / Beli di Luar)

│       └── ResepBatchAllocation.php        # Model Tracking Pemotongan Batch FEFO

│

├── database/

│   ├── migrations/

│   │   ├── 2026_01_01_000001_create_users_table.php

│   │   ├── 2026_01_01_000002_create_pasiens_table.php

│   │   ├── 2026_01_01_000003_create_obats_table.php

│   │   ├── 2026_01_01_000004_create_stock_batches_table.php

│   │   ├── 2026_01_01_000005_create_kunjungans_table.php

│   │   ├── 2026_01_01_000006_create_rekam_medis_table.php

│   │   ├── 2026_01_01_000007_create_resep_details_table.php

│   │   └── 2026_01_01_000008_create_resep_batch_allocations_table.php

│   └── seeders/

│       ├── DatabaseSeeder.php

│       ├── CsvImportSeeder.php              # Impor awal pasien.csv, obat.csv, & stok_batch.csv

│       └── DemoSeeder.php                   # Seeder kondisi demo (Stok 5 batch aktif)

│

├── resources/

│   └── views/

│       ├── layouts/

│       │   ├── app.blade.php                # Main Layout Admin/Petugas/Dokter (Tailwind CSS)

│       │   └── pasien.blade.php             # Layout Responsive Portal Pasien Web

│       ├── auth/

│       │   ├── login.blade.php              # Halaman Login Multi-Role Web (Staf & Pasien)

│       │   └── reset_password.blade.php     # Form Reset Password Pasien oleh Petugas

│       ├── admin/

│       │   ├── kelola_staf.blade.php        # Form & Tabel Tambah/Edit Akun Petugas/Dokter

│       │   └── edit_staf.blade.php

│       ├── petugas/

│       │   ├── pasien_index.blade.php       # Cari & Daftar Pasien Baru (RM-000001)

│       │   ├── antrian_index.blade.php      # Buat Antrean Poli & Cetak Thermal

│       │   ├── penyerahan_obat.blade.php    # Form Penyerahan Resep FEFO & Beli di Luar

│       │   └── stok_masuk.blade.php         # Input Batch Obat Baru & Set Harga Jual

│       ├── dokter/

│       │   ├── antrian_poli.blade.php       # Antrean Poli Dokter (Menunggu -> Diperiksa)

│       │   ├── rekam_medis_create.blade.php # Form Diagnosis & Input Resep Obat

│       │   └── riwayat_pasien.blade.php     # Detail Riwayat Medis Pasien

│       ├── pasien/

│       │   ├── dashboard.blade.php          # Portal Web Pasien: Ambil Antrean & Status Aktif

│       │   ├── riwayat_kunjungan.blade.php  # Riwayat Berobat Pasien (Tanpa Diagnosis)

│       │   └── ganti_password.blade.php     # Form Mandatory Ganti Password Pertama/Kapan Saja

│       ├── laporan/

│       │   └── index.blade.php              # Laporan Kunjungan, Stok, & Pendapatan (Dokter)

│       └── kasir/

│           └── struk_pdf.blade.php          # Cetak Struk Pembayaran (PDF / Print View)

│

├── routes/

│   └── web.php                              # Seluruh Routing Aplikasi Web & Portal Pasien



├── docs/

│   ├── konsep_sistem_klinik_lengkap.md      # Spesifikasi Teknis & Schema DDL Database

│   └── uml_diagrams_specifications.md       # Diagram UML (Use Case, Class, Activity, Scenario)

│

└── README.md                                # Panduan Proyek & Self-Check 14 Butir (GitHub Main Readme)

\`\`\`



**---**



**## 12. Urutan Pengerjaan Kode di VS Code**



1\. **\*\*Tahap 1 (Database & Seeder):\*\***

&#x20;  \* Buat file migrasi di \`database/migrations/\` sesuai schema 8 tabel relasional.

&#x20;  \* Buat \`CsvImportSeeder.php\` dan \`DemoSeeder.php\` di \`database/seeders/\`.

2\. **\*\*Tahap 2 (Model & Relasi Eloquent):\*\***

&#x20;  \* Buat file model di \`app/Models/\` dan tentukan relasi \`$fillable\`, \`hasMany\`, \`belongsTo\`.

3\. **\*\*Tahap 3 (Autentikasi & Authorization):\*\***

&#x20;  \* Buat \`AuthController.php\`, \`CheckRole.php\`, dan \`CheckMustChangePassword.php\` untuk memisahkan hak akses Admin, Petugas, Dokter, dan Pasien.

4\. **\*\*Tahap 4 (Logika Antrean & FEFO Stok):\*\***

&#x20;  \* Kembangkan \`AntrianController.php\` (penomoran \`U-001\`/\`G-001\` & validasi 1 antrean aktif).

&#x20;  \* Kembangkan \`DokterController.php\` & \`ApotekController.php\` (logika pemotongan stok batch terdekat / FEFO & penandaan "Beli di Luar").

5\. **\*\*Tahap 5 (Views Tailwind CSS & Struk):\*\***

&#x20;  \* Buat antarmuka di \`resources/views/\` menggunakan Tailwind CSS.



**---**



**## 13. Keputusan Pengembangan & Penanganan Data Awal**



1\. **\*\*Penanganan NIK Ganda (\`pasien.csv\`):\*\*** NIK ganda yang sama digabungkan (*\*deduplication\**) menjadi 1 record pasien utama dengan format nama *\*Title Case\**, lalu diterbitkan 1 Nomor Rekam Medis (No. RM) unik.

2\. **\*\*Normalisasi Tanggal Lahir (\`pasien.csv\`):\*\*** Format tanggal heterogen (\`DD/MM/YYYY\`, \`YYYY-MM-DD\`, \`DD-MM-YYYY\`) dikonversi ke format standar MySQL \`YYYY-MM-DD\`.

3\. **\*\*Harga Jual Obat Kosong (\`obat.csv\`):\*\*** Kolom harga kosong otomatis diisi dari REST API **\*\*Pusat Farmasi\*\***. Jika API mati/error, sistem memakai *\*fallback\** harga acuan awal.

4\. **\*\*Logika FEFO & Obat "Beli di Luar":\*\*** Saat penyerahan obat, stok diambil dari batch yang paling dekat tanggal kedaluversanya. Jika stok kurang atau harga Rp0, obat ditandai \`"beli di luar"\`, stok tidak berkurang, tidak ditagih pada struk, dan kunjungan tetap Selesai.

5\. **\*\*Snapshot Perubahan Harga Obat:\*\*** Harga jual obat dicatat secara permanen (*\*snapshot\**) pada tabel detail transaksi saat obat diserahkan.



**---**



**## 14. Lembar Self-Check 14 Butir Penerimaan (UAT Web-Only)**



\| No | Butir Penerimaan Wajib | Klaim (Ya/Tidak) | Langkah Uji Singkat |

\| --- | --- | --- | --- |

\| **\*\*1\*\*** | Pendaftaran pasien baru, pencarian (nama/NIK), nomor RM otomatis; NIK divalidasi (16 digit angka) dan NIK ganda ditolak. | **\*\*Ya\*\*** | Menu Pendaftaran -> Tambah Pasien -> Input NIK < 16 digit (Ditolak) -> Input NIK ganda (Ditolak) -> Input valid -> No. RM otomatis. |

\| **\*\*2\*\*** | Antrian per poli, nomor reset tiap hari; jenis pasien (BPJS/Umum) dipilih per kunjungan; satu antrian aktif per pasien per hari. | **\*\*Ya\*\*** | Buat antrean Poli Umum untuk Pasien A (U-001) -> Coba buat antrean lagi untuk Pasien A di hari yang sama (Ditolak sistem). |

\| **\*\*3\*\*** | Status antrian berjenjang, loncat tahap ditolak (\`Menunggu\` -> \`Diperiksa\` -> \`Menunggu Obat\` -> \`Selesai\`); Batal hanya oleh Petugas saat status Menunggu. | **\*\*Ya\*\*** | Alur status bergerak urut dari Dokter hingga Petugas apotek. Petugas membatalkan antrean pasien yang masih berstatus \`Menunggu\` (Batal). |

\| **\*\*4\*\*** | Admin mendaftarkan akun Petugas dan Dokter (beserta polinya) dan dapat menonaktifkan; Dokter hanya melihat antrian polinya & riwayat pasien. | **\*\*Ya\*\*** | Login Admin -> Buat akun Dokter Gigi -> Login Dokter Gigi -> Hanya pasien Poli Gigi yang tampil di antrean. |

\| **\*\*5\*\*** | Resep dengan lebih dari satu obat (Dokter tetap bisa meresepkan obat yang stoknya kurang). | **\*\*Ya\*\*** | Login Dokter -> Input resep berisi 3 jenis obat meskipun salah satu stok obat 0. Simpan resep berhasil. |

\| **\*\*6\*\*** | **\*\*(INTI)\*\*** Penyerahan dari batch paling cepat kedaluwarsa (FEFO), dilanjutkan ke batch berikutnya bila tidak cukup; batch kedaluwarsa tidak diserahkan. | **\*\*Ya\*\*** | Petugas menyerahkan obat -> Verifikasi di database bahwa stok terpotong dari batch dengan \`tgl_kadaluarsa\` terdekat. |

\| **\*\*7\*\*** | **\*\*(INTI)\*\*** Obat diserahkan yang stoknya kurang / harga belum terisi tidak diserahkan sama sekali (stok tidak berkurang) dan ditandai "beli di luar"; obat lain tetap diserahkan & kunjungan Selesai. | **\*\*Ya\*\*** | Buat resep (1 obat stok cukup, 1 obat stok kurang) -> Serahkan obat -> Obat stok kurang ditandai "beli di luar", obat lain terpotong, status \`Selesai\`. |

\| **\*\*8\*\*** | Struk (konsultasi + obat yang diserahkan), BPJS konsultasi Rp0; struk lama tidak berubah bila harga jual obat diubah. | **\*\*Ya\*\*** | Cetak struk pasien BPJS (Konsultasi Rp0, Obat Bayar) -> Ubah harga master obat -> Buka ulang struk lama (Harga tetap). |

\| **\*\*9\*\*** | Laporan kunjungan, stok, dan pendapatan hanya Dokter (peran lain ditolak, juga bila halaman dibuka lewat URL langsung). | **\*\*Ya\*\*** | Login Petugas -> Akses URL \`/laporan\` langsung -> Ditolak (403 Forbidden). Login Dokter -> Laporan terbuka. |

\| **\*\*10\*\*** | Data awal CSV diimpor: NIK ganda menjadi satu pasien; Petugas mencatat stok masuk per batch (no batch tidak ganda, batch kedaluwarsa ditolak). | **\*\*Ya\*\*** | Jalankan impor CSV -> NIK ganda ter-merge. Tambah stok masuk baru di Web dengan tanggal ED yang lewat -> Ditolak sistem. |

\| **\*\*11\*\*** | Integrasi Pusat Farmasi (dengan API key) mengisi harga jual yang belum terisi tanpa menimpa yang sudah terisi, tetap berfungsi bila layanan mati. | **\*\*Ya\*\*** | Jalankan impor obat -> Harga kosong terisi dari API Pusat Farmasi. Matikan koneksi API -> Aplikasi tetap melayani pasien. |

\| **\*\*12\*\*** | Akun pasien lengkap (Web Responsive): dibuat Petugas, login nomor RM, password min 8 karakter, wajib ganti password saat login pertama, ganti/lupa password via Petugas. | **\*\*Ya\*\*** | Pasien login via Web Portal Browser -> Memaksa ganti password saat login pertama sebelum masuk dashboard pasien. |

\| **\*\*13\*\*** | Pasien (Web Responsive) mengambil antrian poli hari ini & memilih jenis pasien; aturan nomor antrian & satu antrian aktif sama dengan antrian dari Petugas. | **\*\*Ya\*\*** | Pasien login via Web Portal -> Ambil antrean Poli Umum (Umum/BPJS) -> Berhasil -> Coba ambil lagi (Ditolak karena 1 antrean aktif). |

\| **\*\*14\*\*** | Pasien (Web Responsive) melihat status antrian, riwayat kunjungan, dan struk miliknya sendiri; data pasien lain tidak bisa dibuka. | **\*\*Ya\*\*** | Pasien A hanya melihat antrean & struk milik Pasien A di Portal Web Browser. Akses ID kunjungan Pasien B ditolak oleh sistem. |



**---**



**## 15. Referensi dan Bantuan**



1\. **\*\*Dokumentasi Resmi:\*\*** Framework Laravel 11.x Docs (\`laravel.com/docs\`), Tailwind CSS Docs (\`tailwindcss.com\`), MySQL 8.0 Reference Manual.

2\. **\*\*Penggunaan AI & Asisten Coding:\*\*** AI digunakan sebagai asisten untuk menyusun *\*Query\** Eloquent ORM pengurutan FEFO, pembuatan *\*Command\** parser CSV, serta penataan *\*Layout\** Tailwind CSS. Seluruh logika bisnis utama, validasi RBAC, dan skema database diuji secara mandiri oleh pengembang.


---

## 16. Panduan Implementasi Fitur Laravel (Bertahap)

Bagian ini menjadi panduan pengembangan fitur berdasarkan kebutuhan Sistem Informasi Manajemen Klinik Pratama "Sehat Bersama". Implementasi dilakukan secara bertahap pada proyek Laravel yang sudah tersedia. Fitur dan tampilan yang telah berjalan harus dipertahankan kecuali memang diperlukan perubahan untuk memenuhi aturan bisnis.

### A. Daftar Fitur yang Dikembangkan

| No. | Modul / Fitur | File Utama Laravel | Fungsi |
|---|---|---|---|
| 1 | Login Multi-Role | `AuthController.php` | Autentikasi Admin, Petugas, Dokter, dan Pasien. |
| 2 | Hak Akses Pengguna (RBAC) | `CheckRole.php` | Membatasi halaman dan tindakan sesuai peran pengguna. |
| 3 | Ganti Password Pasien | `AuthController.php`, `CheckMustChangePassword.php` | Mewajibkan pasien mengganti password sementara saat login pertama. |
| 4 | Pendaftaran dan Data Pasien | `PasienController.php` | Menambah, mencari, dan mengelola data pasien serta membuat No. RM otomatis. |
| 5 | Manajemen Antrean | `AntrianController.php` | Membuat nomor antrean Poli Umum dan Poli Gigi, mengatur status, serta membatalkan antrean sesuai aturan. |
| 6 | Pemeriksaan dan Rekam Medis | `DokterController.php` | Mencatat anamnesis, keluhan, diagnosis, dan riwayat pemeriksaan. |
| 7 | Resep Obat | `DokterController.php` | Menyimpan resep yang dibuat dokter untuk kunjungan pasien. |
| 8 | Stok Obat dan Batch | `ApotekController.php` | Mengelola data obat, stok masuk, nomor batch, tanggal kedaluwarsa, dan harga jual. |
| 9 | Penyerahan Obat (FEFO) | `ApotekController.php` | Menyerahkan obat berdasarkan batch dengan tanggal kedaluwarsa paling dekat yang masih berlaku. |
| 10 | Pembayaran dan Struk | `KasirController.php` | Menghitung biaya konsultasi dan obat yang diserahkan serta menampilkan atau mencetak struk. |
| 11 | Laporan Klinik | `LaporanController.php` | Menampilkan laporan kunjungan, stok, dan pendapatan sesuai hak akses Dokter. |
| 12 | Portal Web Pasien | `PasienController.php` | Menyediakan dashboard responsif, pengambilan antrean, status antrean, riwayat, dan struk milik pasien. |

### B. Standar Pengerjaan Setiap Fitur

Setiap modul dikembangkan dengan urutan kerja berikut:

1. **Pahami kebutuhan fitur:** Pelajari fungsi, alur kerja, dan aturan bisnis yang tercantum dalam dokumentasi.
2. **Periksa proyek yang sudah ada:** Periksa migration, model, controller, route, middleware, dan Blade sebelum membuat atau mengubah file.
3. **Buat file yang diperlukan:** Gunakan perintah Artisan hanya jika file terkait memang belum tersedia.
4. **Implementasikan backend:** Buat validasi, proses penyimpanan, relasi database, autentikasi, dan pembatasan akses.
5. **Implementasikan frontend:** Buat atau sesuaikan Blade dan Tailwind CSS tanpa menghilangkan tampilan yang sudah digunakan.
6. **Uji fitur:** Periksa alur berhasil, validasi gagal, pembatasan role, dan kemungkinan data ganda.
7. **Periksa perubahan:** Pastikan fitur lain tetap berjalan sebelum melakukan commit ke GitHub.

### C. Urutan Implementasi yang Disarankan

| Tahap | Fokus Pengerjaan | Hasil yang Diharapkan |
|---|---|---|
| 1 | Pemeriksaan proyek dan database | Struktur proyek, tabel, dan data yang sudah ada teridentifikasi. |
| 2 | Migration dan relasi database | Tabel dan relasi yang dibutuhkan tersedia tanpa merusak data lama. |
| 3 | Model dan relasi Eloquent | Model memiliki konfigurasi dan relasi yang sesuai. |
| 4 | Login dan autentikasi multi-role | Setiap jenis pengguna dapat login sesuai ketentuan. |
| 5 | Middleware dan hak akses | Setiap role hanya dapat mengakses fitur yang diizinkan. |
| 6 | Pendaftaran dan manajemen pasien | Petugas dapat mendaftarkan dan mencari pasien. |
| 7 | Antrean pasien | Antrean dapat dibuat, ditampilkan, dan diproses sesuai urutan status. |
| 8 | Pemeriksaan, rekam medis, dan resep | Dokter dapat memeriksa pasien dan membuat resep. |
| 9 | Stok obat dan penyerahan FEFO | Petugas dapat mengelola batch dan menyerahkan obat sesuai aturan. |
| 10 | Pembayaran dan struk | Biaya kunjungan dihitung dan struk dapat ditampilkan atau dicetak. |
| 11 | Laporan | Laporan dapat dilihat oleh role yang diizinkan. |
| 12 | Portal pasien dan pengujian akhir | Pasien dapat menggunakan layanan web dan seluruh butir UAT diuji. |

### D. Ketentuan Keamanan Data Saat Pengembangan

**PENTING: Jangan menjalankan `php artisan migrate:fresh` pada database yang berisi data penting.** Perintah tersebut menghapus seluruh tabel lalu membuatnya kembali sehingga data pengguna, pasien, antrean, dan data lainnya dapat hilang.

Terapkan ketentuan berikut:

- Periksa status migration menggunakan `php artisan migrate:status` sebelum menjalankan migration.
- Buat migration baru untuk perubahan struktur tabel; hindari mengubah migration lama yang sudah pernah dijalankan pada database bersama atau database yang berisi data penting.
- Lakukan backup database sebelum perubahan struktur yang berisiko.
- Jalankan `php artisan migrate` setelah memastikan migration yang akan dijalankan sudah diperiksa.
- Jangan menjalankan `php artisan db:seed` atau seeder tertentu pada database yang berisi data penting sebelum memahami apakah seeder tersebut menambah, memperbarui, atau menghapus data.
- Gunakan database pengembangan atau salinan database untuk menguji perubahan yang berisiko.
- Simpan password menggunakan mekanisme hashing Laravel, bukan teks biasa.
- Validasi input dan terapkan middleware pada route yang memerlukan pembatasan hak akses.

### E. Standar Pengujian dan Penyelesaian Fitur

Sebuah fitur dinyatakan selesai apabila:

1. Halaman dapat dibuka melalui route yang benar.
2. Proses tambah, tampil, ubah, dan hapus berjalan sesuai kebutuhan fitur.
3. Validasi input menolak data yang tidak sesuai.
4. Hak akses setiap role telah diuji, termasuk percobaan akses URL secara langsung.
5. Data tersimpan dan berelasi dengan benar di database.
6. Tampilan tetap responsif pada desktop maupun perangkat mobile jika fitur digunakan pasien.
7. Fitur yang sudah ada tidak mengalami kerusakan setelah perubahan.
8. Perubahan telah diuji sebelum dibuat commit dan dikirim ke GitHub.

### F. Format Laporan Pengerjaan Fitur

Gunakan format berikut untuk mencatat perkembangan implementasi:

| Keterangan | Isi |
|---|---|
| Nama Fitur | Nama modul yang sedang dikerjakan |
| Tujuan | Fungsi yang ingin dicapai |
| File yang Dibuat | Daftar file baru |
| File yang Diubah | Daftar file yang diperbarui |
| Database | Tabel atau kolom yang terpengaruh |
| Pengujian | Langkah dan hasil pengujian |
| Status | Belum Dikerjakan / Dalam Pengerjaan / Selesai |
| Catatan | Kendala atau perbaikan lanjutan |
