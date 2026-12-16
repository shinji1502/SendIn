<?php
declare(strict_types=1);

function tarif_semua(PDO $pdo): array
{
    return $pdo->query("SELECT id_tarif, jarak_min_km, jarak_max_km, tarif_per_km, tarif_per_kg FROM tarif ORDER BY id_tarif")->fetchAll();
}

function tarif_cari(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare("SELECT id_tarif, jarak_min_km, jarak_max_km, tarif_per_km, tarif_per_kg FROM tarif WHERE id_tarif = :id");
    $st->execute([":id" => $id]);
    return $st->fetch() ?: null;
}

function tarif_tambah(PDO $pdo, float $min, float $max, float $perKm, float $perKg): int
{
    $st = $pdo->prepare(
        "INSERT INTO tarif (jarak_min_km, jarak_max_km, tarif_per_km, tarif_per_kg) 
         VALUES (:min, :max, :per_km, :per_kg)"
    );
    $st->execute([
        ":min"    => $min,
        ":max"    => $max,
        ":per_km" => $perKm,
        ":per_kg" => $perKg
    ]);
    return (int) $pdo->lastInsertId();
}

function tarif_ubah(PDO $pdo, int $id, float $min, float $max, float $perKm, float $perKg): void
{
    $st = $pdo->prepare(
        "UPDATE tarif 
         SET jarak_min_km = :min, jarak_max_km = :max, tarif_per_km = :per_km, tarif_per_kg = :per_kg 
         WHERE id_tarif = :id"
    );
    $st->execute([
        ":min"    => $min,
        ":max"    => $max,
        ":per_km" => $perKm,
        ":per_kg" => $perKg,
        ":id"     => $id
    ]);
}

function tarif_hapus(PDO $pdo, int $id): int
{
    $st = $pdo->prepare("DELETE FROM tarif WHERE id_tarif = :id");
    $st->execute([":id" => $id]);
    return $st->rowCount();
}