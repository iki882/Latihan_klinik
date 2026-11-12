# Perancangan Sistem Informasi Manajemen Klinik Terpadu

> **Dokumen Spesifikasi Lengkap, Analisis Sistem, Mind Mapping, User Requirement, Rancangan Database SQL DDL, Algoritma FIFO Stok Obat, Panduan Figma & VS Code, serta Alur Git (Commit & Push) untuk Uji Kompetensi Keahlian (UKK) / Industri**

---

## 1. Analisis Sistem

### A. Analisis Masalah (Gaps & Pain Points)
Pada operasional klinik konvensional/manual, seringkali ditemukan beberapa permasalahan mendasar:
* **Risiko Obat Kadaluarsa (*Expired Date*):** Pengelolaan stok obat tanpa pencatatan berbasis *batch* menyebabkan obat yang mendekati masa kadaluarsa sering terlewat dan terbuang sia-sia, menimbulkan kerugian finansial.
* **Pencatatan Rekam Medis Tercecer:** Rekam medis berbasis kertas rentan rusak, hilang, atau membutuhkan waktu lama untuk pencarian riwayat pasien lama.
* **Alur Pelayanan Lambat:** Minimnya koordinasi otomatis antara bagian pendaftaran, pemeriksaan dokter, farmasi/apotek, dan kasir menyebabkan penumpukan antrean.

### B. Analisis Kelayakan Sistem (*Feasibility Analysis*)
* **Kelayakan Teknis (*Technical Feasibility*):** Dibangun menggunakan arsitektur web modern (Framework PHP/Laravel) dan database MySQL, yang kompatibel dengan server lokal (*localhost*) maupun *cloud hosting*.
* **Kelayakan Operasional (*Operational Feasibility*):** Antarmuka dirancang intuitif (*user-friendly*) dengan penerapan *Role-Based Access Control* (RBAC) agar setiap staf bekerja sesuai perannya masing-masing.
* **Kelayakan Ekonomi (*Economic Feasibility*):** Menghemat biaya operasional kertas (*paperless*) dan mencegah kerugian akibat obat kedaluarsa.

### C. Analisis SWOT
* **Strengths (Kekuatan):** Otomatisasi pemotongan stok obat menggunakan algoritma **FIFO (*First In, First Out*)** berdasarkan nomor *batch* dan tanggal kadaluarsa terdekat.
* **Weaknesses (Kelemahan):** Ketergantungan pada stabilitas jaringan lokal dan suplai daya listrik klinik.
* **Opportunities (Peluang):** Potensi integrasi lanjutan dengan layanan kesehatan digital nasional (seperti BPJS atau SatuSehat).
* **Threats (Ancaman):** Risiko kehilangan data jika administrator lalai melakukan pencadangan (*backup database*) secara berkala.

### D. Analisis Kebutuhan Non-Fungsional
* **Performance:** Waktu tanggapan (*response time*) pencarian data dan transaksi di bawah 2 detik.
* **Security:** Perlindungan dari ancaman *SQL Injection*, *Cross-Site Scripting (XSS)*, enkripsi *password* menggunakan Bcrypt, serta proteksi sesi (*CSRF Protection*).

---

## 2. Mind Mapping Sistem

```text
[SISTEM INFORMASI MANAJEMEN KLINIK]
├── 1. Modul Pendaftaran & Pasien (Resepsionis)
│   ├── Registrasi Pasien Baru (No. RM Unik, NIK, Nama, Alamat, No. HP)
│   ├── Pencarian Data Pasien Lama
│   └── Pengelolaan Antrean Poli Harian
│
├── 2. Modul Rekam Medis & Pemeriksaan (Dokter)
│   ├── Anamnesis & Keluhan Utama Pasien
│   ├── Diagnosis Penyakit & Tindakan Medis
│   └── Input Resep Obat (Sistem otomatis memetakan batch FIFO)
│
├── 3. Modul Inventaris & Stok Batch (Apotek)
│   ├── Master Data Obat (Nama, Kategori, Satuan, Harga Jual)
│   ├── Tracking Stock Batch (No. Batch, Jumlah Stok, Tanggal Kadaluarsa / ED)
│   ├── Restock Batch Obat Baru dari Supplier
│   └── Dashboard Alert (Peringatan Stok Minim & Obat ED < 30 Hari)
│
└── 4. Modul Kasir & Pelaporan (Kasir / Admin)
    ├── Kalkulasi Tagihan (Biaya Tindakan Dokter + Total Resep Obat Batch)
    ├── Transaksi Pembayaran (Status: Pending / Lunas)
    └── Cetak Nota / Struk Pembayaran (PDF)
```

