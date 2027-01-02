# SendIn — BizByte

Aplikasi web pengiriman lokal untuk produk UMKM berbasis HTML5, CSS3, JavaScript, PHP 8.2 (PDO), dan MariaDB yang dijalankan di atas Docker.

## Anggota Kelompok (BizByte)

| NIM | Nama |
| --- | --- |
| 25523219 | Hideaki Hayyi Shinji |
| 25523279 | Purnama Annisa |
| 25523083 | Afifah Nur Aini |
| 25523129 | Orlando Ryan Sadewa |

## Fitur Utama

- **Portal Pembeli (`index.html`, `login.html`, `produk.html`, `pesanan.html`, `lacak.html`):** katalog produk UMKM (filter kategori & pencarian), hitung ongkir otomatis (jarak & berat), auto-assign kurir online terdekat saat checkout, ubah alamat atau batalkan pesanan selama status masih `menunggu`, serta pelacakan resi dan foto bukti terima.
- **Portal Kurir (`kurir/index.html`, `kurir/rute.html`, `kurir/bukti.html`):** toggle online/offline, daftar tugas pengantaran, peta rute pengantaran (Leaflet + OpenStreetMap), pelaporan pengiriman gagal, dan unggah foto bukti serah terima (JPG/PNG/WEBP, maks 5 MB).
- **Portal Admin UMKM (`admin/index.html`, `admin/pantau.html`, `admin/kurir-tarif.html`, `admin/produk.html`, `admin/akun.html`):** ringkasan KPI SLA, pantau pesanan & audit foto bukti terima, kelola kurir dan parameter tarif (dengan simulator), kelola produk katalog + upload foto produk, serta moderasi akun (ubah peran & hapus akun).

## Struktur Folder

- `webserver/` — Dockerfile, `docker-compose.yml`, dan source code aplikasi web di `webserver/html/`
  - 13 halaman tampilan `.html` murni (tanpa PHP di sisi tampilan):
    - Pembeli: `index.html`, `login.html`, `produk.html`, `pesanan.html`, `lacak.html`
    - Kurir: `kurir/index.html`, `kurir/rute.html`, `kurir/bukti.html`
    - Admin: `admin/index.html`, `admin/pantau.html`, `admin/kurir-tarif.html`, `admin/produk.html`, `admin/akun.html`
  - `assets/css/` (`tokens.css`, `style.css`, `kurir.css`, `admin.css`) & `assets/js/` (`store.js`, `layout.js`, `map.js`, `app.js`)
  - `api.php` — endpoint JSON (autentikasi, transaksi, moderasi akun, upload foto bukti terima & foto produk)
  - `cek-db.php` — halaman uji koneksi ke MariaDB
  - `config/database.php` — koneksi MariaDB via PDO
  - `includes/sendin-repo.php` — fungsi query database & transaksi
  - `database/sendin_web.sql` — skema tabel dan data awal (seed)
  - `uploads/pod/` — penyimpanan foto bukti terima (POD)
  - `uploads/produk/` — penyimpanan foto produk hasil upload dari Portal Admin
- `mariadb/` — konfigurasi container database MariaDB (`dbserver`, file compose: `docker-compose.db.yml`)
- `nagios/` — konfigurasi monitoring Nagios Core
- `storage/` — konfigurasi Garage S3 (infrastruktur terpisah, belum dihubungkan ke aplikasi web)
- `backup/` — skrip/konfigurasi backup terpisah
- `docs/erd/` — dokumentasi ERD proyek

> **Catatan:** `docs/erd/` disimpan sebagai dokumentasi perancangan basis data. Web utama berjalan lewat 13 halaman `.html` murni yang terhubung ke `webserver/html/api.php` dan skema `webserver/html/database/sendin_web.sql`.

## Prasyarat

- **Docker Desktop** (Windows/macOS) atau **Docker Engine + Docker Compose** (Linux) dalam keadaan berjalan.
- Terminal (PowerShell, CMD, Git Bash, WSL, atau terminal Linux/macOS) yang diarahkan ke folder utama proyek (`SendIn/`).

## Cara Menjalankan di Lokal

