<?php
declare(strict_types=1);

require_once __DIR__ . "/../api_helpers.php";
require_once __DIR__ . "/../db_sendin.php";
require_once __DIR__ . "/../tarif_repo.php";

function isian_tarif(): array
{
    $data = baca_json();
    $min = $data["jarak_min_km"] ?? null;
    $max = $data["jarak_max_km"] ?? null;
    $km  = $data["tarif_per_km"] ?? null;
    $kg  = $data["tarif_per_kg"] ?? null;

    $errors = [];

    if ($min === null || $min === "" || !is_numeric($min) || (float)$min < 0) {
        $errors["jarak_min_km"] = "Jarak minimal wajib diisi dengan angka >= 0.";
    }
    if ($max === null || $max === "" || !is_numeric($max) || (float)$max <= 0) {
        $errors["jarak_max_km"] = "Jarak maksimal wajib diisi dengan angka > 0.";
    } elseif (is_numeric($min) && (float)$max <= (float)$min) {
        $errors["jarak_max_km"] = "Jarak maksimal harus lebih besar dari jarak minimal.";
    }
    if ($km === null || $km === "" || !is_numeric($km) || (float)$km < 0) {
        $errors["tarif_per_km"] = "Tarif per km wajib diisi dengan angka >= 0.";
    }
    if ($kg === null || $kg === "" || !is_numeric($kg) || (float)$kg < 0) {
        $errors["tarif_per_kg"] = "Tarif per kg wajib diisi dengan angka >= 0.";
    }

    if ($errors !== []) {
        kirim_json(["error" => "Validasi gagal", "rinci" => $errors], 422);
    }

    return [
        "jarak_min_km" => (float)$min,
        "jarak_max_km" => (float)$max,
        "tarif_per_km" => (float)$km,
        "tarif_per_kg" => (float)$kg,
    ];
}

$metode = $_SERVER["REQUEST_METHOD"];

// Autentikasi & Otorisasi (mengikuti pola mahasiswa.php)
$peran = peran_dari_token($env);
if ($metode !== "GET" && $peran !== "admin") {
    kirim_json(["error" => "Peran Anda hanya boleh membaca"], 403);
}

$id = null;
if (isset($_GET["id"])) {
    $id = filter_var($_GET["id"], FILTER_VALIDATE_INT);
    if ($id === false || $id <= 0) {
        kirim_json(["error" => "id harus bilangan bulat"], 400);
    }
}

if (($metode === "PUT" || $metode === "DELETE") && $id === null) {
    kirim_json(["error" => "Parameter id wajib diisi"], 400);
}

$tarif = null;
if ($id !== null) {
    $tarif = tarif_cari($pdo_sendin, $id);
    if ($tarif === null) {
        kirim_json(["error" => "Data tidak ditemukan"], 404);
    }
}

switch ($metode) {
    case "GET":
        kirim_json(["data" => $tarif ?? tarif_semua($pdo_sendin)]);

    case "POST":
        $isi = isian_tarif();
        $baru = tarif_tambah(
            $pdo_sendin,
            $isi["jarak_min_km"],
            $isi["jarak_max_km"],
            $isi["tarif_per_km"],
            $isi["tarif_per_kg"]
        );
        header("Location: tarif.php?id=$baru");
        kirim_json(["data" => tarif_cari($pdo_sendin, $baru)], 201);

    case "PUT":
        $isi = isian_tarif();
        tarif_ubah(
            $pdo_sendin,
            $id,
            $isi["jarak_min_km"],
            $isi["jarak_max_km"],
            $isi["tarif_per_km"],
            $isi["tarif_per_kg"]
        );
        kirim_json(["data" => tarif_cari($pdo_sendin, $id)]);

    case "DELETE":
        tarif_hapus($pdo_sendin, $id);
        kirim_json(["pesan" => "Data dihapus"]);

    default:
        header("Allow: GET, POST, PUT, DELETE");
        kirim_json(["error" => "Metode tidak didukung"], 405);
}