---

## 3. User Requirement & Matriks Hak Akses (RBAC)

### A. Kebutuhan Fungsional Utama
1. **Pendaftaran:** Sistem mampu mencatat identitas pasien baru dan menghasilkan nomor Rekam Medis unik secara otomatis.
2. **Pemeriksaan Dokter:** Dokter dapat menginput hasil diagnosis serta meresepkan obat tanpa harus memilih nomor *batch* secara manual.
3. **Manajemen Stok FIFO:** Sistem wajib mencatat obat berdasarkan nomor *batch* dan tanggal kadaluarsa, serta mengeluarkan stok dari *batch* yang paling cepat kadaluarsa.
4. **Kasir:** Memproses pembayaran tagihan medis dan mencetak nota.

### B. Matriks Hak Akses Pengguna
| Modul / Fitur Website | Admin | Resepsionis | Dokter | Apoteker | Kasir |
| :--- | :---: | :---: | :---: | :---: | :---: |
| Dashboard & Alert Kadaluarsa | ✓ | - | - | ✓ | - |
| Kelola Data Pasien & Antrean | ✓ | ✓ | - | - | - |
| Input Rekam Medis & Resep | ✓ | - | ✓ | - | - |
| Kelola Stok Batch & Restock | ✓ | - | - | ✓ | - |
| Proses Pembayaran & Cetak Nota | ✓ | - | - | - | ✓ |
| Manajemen User & Hak Akses | ✓ | - | - | - | - |

---

## 4. Perancangan Database (SQL DDL Schema)

Simpan skrip berikut ke dalam file `database/schema.sql`:

```sql
-- Tabel Pengguna & Hak Akses
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    role ENUM('admin', 'resepsionis', 'dokter', 'apoteker', 'kasir') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Pasien
CREATE TABLE pasiens (
    id_pasien INT AUTO_INCREMENT PRIMARY KEY,
    no_rm VARCHAR(20) UNIQUE NOT NULL,
    nik VARCHAR(16) UNIQUE NOT NULL,
    nama_pasien VARCHAR(100) NOT NULL,
    tanggal_lahir DATE NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    alamat TEXT NOT NULL,
    no_hp VARCHAR(15),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Master Obat
CREATE TABLE obats (
    id_obat INT AUTO_INCREMENT PRIMARY KEY,
    kode_obat VARCHAR(20) UNIQUE NOT NULL,
    nama_obat VARCHAR(100) NOT NULL,
    satuan VARCHAR(20) NOT NULL,
    harga_jual DECIMAL(12,2) NOT NULL,
    stok_min INT DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Stock Batch & Tanggal Kadaluarsa
CREATE TABLE stock_batches (
    id_batch INT AUTO_INCREMENT PRIMARY KEY,
    id_obat INT NOT NULL,
    no_batch VARCHAR(50) NOT NULL,
    jumlah_stok INT NOT NULL,
    tgl_kadaluarsa DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_obat) REFERENCES obats(id_obat) ON DELETE CASCADE
);

-- Tabel Rekam Medis
CREATE TABLE rekam_medis (
    id_rm INT AUTO_INCREMENT PRIMARY KEY,
    id_pasien INT NOT NULL,
    id_dokter INT NOT NULL,
    tgl_periksa DATETIME DEFAULT CURRENT_TIMESTAMP,
    keluhan TEXT NOT NULL,
    diagnosis TEXT NOT NULL,
    status_pembayaran ENUM('pending', 'lunas') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pasien) REFERENCES pasiens(id_pasien),
    FOREIGN KEY (id_dokter) REFERENCES users(id_user)
);

-- Tabel Detail Resep (Terhubung ke Stock Batch tertentu)
CREATE TABLE resep_details (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_rm INT NOT NULL,
    id_batch INT NOT NULL,
    jumlah INT NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    dosis VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_rm) REFERENCES rekam_medis(id_rm) ON DELETE CASCADE,
    FOREIGN KEY (id_batch) REFERENCES stock_batches(id_batch)
);
```

