<?php

 
// ---------- Database: menyimpan koneksi ----------
class Database {
    private $koneksi;   // private: hanya bisa diakses dari dalam class ini
 
    public function __construct($host = 'localhost', $user = 'fridmart_root2', $pass = 'admin12345', $nama = 'fridmart_sistem_informasi_kasir') {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);   // kegagalan query dilempar sebagai exception
        $this->koneksi = new mysqli($host, $user, $pass, $nama);
        $this->koneksi->set_charset('utf8mb4');
    }
 
    public function getKoneksi() {
        return $this->koneksi;
    }
}
 
// ---------- Model: class induk ----------
abstract class Model {
    protected $db;      // koneksi (protected: bisa dipakai class anak)
    protected $tabel;   // nama tabel, diisi oleh class anak
    protected $kunci;   // nama primary key, diisi oleh class anak
 
    public function __construct($koneksi) {
        $this->db = $koneksi;
    }
 
    // Menjalankan query ber-parameter (prepared statement)
    protected function jalankan($sql, $tipe, ...$param) {
        $stmt = $this->db->prepare($sql);
        $stmt->bind_param($tipe, ...$param);
        $stmt->execute();
        return $stmt;
    }
 
    // Menjalankan query yang hasilnya satu angka, misalnya COUNT(*)
    protected function hitungSatu($sql, $tipe, ...$param) {
        $hasil = $this->jalankan($sql, $tipe, ...$param)->get_result();
        return (int)$hasil->fetch_row()[0];
    }
 
    // Diwariskan ke semua class anak, tidak perlu ditulis ulang
    public function hapus($id) {
        $this->jalankan("DELETE FROM {$this->tabel} WHERE {$this->kunci} = ?", 'i', $id);
        return true;
    }
 
    // Wajib ditulis oleh setiap class anak (isi query-nya berbeda-beda)
    abstract public function tambah($data);
    abstract public function ubah($id, $data);
}
 
// ---------- Class anak ----------
class Produk extends Model {
    protected $tabel = 'produk';
    protected $kunci = 'idproduk';
 
    public function tambah($d) {
        $this->jalankan(
            "INSERT INTO produk (namaproduk, harga, stok, idkategori, gambar) VALUES (?, ?, ?, ?, ?)",
            'siiis', $d['namaproduk'], $d['harga'], $d['stok'], $d['idkategori'], $d['gambar'] ?? null);
        return true;
    }
 
    // Stok TIDAK diubah di sini: stok hanya berubah lewat barang masuk (bertambah)
    // dan pesanan (berkurang), supaya selalu cocok dengan riwayatnya.
    // 'gambar' => string  : ganti gambar dengan nama file itu
    // 'gambar' => ''      : hapus gambar
    // 'gambar' tidak ada  : gambar tidak diubah
    public function ubah($id, $d) {
        if (array_key_exists('gambar', $d)) {
            $gambar = $d['gambar'] === '' ? null : $d['gambar'];
            $this->jalankan(
                "UPDATE produk SET namaproduk = ?, harga = ?, idkategori = ?, gambar = ? WHERE idproduk = ?",
                'siisi', $d['namaproduk'], $d['harga'], $d['idkategori'], $gambar, $id);
        } else {
            $this->jalankan(
                "UPDATE produk SET namaproduk = ?, harga = ?, idkategori = ? WHERE idproduk = ?",
                'siii', $d['namaproduk'], $d['harga'], $d['idkategori'], $id);
        }
        return true;
    }
}
 
class Pelanggan extends Model {
    protected $tabel = 'pelanggan';
    protected $kunci = 'idpelanggan';

    // Pelanggan dari halaman staf: nama, telepon, email (alamat terisi otomatis saat checkout)
    public function tambah($d) {
        $this->jalankan(
            "INSERT INTO pelanggan (namapelanggan, notelp, email) VALUES (?, ?, ?)",
            'sss', $d['namapelanggan'], $d['notelp'], $d['email']);
        return true;
    }

    public function ubah($id, $d) {
        $this->jalankan(
            "UPDATE pelanggan SET namapelanggan = ?, notelp = ?, email = ? WHERE idpelanggan = ?",
            'sssi', $d['namapelanggan'], $d['notelp'], $d['email'], $id);
        return true;
    }
}
 
class Kategori extends Model {
    protected $tabel = 'kategori';
    protected $kunci = 'idkategori';
 
    public function tambah($d) {
        $this->jalankan(
            "INSERT INTO kategori (namakategori, keterangan) VALUES (?, ?)",
            'ss', $d['namakategori'], $d['keterangan']);
        return true;
    }
 
    public function ubah($id, $d) {
        $this->jalankan(
            "UPDATE kategori SET namakategori = ?, keterangan = ? WHERE idkategori = ?",
            'ssi', $d['namakategori'], $d['keterangan'], $id);
        return true;
    }
 
    // Banyaknya produk yang memakai kategori ini
    public function jumlahProduk($id) {
        return $this->hitungSatu("SELECT COUNT(*) FROM produk WHERE idkategori = ?", 'i', $id);
    }
}
 
class Supplier extends Model {
    protected $tabel = 'supplier';
    protected $kunci = 'idsupplier';
 
    public function tambah($d) {
        $this->jalankan(
            "INSERT INTO supplier (namasupplier, notelp, alamat) VALUES (?, ?, ?)",
            'sss', $d['namasupplier'], $d['notelp'], $d['alamat']);
        return true;
    }
 
    public function ubah($id, $d) {
        $this->jalankan(
            "UPDATE supplier SET namasupplier = ?, notelp = ?, alamat = ? WHERE idsupplier = ?",
            'sssi', $d['namasupplier'], $d['notelp'], $d['alamat'], $id);
        return true;
    }
 
    // Banyaknya data barang masuk dari supplier ini
    public function jumlahMasuk($id) {
        return $this->hitungSatu("SELECT COUNT(*) FROM masuk WHERE idsupplier = ?", 'i', $id);
    }
}
