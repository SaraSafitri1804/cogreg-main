<?php
// helpers/functions.php
// Fungsi bantuan / utilitas pembantu aplikasi E-Desa

/**
 * Sanitasi data input untuk mencegah serangan XSS (Cross-Site Scripting)
 * @param string $data Input mentah
 * @return string Input bersih aman
 */
function input_clean($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Format tanggal dari database menjadi format bahasa Indonesia
 * Contoh: "2026-07-02 23:30:00" -> "2 Juli 2026"
 * @param string $datetime Format datetime
 * @return string Tanggal Indonesia
 */
function format_tanggal($datetime) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $split = explode(' ', $datetime);
    $date_split = explode('-', $split[0]);
    
    $thn = $date_split[0];
    $bln = (int)$date_split[1];
    $tgl = (int)$date_split[2];
    
    return $tgl . ' ' . $bulan[$bln] . ' ' . $thn;
}

/**
 * Label status pengajuan yang ditampilkan di dashboard.
 * @param string $status Status dari database
 * @return string Label ramah pengguna
 */
function status_pengajuan_label($status) {
    $labels = [
        'antrean' => 'Antrean Baru',
        'verifikasi' => 'Verifikasi',
        'revisi' => 'Butuh Revisi',
        'diproses' => 'Menunggu TTE',
        'selesai' => 'Selesai',
        'ditolak' => 'Ditolak',
    ];

    return isset($labels[$status]) ? $labels[$status] : ucfirst($status);
}

/**
 * Class badge status pengajuan untuk tampilan dashboard.
 * @param string $status Status dari database
 * @return string Nama class CSS
 */
function status_pengajuan_badge_class($status) {
    $classes = [
        'antrean' => 'db-badge-pending',
        'verifikasi' => 'db-badge-process',
        'revisi' => 'db-badge-revision',
        'diproses' => 'db-badge-process',
        'selesai' => 'db-badge-success',
        'ditolak' => 'db-badge-danger',
    ];

    return isset($classes[$status]) ? $classes[$status] : 'db-badge-muted';
}

/**
 * Membuat nomor pengajuan dinamis secara acak
 * format: CGR-[YEAR][MONTH][4 DIGIT RANDOM]
 * Contoh: CGR-2026075812
 * @return string Nomor Registrasi
 */
function generate_no_pengajuan() {
    $prefix = "CGR-";
    $yearMonth = date('Ym');
    $random = str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    return $prefix . $yearMonth . $random;
}
?>