---

## 5. Logika Algoritma FIFO Stok Obat (Backend Logic)

Berikut adalah prinsip kerja algoritma **First In, First Out (FIFO)** yang diterapkan saat pemrosesan resep obat di sisi server:

1. Saat dokter memasukkan resep, sistem membaca `id_obat` dan `jumlah` yang diminta.
2. Query backend mencari daftar batch obat di tabel `stock_batches` dengan kriteria:
   * `id_obat` cocok.
   * `jumlah_stok > 0`.
   * `tgl_kadaluarsa >= HARI_INI` (belum kedaluarsa).
   * Diurutkan dari tanggal kadaluarsa terdekat (`ORDER BY tgl_kadaluarsa ASC`).
3. Sistem mengurangi stok batch secara berurutan hingga total kebutuhan resep terpenuhi. Jika satu batch habis dan masih kurang, sistem otomatis mengambil dari batch berikutnya.

---

## 6. Perancangan Antarmuka (Figma UI/UX)

Rancang 5 *Frame* utama di Figma untuk merepresentasikan alur aplikasi website klinik:
1. **Frame 1 (Dashboard & Alert):** Menampilkan ringkasan statistik harian serta *Alert Box* merah untuk obat yang mendekati masa kadaluarsa (< 30 hari).
2. **Frame 2 (Front Office / Pendaftaran):** Form input data pasien baru & tabel daftar antrean poli.
3. **Frame 3 (Ruang Periksa Dokter):** Panel riwayat rekam medis, input diagnosis, dan form resep obat.
4. **Frame 4 (Inventaris Apotek):** Tabel master obat, rincian nomor *batch*, jumlah stok, tanggal ED, dan form restock.
5. **Frame 5 (Kasir & Pembayaran):** Kalkulasi total biaya tindakan + resep obat, serta tombol cetak nota pembayaran.

---

## 7. Struktur Folder Proyek (VS Code)

Susunan direktori proyek standar MVC pada Visual Studio Code:

```text
klinik-app/
├── database/
│   └── schema.sql              # Skrip DDL Database MySQL
├── app/
│   ├── config/
│   │   └── database.php        # Koneksi Database
│   ├── controllers/
│   │   ├── PasienController.php
│   │   ├── DokterController.php
│   │   ├── ApotekController.php  # Logika FIFO Stock Batch
│   │   └── KasirController.php
│   └── models/
│       ├── Pasien.php
│       ├── Obat.php
│       └── Transaksi.php
├── public/
│   ├── css/                    # Styling (Bootstrap / Tailwind)
│   └── js/                     # Custom Script
├── views/
│   ├── layouts/                # Header & Footer Layout
│   ├── dashboard/              # Halaman Utama & Alert ED
│   ├── pasien/                 # Modul Pendaftaran
│   ├── dokter/                 # Modul Rekam Medis
│   ├── apotek/                 # Modul Inventaris Batch
│   └── kasir/                  # Modul Pembayaran
├── konsep_sistem_klinik_lengkap.md
└── README.md
```

---

## 8. Panduan Git Commit & Push ke GitHub

Setiap kali Anda selesai menulis atau memperbarui kode program pada proyek ini, lakukan pencatatan versi menggunakan Git dengan langkah-langkah terminal berikut:

```bash
# 1. Periksa status perubahan file
git status

# 2. Menambahkan seluruh file yang berubah ke staging area
git add .

# 3. Melakukan commit dengan pesan yang deskriptif
git commit -m "feat: implementasi modul rekam medis dan logika FIFO stock batch"

# 4. Mengirim perubahan ke repository remote GitHub
git push origin main
```

---

## 9. Kesimpulan
Dokumen komprehensif ini merangkum seluruh aspek perancangan sistem informasi klinik—mulai dari analisis kebutuhan, perancangan basis data relasional, logika backend stok berbasis FIFO, standar desain UI/UX, hingga manajemen versi kode menggunakan Git. Dokumen ini sangat siap digunakan sebagai panduan teknis dan laporan dalam menghadapi Uji Kompetensi Keahlian (UKK) / Penilaian Industri.