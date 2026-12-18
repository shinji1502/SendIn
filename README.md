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

- **Portal Pembeli:** katalog produk UMKM, hitung ongkir otomatis (jarak & berat), auto-assign kurir online terdekat saat checkout, ubah alamat atau batalkan pesanan selama status masih `menunggu`, serta pelacakan resi dan foto bukti terima.
- **Portal Kurir:** toggle online/offline, daftar tugas pengantaran, peta rute pengantaran (Leaflet + OpenStreetMap), dan unggah foto bukti serah terima (JPG/PNG/WEBP, maks 5 MB).
- **Portal Admin UMKM:** ringkasan KPI pengiriman, pantau pesanan & audit foto bukti terima, kelola kurir dan parameter tarif (lengkap dengan simulator), serta kelola produk katalog.

## Struktur Folder

- `webserver/` — Dockerfile, `docker-compose.yml`, dan source code web PHP di `webserver/html/`
  - `api.php` — endpoint JSON & upload foto bukti terima
  - `config/database.php` — koneksi MariaDB via PDO
  - `includes/sendin-repo.php` — fungsi query database & transaksi
  - `database/sendin_web.sql` — skema tabel dan data awal (seed)
  - `uploads/pod/` — penyimpanan foto bukti terima
- `mariadb/` — konfigurasi container database MariaDB (`dbserver`)
- `nagios/` — konfigurasi monitoring Nagios Core
- `docs/erd/` — dokumentasi ERD
- `modul-tarif/` — modul perhitungan tarif

## Cara Menjalankan di Lokal

1. **Buat jaringan Docker** (cukup sekali saja):
   ```bash
   docker network create BizByte
   ```

2. **Siapkan file `.env`** di masing-masing folder layanan sesuai `.env.example` (file `.env` tidak di-commit ke repository).

3. **Jalankan container database & webserver:**
   ```bash
   cd mariadb && docker compose up -d
   cd ../webserver && docker compose up -d --build
   ```

4. **Import skema dan data awal ke MariaDB:**
   ```bash
   docker exec -i dbserver sh -c 'mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' < webserver/html/database/sendin_web.sql
   ```

5. **Pastikan folder upload bisa ditulis webserver** (kalau di Linux/WSL):
   ```bash
   chmod -R 777 webserver/html/uploads
   ```

6. **Buka di browser:**
   `http://localhost:8080`

## Akun Demo

Semua akun demo menggunakan password: `demo123`

| Role | Email |
| --- | --- |
| Pembeli | `rina.wijaya@email.com` |
| Kurir | `budi.kurir@sendin.id` |
| Admin UMKM | `admin@sendin.id` |

## Teknologi

- Frontend: HTML5, CSS3, Vanilla JavaScript, Leaflet + OSRM (peta rute)
- Backend: PHP 8.2 (`pdo_mysql`, prepared statements)
- Database: MariaDB 12.3
- Infrastruktur: Docker Compose (Apache, MariaDB, Nagios Core)