# Proyek Akhir SJK - BizByte

Topologi: dbserver (MariaDB), webserver (Apache + PHP), nagios_container (Nagios Core)

## Anggota Kelompok
| NIM | Nama | Tugas |
|-----|------|-------|
| 25523219 | Hideaki Hayyi Shinji | Ketua, Server MariaDB, Webserver & Nagios |
| 25523279 | Purnama Annisa | Server MariaDB, Webserver & Nagios |
| 25523083 | Afifah Nur Aini | Server MariaDB, Webserver & Nagios |

## Cara Menjalankan
1. Buat jaringan Docker: docker network create BizByte
2. Salin file .env.example menjadi .env di folder mariadb dan webserver lalu sesuaikan nilainya.
3. Jalankan container berurutan: mariadb, webserver, lalu nagios.


# Proyek PABW - BizByte
# Dokumentasi REST API — Modul Tarif (`sendin_db`)

Endpoint ini digunakan untuk mengelola data tarif pengiriman berdasarkan rentang jarak (km) dan berat (kg) pada database `sendin_db`.

## 1. Base URL & Autentikasi
* **Base URL:** `http://localhost/p26/api/tarif.php`
* **Autentikasi:** Wajib menyertakan header `Authorization: Bearer <TOKEN>` pada setiap permintaan.
* **Hak Akses Token (diatur di `.env`):**
  * `API_TOKEN_BACA`: Hanya diizinkan mengakses metode `GET`.
  * `API_TOKEN_ADMIN`: Diizinkan mengakses seluruh metode (`GET`, `POST`, `PUT`, `DELETE`).
* **Header Tambahan (khusus `POST` dan `PUT`):**
  * `Content-Type: application/json`

---

## 2. Daftar Endpoint & Contoh Penggunaan

### A. Ambil Semua Data Tarif
* **Metode & URL:** `GET /api/tarif.php`
* **Peran Token:** `baca` atau `admin`
* **Respons Sukses (`200 OK`):**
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
