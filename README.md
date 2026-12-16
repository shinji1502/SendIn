# Proyek Akhir SJK - BizByte

Topologi: dbserver (MariaDB), webserver (Apache + PHP), nagios_container (Nagios Core)

## Anggota Kelompok
| NIM | Nama | Tugas |
|-----|------|-------|
| 25523219 | Hideaki Hayyi Shinji | Ketua, Server MariaDB, Webserver & Nagios |
| 25523279 | Purnama Annisa | Server MariaDB, Webserver & Nagios |
| 25523083 | Afifah Nur Aini | Server MariaDB, Webserver & Nagios |
| 25523129 | Orlando Ryan Sadewa | Sesuai pembagian tugas proyek |

## Cara Menjalankan
1. Buat jaringan Docker: docker network create BizByte
2. Salin file .env.example menjadi .env di folder mariadb dan webserver lalu sesuaikan nilainya.
3. Jalankan container berurutan: mariadb, webserver, lalu nagios.

# Proyek PABW - BiyByte

# Dokumentasi REST API — Modul Tarif (`sendin_db`)

Endpoint ini digunakan untuk mengelola data tarif pengiriman berdasarkan rentang jarak (km) dan berat (kg) pada database `sendin_db`.

## 1. Base URL & Autentikasi
- **Base URL:** `http://localhost/p26/api/tarif.php`
- **Autentikasi:** Wajib menyertakan header `Authorization: Bearer <TOKEN>` pada setiap permintaan.
- **Hak Akses Token (diatur di `.env`):**
  - `API_TOKEN_BACA`: Hanya diizinkan mengakses metode `GET`.
  - `API_TOKEN_ADMIN`: Diizinkan mengakses seluruh metode (`GET`, `POST`, `PUT`, `DELETE`).
- **Header Tambahan (khusus `POST` dan `PUT`):**
  - `Content-Type: application/json`

---

## 2. Daftar Endpoint & Contoh Penggunaan

### A. Ambil Semua Data Tarif
- **Metode & URL:** `GET /api/tarif.php`
- **Peran Token:** `baca` atau `admin`
- **Respons Sukses (`200 OK`):**
```json
{
    "data": [
        {
            "id_tarif": 1,
            "jarak_min_km": "0.00",
            "jarak_max_km": "3.00",
            "tarif_per_km": "2500.00",
            "tarif_per_kg": "1000.00"
        }
    ]
}
```

### B. Ambil Satu Data Tarif berdasarkan ID
- **Metode & URL:** `GET /api/tarif.php?id=1`
- **Peran Token:** `baca` atau `admin`
- **Respons Sukses (`200 OK`):**
```json
{
    "data": {
        "id_tarif": 1,
        "jarak_min_km": "0.00",
        "jarak_max_km": "3.00",
        "tarif_per_km": "2500.00",
        "tarif_per_kg": "1000.00"
    }
}
```

### C. Tambah Data Tarif Baru
- **Metode & URL:** `POST /api/tarif.php`
- **Peran Token:** `admin`
- **Header:** `Content-Type: application/json`
- **Body Permintaan (JSON):**
```json
{
    "jarak_min_km": 25.01,
    "jarak_max_km": 40.00,
    "tarif_per_km": 1500,
    "tarif_per_kg": 1800
}
```
- **Respons Sukses (`201 Created`):**
```json
{
    "data": {
        "id_tarif": 6,
        "jarak_min_km": "25.01",
        "jarak_max_km": "40.00",
        "tarif_per_km": "1500.00",
        "tarif_per_kg": "1800.00"
    }
}
```

### D. Ubah Data Tarif
- **Metode & URL:** `PUT /api/tarif.php?id=6`
- **Peran Token:** `admin`
- **Header:** `Content-Type: application/json`
- **Body Permintaan (JSON):**
```json
{
    "jarak_min_km": 25.01,
    "jarak_max_km": 40.00,
    "tarif_per_km": 1600,
    "tarif_per_kg": 1800
}
```
- **Respons Sukses (`200 OK`):**
```json
{
    "data": {
        "id_tarif": 6,
        "jarak_min_km": "25.01",
        "jarak_max_km": "40.00",
        "tarif_per_km": "1600.00",
        "tarif_per_kg": "1800.00"
    }
}
```

### E. Hapus Data Tarif
- **Metode & URL:** `DELETE /api/tarif.php?id=6`
- **Peran Token:** `admin`
- **Respons Sukses (`200 OK`):**
```json
{
    "pesan": "Data dihapus"
}
```

---

## 3. Aturan Validasi Input (`POST` & `PUT`)
1. `jarak_min_km`: Wajib diisi, berupa angka (`numeric`), dan bernilai `>= 0`.
2. `jarak_max_km`: Wajib diisi, berupa angka (`numeric`), bernilai `> 0`, dan harus lebih besar dari `jarak_min_km` (`jarak_max_km > jarak_min_km`).
3. `tarif_per_km`: Wajib diisi, berupa angka (`numeric`), dan bernilai `>= 0`.
4. `tarif_per_kg`: Wajib diisi, berupa angka (`numeric`), dan bernilai `>= 0`.

---

## 4. Daftar Kode Status HTTP
- `200 OK` — Permintaan `GET`, `PUT`, atau `DELETE` berhasil diproses.
- `201 Created` — Data tarif baru berhasil ditambahkan melalui `POST`.
- `400 Bad Request` — Parameter `id` bukan bilangan bulat positif, `id` kosong pada `PUT`/`DELETE`, atau format JSON rusak.
- `401 Unauthorized` — Token Bearer tidak disertakan atau tidak valid.
- `403 Forbidden` — Token berperan `baca` mencoba mengakses metode `POST`, `PUT`, atau `DELETE`.
- `404 Not Found` — Data dengan `id` tersebut tidak ditemukan.
- `405 Method Not Allowed` — Metode HTTP selain `GET`, `POST`, `PUT`, dan `DELETE`.
- `415 Unsupported Media Type` — Header `Content-Type` pada `POST`/`PUT` bukan `application/json`.
- `422 Unprocessable Entity` — Validasi data input gagal (rincian kesalahan dikembalikan pada kunci `"rinci"`).
- `500 Internal Server Error` — Terjadi galat internal pada server atau koneksi database.
