# Spesifikasi Arsitektur & Konsep Sistem Informasi Klinik Pratama "Sehat Bersama" (Web-Only)

Dokumen ini berisi analisis sistem komprehensif, mind mapping, matriks hak akses, perancangan database MySQL (DDL Schema), diagram alur status antrean, serta alur koding algoritma FEFO (*First Expired, First Out*) untuk Uji Kompetensi Keahlian (UKK) RPL 2026/2027 — Soal 1 Varian A (Klinik).

> **Catatan Arsitektur:** Sistem dibangun **100% Berbasis Web (Full Web Stack)** menggunakan Laravel 11, Tailwind CSS, VS Code, dan MySQL. Seluruh fitur Admin, Petugas, Dokter, hingga Portal Mandiri Pasien diakses melalui antarmuka web desktop dan responsive web browser.

---

## 1. Analisis Sistem

### A. Analisis Masalah (Gaps & Pain Points)
* **Risiko Obat Kadaluarsa (*Expired Date*):** Pengelolaan stok obat tanpa pencatatan berbasis *batch* menyebabkan obat yang mendekati masa kadaluarsa sering terlewat, berisiko terbuang atau terminum pasien.
* **Pencatatan Rekam Medis Tercecer:** Rekam medis berbasis kertas rentan rusak, hilang, atau menyebabkan pasien terdaftar dua kali dengan nomor berkas berbeda.
* **Konflik Nomor Antrean:** Pencatatan antrean manual di secarik kertas menyebabkan bentrokan nomor antara Poli Umum dan Poli Gigi.

### B. Analisis Kelayakan Sistem (*Feasibility Analysis*)
* **Kelayakan Teknis:** Dibangun menggunakan Laravel Framework (PHP 8.2+), Tailwind CSS via Vite, dan database MySQL 8.0, terintegrasi dengan REST API Pusat Farmasi.
* **Kelayakan Operasional:** Antarmuka dirancang berbasis peran pengguna (*Role-Based Access Control*) untuk Admin, Petugas, Dokter, dan Por
 Pasien Responsive.
* **Kelayakan Ekonomi:** Menghemat biaya cetak kertas (*paperless*) dan mencegah kerugian akibat obat kadaluarsa.

---

## 2. Mind Mapping Sistem

```text
[SISTEM INFORMASI MANAJEMEN KLINIK SEHAT BERSAMA]
├── 1. Modul Manajemen Pengguna (Admin)
│   ├── Kelola Akun Petugas & Dokter (Umum & Gigi)
│   └── Reset Password & Menonaktifkan Akun Staf
│
├── 2. Modul Pendaftaran & Antrean (Petugas & Portal Pasien Web)
│   ├── Registrasi Pasien (Auto No. RM: RM-000001, Validasi NIK 16 Digit)
│   ├── Antrean Berbasis Poli (Format U-001 Umum, G-001 Gigi)
│   ├── Pilihan Jenis Pasien (Umum / BPJS)
│   └── Validasi Max 1 Antrean Aktif per Pasien per Hari
│
├── 3. Modul Rekam Medis & Dokter (Dokter Poli)
│   ├── Antrean Khusus Poli Dokter Terkait
│   ├── Anamnesis, Keluhan, Diagnosis Penyakit
│   └── Input Resep Obat (Multi Obat & Izinkan Resep Stok Kurang)
│
├── 4. Modul Apotek & Stok Batch FEFO (Petugas)
│   ├── Master Data Obat & Integrasi API Pusat Farmasi
│   ├── Input Stok Masuk per Batch (No. Batch, Jumlah, Tanggal ED)
│   ├── Penyerahan Obat Berbasis FEFO (First Expired, First Out)
│   └── Penanganan Otomatis Obat Status "Beli di Luar"
│
└── 5. Modul Kasir, Struk & Laporan (Dokter & Petugas)
    ├── Perhitungan Biaya (Konsultasi Umum Rp50rb/Gigi Rp100rb, BPJS Rp0)
    ├── Struk Pembayaran Permanen (Snapshot Harga Saat Penyerahan)
    └── Laporan Keuangan, Kunjungan, & Stok (Eksklusif Dokter)
```

---

## 3. Perancangan Database MySQL (DDL Schema)

Berikut adalah DDL SQL lengkap dengan *constraint* relasional untuk mendukung seluruh aturan bisnis klinik:

