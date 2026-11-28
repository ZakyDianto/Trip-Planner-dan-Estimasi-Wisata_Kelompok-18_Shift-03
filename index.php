<?php
// 1. KONSTANTA
define("BIAYA_MAKAN_HARI", 75000); // Estimasi makan per orang per hari
define("DISKON_GRUP", 0.10);       // Diskon 10% jika peserta >= 5 orang

// 2. ARRAY MULTI-DIMENSI 
$data_kota = [
    "Yogyakarta" => [
        "hotel_per_malam" => 250000,
        "wisata" => [
            "Candi Prambanan"    => 50000,
            "HeHa Sky View"      => 25000,
            "Taman Sari"         => 15000,
            "Malioboro (Gratis)" => 0
        ]
    ],
    "Malang & Batu" => [
        "hotel_per_malam" => 300000,
        "wisata" => [
            "Jatim Park 2"              => 140000,
            "Museum Angkut"             => 110000,
            "Gunung Bromo (Jeep Share)" => 250000,
            "Alun-Alun Batu (Gratis)"   => 0
        ]
    ],
    "Semarang" => [
        "hotel_per_malam" => 275000,
        "wisata" => [
            "Lawang Sewu"              => 20000,
            "Dusun Semilir"            => 40000,
            "Klenteng Sam Poo Kong"    => 25000,
            "Kota Lama (Gratis)"       => 0
        ]
    ]
];

$transportasi_list = [
    "Kereta Ekonomi (PP)"   => 180000,
    "Kereta Eksekutif (PP)" => 420000,
    "Travel / Shuttle (PP)" => 260000,
    "Pesawat (PP)"          => 1100000
];

// 3. FUNCTION
function formatRupiah($angka)
{
    return "Rp " . number_format($angka, 0, ',', '.');
}

function hitungTotalTrip($peserta, $hari, $biayaHotel, $biayaTrans, $totalTiketWisata)
{
    $malam = max(1, $hari - 1);
    $jumlahKamar = ceil($peserta / 2); // 1 kamar maksimal 2 orang

    $totalHotel     = $jumlahKamar * $biayaHotel * $malam;
    $totalTransport = $peserta * $biayaTrans;
    $totalMakan     = $peserta * BIAYA_MAKAN_HARI * $hari;
    $totalWisata    = $peserta * $totalTiketWisata;

    $subtotal = $totalHotel + $totalTransport + $totalMakan + $totalWisata;

    // 4. PERCABANGAN 
    $diskon = 0;
    if ($peserta >= 5) {
        $diskon = $subtotal * DISKON_GRUP;
    }

    $grandTotal = $subtotal - $diskon;
    $perOrang   = $grandTotal / $peserta;

    return [
        "kamar"      => $jumlahKamar,
        "malam"      => $malam,
        "subtotal"   => $subtotal,
        "diskon"     => $diskon,
        "grandTotal" => $grandTotal,
        "perOrang"   => $perOrang
    ];
}

// Inisialisasi variabel awal
$nama_ketua = "";
$kota_pilihan = "Yogyakarta";
$transport_pilihan = "Kereta Ekonomi (PP)";
$peserta = 2;
$hari = 2;
$wisata_pilihan = [];
$error = "";
$hasil = null;

