<?php
/* Halaman admin: Manajemen Pembayaran & Metode */
function halaman_pembayaran() {
    $tab = $_GET['tab'] ?? 'bayar'; echo m_tab('pembayaran', ['bayar' => 'Daftar pembayaran', 'metode' => 'Metode pembayaran'], $tab);
    if ($tab == 'metode') {
        $e = (int)($_GET['edit'] ?? 0);
        foreach (q('SELECT * FROM metode_pembayaran ORDER BY id')->fetchAll() as $m) {
            echo '<div class="card"><div class="row"><span><b>' . h($m['nama']) . '</b> <span class="mut">(' . h($m['kode']) . ')</span> ' . ($m['aktif'] ? '' : m_badge('nonaktif', 'bad')) . '<div class="mut">' . h($m['keterangan'] ?? '') . '</div></span><span><a class="btn gh" href="?p=pembayaran&tab=metode&edit=' . $m['id'] . '">Edit</a> ' . m_hapus('metode_hapus', $m['id']) . '</span></div>';
            if ($e == $m['id']) echo '<form method=post>' . m_hid('metode_simpan', ['id' => $m['id']]) . m_in('nama', 'Nama tampil', $m['nama'], 'text', 'required') . m_in('ket', 'Keterangan / no. rekening', $m['keterangan'] ?? '') . m_cek('aktif', 'Aktif', $m['aktif']) . '<button>Simpan</button></form>';
            echo '</div>';
        }
        echo '<div class="card"><b>Tambah metode</b><form method=post>' . m_hid('metode_simpan', ['id' => 0]) . m_in('kode', 'Kode (huruf kecil/angka/_ , mis. dana)', '', 'text', 'required pattern="[a-z0-9_]{2,30}"') . m_in('nama', 'Nama tampil', '', 'text', 'required') . m_in('ket', 'Keterangan / no. rekening') . m_cek('aktif', 'Aktif', 1) . '<button>Tambah</button></form></div>'; return;
    }
    global $METODE_BAYAR;
    $s = q("SELECT COALESCE(SUM(CASE WHEN status_pembayaran='lunas' THEN total_bayar END),0) lunas, COALESCE(SUM(CASE WHEN status_pembayaran<>'lunas' AND status_pesanan<>'dibatalkan' THEN total_bayar END),0) tunggu FROM pesanan")->fetch();
    echo '<div class="g" style="grid-template-columns:1fr 1fr"><div class="card"><span class="mut">Sudah lunas</span><div class="big ok">' . rp($s['lunas']) . '</div></div><div class="card"><span class="mut">Belum dibayar</span><div class="big bad">' . rp($s['tunggu']) . '</div></div></div>';
    foreach (q('SELECT * FROM pesanan ORDER BY id DESC LIMIT 100')->fetchAll() as $o) {
        $cod = $o['metode_pembayaran'] == 'cod'; $lunas = $o['status_pembayaran'] == 'lunas';
        echo '<div class="card"><div class="row"><span><b>' . h($o['no_pesanan']) . '</b><div class="mut">' . date('d/m/Y H:i', strtotime($o['tanggal_pesanan'])) . ' · ' . h($METODE_BAYAR[$o['metode_pembayaran']] ?? strtoupper((string)$o['metode_pembayaran'])) . '</div></span><span style="text-align:right"><b>' . rp($o['total_bayar']) . '</b><div>' . m_badge($lunas ? 'Lunas' : 'Belum bayar', $lunas ? 'ok' : 'bad') . ' ' . m_badge(STATUS_PESANAN[$o['status_pesanan']] ?? $o['status_pesanan']) . '</div></span></div>';
        $aksi = '';
        if ($cod && !$lunas && in_array($o['status_pesanan'], ['diproses', 'dikirim', 'selesai'])) $aksi .= '<form class="i" method=post onsubmit="return confirm(\'Uang COD sudah diterima?\')">' . m_hid('cod_lunas', ['id' => $o['id']]) . '<button>Terima pembayaran COD</button></form> ';
        if ($o['status_pesanan'] == 'menunggu_pembayaran') $aksi .= '<form class="i" method=post onsubmit="return confirm(\'Batalkan pesanan belum bayar ini?\')">' . m_hid('bayar_batal', ['id' => $o['id']]) . '<button class="gh bad">Batalkan / hapus</button></form>';
        if ($aksi) echo '<div style="margin-top:8px">' . $aksi . '</div>';
        echo '</div>';
    }
}