```sql
CREATE DATABASE IF NOT EXISTS db_klinik_ukk;
USE db_klinik_ukk;

-- 1. Tabel Users (Staf Klinik: Admin, Petugas, Dokter)
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    role ENUM('admin', 'petugas', 'dokter') NOT NULL,
    poli ENUM('umum', 'gigi') NULL, -- Ditentukan Admin jika role = 'dokter'
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Tabel Pasien (Portal Pasien Web Responsive)
CREATE TABLE pasiens (
    id_pasien INT AUTO_INCREMENT PRIMARY KEY,
    no_rm VARCHAR(20) UNIQUE NOT NULL, -- Format RM-000001
    nik VARCHAR(16) UNIQUE NOT NULL,   -- Validasi 16 digit angka
    nama_pasien VARCHAR(100) NOT NULL,
    tanggal_lahir DATE NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    alamat TEXT NOT NULL,
    no_hp VARCHAR(15),
    password VARCHAR(255) NOT NULL,    -- Min 8 karakter
    must_change_password BOOLEAN DEFAULT TRUE, -- Mandatory ganti pass saat login 1
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 3. Tabel Master Obat
CREATE TABLE obats (
    id_obat INT AUTO_INCREMENT PRIMARY KEY,
    kode_obat VARCHAR(20) UNIQUE NOT NULL,
    nama_obat VARCHAR(100) NOT NULL,
    satuan VARCHAR(20) NOT NULL,       -- Strip, Botol, Tablet, Tube
    harga_jual DECIMAL(12,2) DEFAULT 0.00, -- Diisi manual / dari API Pusat Farmasi
    stok_min INT DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 4. Tabel Stock Batches (Penerapan Metode FEFO)
CREATE TABLE stock_batches (
    id_batch INT AUTO_INCREMENT PRIMARY KEY,
    id_obat INT NOT NULL,
    no_batch VARCHAR(50) UNIQUE NOT NULL,
    jumlah_stok INT NOT NULL CHECK (jumlah_stok >= 0),
    tgl_kadaluarsa DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_obat) REFERENCES obats(id_obat) ON DELETE CASCADE
);

-- 5. Tabel Kunjungan / Antrean Pasien
CREATE TABLE kunjungans (
    id_kunjungan INT AUTO_INCREMENT PRIMARY KEY,
    no_antrian VARCHAR(10) NOT NULL, -- Format U-001 (Umum) / G-001 (Gigi)
    id_pasien INT NOT NULL,
    id_dokter INT NULL,
    poli ENUM('umum', 'gigi') NOT NULL,
    jenis_pasien ENUM('umum', 'bpjs') NOT NULL,
    tgl_kunjungan DATE NOT NULL,
    status ENUM('menunggu', 'diperiksa', 'menunggu_obat', 'selesai', 'batal') DEFAULT 'menunggu',
    biaya_konsultasi DECIMAL(12,2) DEFAULT 0.00,
    total_biaya_obat DECIMAL(12,2) DEFAULT 0.00,
    grand_total DECIMAL(12,2) DEFAULT 0.00,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_pasien) REFERENCES pasiens(id_pasien),
    FOREIGN KEY (id_dokter) REFERENCES users(id_user)
);

-- 6. Tabel Rekam Medis (Input Dokter)
CREATE TABLE rekam_medis (
    id_rm INT AUTO_INCREMENT PRIMARY KEY,
    id_kunjungan INT UNIQUE NOT NULL,
    id_pasien INT NOT NULL,
    id_dokter INT NOT NULL,
    keluhan TEXT NOT NULL,
    diagnosis TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_kunjungan) REFERENCES kunjungans(id_kunjungan) ON DELETE CASCADE,
    FOREIGN KEY (id_pasien) REFERENCES pasiens(id_pasien),
    FOREIGN KEY (id_dokter) REFERENCES users(id_user)
);

-- 7. Tabel Resep Dokter & Penyerahan Obat (Snapshot Harga & Beli di Luar)
CREATE TABLE resep_details (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_rm INT NOT NULL,
    id_obat INT NOT NULL,
    jumlah_diminta INT NOT NULL,
    jumlah_diserahkan INT DEFAULT 0,
    harga_satuan DECIMAL(12,2) DEFAULT 0.00, -- Snapshot harga saat penyerahan
    subtotal DECIMAL(12,2) DEFAULT 0.00,
    dosis VARCHAR(50) NOT NULL,
    status_penyerahan ENUM('diserahkan', 'beli_di_luar') DEFAULT 'diserahkan',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_rm) REFERENCES rekam_medis(id_rm) ON DELETE CASCADE,
    FOREIGN KEY (id_obat) REFERENCES obats(id_obat)
);

-- 8. Tabel Log Alokasi Batch Obat (Tracking Batch mana saja yang terpotong)
CREATE TABLE resep_batch_allocations (
    id_allocation INT AUTO_INCREMENT PRIMARY KEY,
    id_detail INT NOT NULL,
    id_batch INT NOT NULL,
    jumlah_diambil INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_detail) REFERENCES resep_details(id_detail) ON DELETE CASCADE,
    FOREIGN KEY (id_batch) REFERENCES stock_batches(id_batch)
);
```