// Proses form dikirim
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama_ketua        = trim($_POST["nama_ketua"] ?? "");
    $kota_pilihan      = $_POST["kota"] ?? "Yogyakarta";
    $transport_pilihan = $_POST["transport"] ?? "";
    $peserta           = (int) ($_POST["peserta"] ?? 0);
    $hari              = (int) ($_POST["hari"] ?? 0);
    $wisata_pilihan    = $_POST["wisata"] ?? [];

    // Validasi Input
    if ($nama_ketua === "") {
        $error = "Nama ketua rombongan wajib diisi!";
    } elseif (!isset($data_kota[$kota_pilihan]) || !isset($transportasi_list[$transport_pilihan])) {
        $error = "Pilihan kota atau transportasi tidak valid!";
    } elseif ($peserta < 1 || $peserta > 50) {
        $error = "Jumlah peserta harus antara 1 hingga 50 orang!";
    } elseif ($hari < 1 || $hari > 14) {
        $error = "Durasi perjalanan maksimal 14 hari!";
    } else {
        // 5. PERULANGAN 
        $total_tiket_per_orang = 0;
        $daftar_wisata_valid = [];
        $wisata_kota_ini = $data_kota[$kota_pilihan]["wisata"];

        foreach ($wisata_pilihan as $item) {
            if (array_key_exists($item, $wisata_kota_ini)) {
                $total_tiket_per_orang += $wisata_kota_ini[$item];
                $daftar_wisata_valid[] = $item;
            }
        }

        $rincian = hitungTotalTrip(
            $peserta,
            $hari,
            $data_kota[$kota_pilihan]["hotel_per_malam"],
            $transportasi_list[$transport_pilihan],
            $total_tiket_per_orang
        );

        // Percabangan
        if ($rincian["perOrang"] < 750000) {
            $kategori = "Backpacker Hemat";
        } elseif ($rincian["perOrang"] <= 1500000) {
            $kategori = "Liburan Standar";
        } else {
            $kategori = "Sultan / Eksklusif";
        }

        $hasil = [
            "ketua"     => $nama_ketua,
            "kota"      => $kota_pilihan,
            "transport" => $transport_pilihan,
            "peserta"   => $peserta,
            "hari"      => $hari,
            "wisata"    => empty($daftar_wisata_valid) ? "Jalan-jalan bebas (tanpa tiket)" : implode(", ", $daftar_wisata_valid),
            "kategori"  => $kategori,
            "rincian"   => $rincian
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Trip Planner & Estimator - Kelompok18 Shift03</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>

    <div class="card">
        <div class="header">
            <h2>Trip Planner & Estimasi Wisata</h2>
            <p>Kelompok 18 Shift 03</p>
        </div>

        <form method="POST">
            <label class="judul" for="nama_ketua">Nama Ketua Rombongan</label>
            <input type="text" id="nama_ketua" name="nama_ketua" placeholder="Masukkan nama" value="<?= htmlspecialchars($nama_ketua) ?>">

            <label class="judul" for="kota">Kota Tujuan Wisata</label>
            <select id="kota" name="kota" onchange="this.form.submit()">
                <?php foreach ($data_kota as $nama_kota => $detail): ?>
                    <option value="<?= htmlspecialchars($nama_kota) ?>" <?= $kota_pilihan === $nama_kota ? "selected" : "" ?>>
                        <?= htmlspecialchars($nama_kota) ?> (Hotel <?= formatRupiah($detail['hotel_per_malam']) ?>/mlm)
                    </option>
                <?php endforeach; ?>
            </select>

            <div class="row">
                <div>
                    <label class="judul" for="peserta">Jumlah Peserta</label>
                    <input type="number" id="peserta" name="peserta" min="1" max="50" value="<?= htmlspecialchars($peserta) ?>">
                </div>
                <div>
                    <label class="judul" for="hari">Durasi (Hari)</label>
                    <input type="number" id="hari" name="hari" min="1" max="14" value="<?= htmlspecialchars($hari) ?>">
                </div>
            </div>

            <label class="judul" for="transport">Moda Transportasi</label>
            <select id="transport" name="transport">
                <?php foreach ($transportasi_list as $nama_trans => $harga): ?>
                    <option value="<?= htmlspecialchars($nama_trans) ?>" <?= $transport_pilihan === $nama_trans ? "selected" : "" ?>>
                        <?= htmlspecialchars($nama_trans) ?> (<?= formatRupiah($harga) ?>/org)
                    </option>
                <?php endforeach; ?>
            </select>

            <label class="judul">Destinasi Wisata di <?= htmlspecialchars($kota_pilihan) ?></label>
            <div class="checkbox-list">
                <?php foreach ($data_kota[$kota_pilihan]["wisata"] as $tempat => $tiket): ?>
                    <label>
                        <input type="checkbox" name="wisata[]" value="<?= htmlspecialchars($tempat) ?>"
                            <?= in_array($tempat, $wisata_pilihan) ? "checked" : "" ?>>
                        <?= htmlspecialchars($tempat) ?> (<?= $tiket === 0 ? "Gratis" : formatRupiah($tiket) ?>)
                    </label>
                <?php endforeach; ?>
            </div>

            <button type="submit">Hitung Estimasi Biaya Trip</button>
        </form>

        <?php if ($error !== "" && !empty($_POST)): ?>
            <div class="pesan error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($hasil !== null): ?>
            <div class="pesan sukses">
                <strong>Rencana Perjalanan: <?= htmlspecialchars($hasil["kota"]) ?></strong><br>
                &bull; Ketua Rombongan: <strong><?= htmlspecialchars($hasil["ketua"]) ?></strong> (<?= $hasil["peserta"] ?> org, <?= $hasil["hari"] ?> hari)<br>
                &bull; Transportasi: <?= htmlspecialchars($hasil["transport"]) ?><br>
                &bull; Akomodasi: <?= $hasil["rincian"]["kamar"] ?> kamar &times; <?= $hasil["rincian"]["malam"] ?> malam<br>
                &bull; Destinasi: <?= htmlspecialchars($hasil["wisata"]) ?><br>
                &bull; Kategori Trip: <strong><?= $hasil["kategori"] ?></strong>
                <hr class="divider">
                Subtotal Biaya: <?= formatRupiah($hasil["rincian"]["subtotal"]) ?><br>
                Diskon Rombongan (10%): -<?= formatRupiah($hasil["rincian"]["diskon"]) ?><br>
                <strong>Total Keseluruhan: <?= formatRupiah($hasil["rincian"]["grandTotal"]) ?></strong><br>
                <strong>Patungan per Orang: <?= formatRupiah($hasil["rincian"]["perOrang"]) ?></strong>
            </div>
        <?php endif; ?>

        <div class="watermark-footer">Kelompok 18 Shift 03</div>
    </div>

</body>

</html>