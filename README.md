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