---

## 4. Diagram Alur Status Kunjungan Pasien (State Transition Diagram)

```text
       +-----------------------------------------------------------+
       |                     [ PASIEN DATANG ]                     |
       +-----------------------------------------------------------+
                                     |
             (Didaftarkan Petugas / Mandiri via Web Pasien)
                                     v
       +-----------------------------------------------------------+
       |               Status: MENUNGGU (U-001/G-001)              |
       +-----------------------------------------------------------+
                                  /     \
                                 /       \ (Dibatalkan Petugas)
 (Dipanggil Dokter Poli)        /         v
                               v       +---------------------------+
       +-------------------------------+   Status: BATAL (Final)   |
       |     Status: DIPERIKSA         +---------------------------+
       +-------------------------------+
                               |
               (Dokter Input Diagnosis & Resep)
                               v
       +-----------------------------------------------------------+
       |               Status: MENUNGGU OBAT                       |
       +-----------------------------------------------------------+
                               |
             (Petugas Apotek Eksekusi FEFO & Penyerahan)
                               v
       +-----------------------------------------------------------+
       |               Status: SELESAI (Struk Terbit)              |
       +-----------------------------------------------------------+
```

---

## 5. Algoritma FEFO (First Expired, First Out) Stok Obat

```php
// Logika Eksekusi FEFO pada ApotekController / ObatService
public function prosesPenyerahanObat($id_rm) {
    $resepItems = ResepDetail::where('id_rm', $id_rm)->get();
    
    DB::transaction(function () use ($resepItems) {
        foreach ($resepItems as $item) {
            $id_obat = $item->id_obat;
            $jumlah_diminta = $item->jumlah_diminta;
            
            // 1. Ambil seluruh batch aktif yang belum kedaluwarsa, urutkan ED terdekat (FEFO)
            $batches = StockBatch::where('id_obat', $id_obat)
                ->where('jumlah_stok', '>', 0)
                ->where('tgl_kadaluarsa', '>=', now()->toDateString())
                ->orderBy('tgl_kadaluarsa', 'ASC')
                ->get();
                
            $totalStokTersedia = $batches->sum('jumlah_stok');
            $hargaObat = Obat::find($id_obat)->harga_jual;

            // 2. Cek apakah stok cukup DAN harga jual sudah terisi (> 0)
            if ($totalStokTersedia < $jumlah_diminta || $hargaObat <= 0) {
                // Tandai BELI DI LUAR (Stok TIDAK berkurang)
                $item->update([
                    'jumlah_diserahkan' => 0,
                    'harga_satuan' => 0,
                    'subtotal' => 0,
                    'status_penyerahan' => 'beli_di_luar'
                ]);
            } else {
                // Stok CUKUP -> Potong Stok berdasarkan FEFO
                $sisaKebutuhan = $jumlah_diminta;

                foreach ($batches as $batch) {
                    if ($sisaKebutuhan <= 0) break;

                    $diambil = min($batch->jumlah_stok, $sisaKebutuhan);
                    
                    // Potong stok batch
                    $batch->decrement('jumlah_stok', $diambil);
                    
                    // Catat alokasi batch
                    ResepBatchAllocation::create([
                        'id_detail' => $item->id_detail,
                        'id_batch' => $batch->id_batch,
                        'jumlah_diambil' => $diambil
                    ]);

                    $sisaKebutuhan -= $diambil;
                }

                // Update detail resep (Snapshot harga)
                $item->update([
                    'jumlah_diserahkan' => $jumlah_diminta,
                    'harga_satuan' => $hargaObat,
                    'subtotal' => $hargaObat * $jumlah_diminta,
                    'status_penyerahan' => 'diserahkan'
                ]);
            }
        }
    });
}
```