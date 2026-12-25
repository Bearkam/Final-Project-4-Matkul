<?php

require_once __DIR__ . '/midtrans-config.php';

// Terapkan status dari Midtrans ke database (aman dipanggil berulang / bersamaan)
function terapkanStatusMidtrans($koneksi, $idpesanan, $status, $fraud, $tipe, $gross) {
    $lunas = ($status === 'settlement') || ($status === 'capture' && $fraud === 'accept');

    if ($lunas) {
        $total = totalPesanan($koneksi, $idpesanan);
        if ((int)round((float)$gross) !== $total) {
            return false;                      // nominal tidak cocok: abaikan
        }
        try {
            $stmt = mysqli_prepare($koneksi,
                "INSERT INTO pembayaran
                   (idpesanan, metode_pembayaran, total_tagihan, jumlah_bayar, kembalian, status_pembayaran, idpengguna)
                 VALUES (?, ?, ?, ?, 0, 'Lunas', NULL)");
            $metode = 'Midtrans - ' . $tipe;
            mysqli_stmt_bind_param($stmt, 'isii', $idpesanan, $metode, $total, $total);
            mysqli_stmt_execute($stmt);
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() !== 1062) {      // 1062 = sudah tercatat (notifikasi ganda)
                throw $e;
            }
        }
        return true;
    }

    if (in_array($status, ['expire', 'cancel', 'deny', 'failure'], true)) {
        kembalikanStok($koneksi, $idpesanan);
    }
    return true;
}

// Kembalikan stok pesanan yang batal. Hanya sekali, dan hanya jika belum dibayar.
function kembalikanStok($koneksi, $idpesanan) {
    if (ambilSatu($koneksi, "SELECT idpembayaran FROM pembayaran WHERE idpesanan = ?", 'i', $idpesanan)) {
        return;
    }
    mysqli_begin_transaction($koneksi);
    try {
        $stmt = mysqli_prepare($koneksi,
            "UPDATE pesanan SET stok_dikembalikan = 1 WHERE idpesanan = ? AND stok_dikembalikan = 0");
        mysqli_stmt_bind_param($stmt, 'i', $idpesanan);
        mysqli_stmt_execute($stmt);
        if (mysqli_stmt_affected_rows($stmt) === 1) {     // hanya satu proses yang lolos
            $stmt = mysqli_prepare($koneksi,
                "UPDATE produk pr JOIN detailpesanan d ON d.idproduk = pr.idproduk
                 SET pr.stok = pr.stok + d.qty WHERE d.idpesanan = ?");
            mysqli_stmt_bind_param($stmt, 'i', $idpesanan);
            mysqli_stmt_execute($stmt);
        }
        mysqli_commit($koneksi);
    } catch (Throwable $e) {
        mysqli_rollback($koneksi);
        throw $e;
    }
}

// Tanya status ke server Midtrans lalu terapkan. Berguna di localhost (tanpa webhook).
function sinkronMidtrans($koneksi, $idpesanan) {
    $orderId = ambilSatu($koneksi, "SELECT midtrans_order_id FROM pesanan WHERE idpesanan = ?", 'i', $idpesanan);
    if (!$orderId) {
        return;
    }
    try {
        $r = \Midtrans\Transaction::status($orderId);
    } catch (Throwable $e) {
        return;                                // belum ada transaksi / jaringan: abaikan
    }
    if (!isset($r->transaction_status)) {
        return;                                // mis. 404: pelanggan belum memilih metode
    }
    terapkanStatusMidtrans($koneksi, $idpesanan,
        $r->transaction_status, $r->fraud_status ?? 'accept',
        $r->payment_type ?? '-', $r->gross_amount ?? 0);
}

// Label status untuk ditampilkan: Lunas / Dibatalkan / Menunggu pembayaran / Bayar di kasir
function labelStatusBayar($koneksi, $idpesanan) {
    if (ambilSatu($koneksi, "SELECT idpembayaran FROM pembayaran WHERE idpesanan = ?", 'i', $idpesanan)) {
        return 'Lunas';
    }
    $p = mysqli_fetch_assoc(mysqli_query($koneksi,
        "SELECT midtrans_order_id, stok_dikembalikan FROM pesanan WHERE idpesanan = " . (int)$idpesanan));
    if ($p && $p['stok_dikembalikan']) {
        return 'Dibatalkan';
    }
    return ($p && $p['midtrans_order_id']) ? 'Menunggu pembayaran' : 'Belum dibayar';
}