### 1. Buat jaringan Docker (cukup sekali saja)
```bash
docker network create BizByte
```
> *Jika muncul pesan `already exists`, lewati langkah ini dan lanjut ke langkah 2.*

### 2. Siapkan file `.env`
Salin `.env.example` menjadi `.env` di folder `mariadb/` dan `webserver/` (file `.env` tidak di-commit ke repository):

- **Linux / macOS / Git Bash / WSL:**
  ```bash
  cp mariadb/.env.example mariadb/.env
  cp webserver/.env.example webserver/.env
  ```
- **Windows PowerShell:**
  ```powershell
  Copy-Item mariadb\.env.example mariadb\.env
  Copy-Item webserver\.env.example webserver\.env
  ```

Buka kedua file `.env` tersebut dan sesuaikan nilainya. **Penting:** nilai `DB_PASSWORD` di `webserver/.env` harus **sama persis** dengan `MARIADB_PASSWORD` di `mariadb/.env`.

Contoh `mariadb/.env`:
```env
MARIADB_ROOT_PASSWORD=password_root_kamu
MARIADB_DATABASE=appdb
MARIADB_USER=appuser
MARIADB_PASSWORD=password_user_kamu
```

Contoh `webserver/.env`:
```env
DB_PASSWORD=password_user_kamu
```

### 3. Jalankan container database & webserver
Perhatikan bahwa file compose di folder `mariadb` bernama `docker-compose.db.yml`, sehingga wajib menggunakan opsi `-f`.

```bash
cd mariadb
docker compose -f docker-compose.db.yml up -d

cd ../webserver
docker compose up -d --build

cd ..
```
Tunggu sekitar 10–15 detik agar MariaDB selesai inisialisasi, lalu cek status dengan `docker ps` dan pastikan `dbserver` dan `webserver` berstatus **Up**.

### 4. Import skema dan data awal ke MariaDB
Jalankan dari folder utama proyek (`SendIn/`):

- **Linux / macOS / Git Bash / WSL:**
  ```bash
  docker exec -i dbserver sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < webserver/html/database/sendin_web.sql
  ```
- **Windows PowerShell:**
  ```powershell
  Get-Content webserver\html\database\sendin_web.sql | docker exec -i dbserver sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"'
  ```
> *Jika tidak ada pesan error yang muncul, proses import berhasil.*

### 5. Pastikan folder upload bisa ditulis webserver (khusus Linux / WSL / macOS)
```bash
chmod -R 777 webserver/html/uploads
```

### 6. Verifikasi & buka di browser
1. Uji koneksi database: `http://localhost:8080/cek-db.php` (pastikan muncul **Koneksi ke database BERHASIL**).
2. Buka aplikasi utama: `http://localhost:8080`

## Akun Demo

Semua akun demo menggunakan password: `demo123`

| Role | Email |
| --- | --- |
| Pembeli | `rina.wijaya@email.com` |
| Kurir | `budi.kurir@sendin.id` |
| Admin UMKM | `admin@sendin.id` |

## Troubleshooting Singkat

- **`Conflict. The container name "/webserver" is already in use`:** hapus container lama dengan `docker rm -f webserver`, lalu jalankan ulang `docker compose up -d` di folder `webserver/`.
- **`Access denied for user 'appuser'` saat import:** pastikan password di `mariadb/.env` dan `webserver/.env` sudah benar. Jika `.env` baru diubah setelah container pernah jalan, reset volume database di folder `mariadb/` dengan:
  ```bash
  docker compose -f docker-compose.db.yml down -v
  docker compose -f docker-compose.db.yml up -d
  ```
- **`getaddrinfo for dbserver failed`:** pastikan container `dbserver` berjalan dan keduanya terhubung ke jaringan `BizByte` (`docker network connect BizByte dbserver` & `docker network connect BizByte webserver`).

## Teknologi

- Frontend: HTML5 murni (13 halaman `.html`), CSS3 murni, Vanilla JavaScript, Leaflet + OpenStreetMap (peta rute)
- Backend: PHP 8.2 JSON API (`api.php`, `pdo_mysql`, prepared statements)
- Database: MariaDB 12.3
- Infrastruktur: Docker Compose (Apache, MariaDB, Nagios Core)
