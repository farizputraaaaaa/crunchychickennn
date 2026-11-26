<?php
/* Halaman admin: Konten & Promo (FAQ, blog, testimoni, voucher) */
function halaman_konten() {
    $tab = $_GET['tab'] ?? 'faq'; $e = (int)($_GET['edit'] ?? 0);
    echo m_tab('konten', ['faq' => 'FAQ', 'blog' => 'Blog', 'testimoni' => 'Testimoni', 'promo' => 'Promo / Voucher'], $tab);
    if ($tab == 'faq') {
        foreach (q('SELECT * FROM faq ORDER BY urut,id')->fetchAll() as $x) {
            echo '<div class="card"><div class="row"><b>' . h($x['pertanyaan']) . ($x['aktif'] ? '' : ' ' . m_badge('nonaktif', 'bad')) . '</b><span><a class="btn gh" href="?p=konten&tab=faq&edit=' . $x['id'] . '">Edit</a> ' . m_hapus('faq_hapus', $x['id']) . '</span></div>';
            if ($e == $x['id']) echo form_faq($x); echo '</div>';
        }
        echo '<div class="card"><b>Tambah FAQ</b>' . form_faq(null) . '</div>';
    } elseif ($tab == 'blog') {
        foreach (q('SELECT * FROM blog ORDER BY id DESC')->fetchAll() as $x) {
            echo '<div class="card"><div class="row"><b>' . h($x['judul']) . ($x['publish'] ? '' : ' ' . m_badge('draft')) . '</b><span><a class="btn gh" href="?p=konten&tab=blog&edit=' . $x['id'] . '">Edit</a> ' . m_hapus('blog_hapus', $x['id']) . '</span></div>';
            if ($e == $x['id']) echo form_blog($x); echo '</div>';
        }
        echo '<div class="card"><b>Tulis artikel</b>' . form_blog(null) . '</div>';
    } elseif ($tab == 'testimoni') {
        $l = q('SELECT t.*, u.nama_lengkap FROM testimoni t JOIN pengguna u ON u.id=t.pengguna_id ORDER BY t.id DESC LIMIT 100')->fetchAll();
        if (!$l) echo '<p class="mut">Belum ada testimoni.</p>';
        foreach ($l as $x) echo '<div class="card">' . kartu_testimoni($x) . '<div class="fr"><form method=post class="fr" style="margin:0">' . m_hid('testi_status', ['id' => $x['id']]) . m_sel('status', '', ['menunggu' => 'Menunggu', 'tampil' => 'Tampilkan', 'sembunyi' => 'Sembunyikan'], $x['status']) . '<button>Simpan</button></form>' . m_hapus('testi_hapus', $x['id']) . '</div></div>';
    } else {
        $kj = kol_jenis_voucher(); $jopt = [];
        if ($kj) foreach (q("SELECT DISTINCT `$kj` FROM voucher")->fetchAll(PDO::FETCH_COLUMN) as $jv) if ($jv !== null && $jv !== '') $jopt[$jv] = $jv;
        if ($kj && !$jopt) $jopt = ['persen' => 'persen', 'nominal' => 'nominal'];
        foreach (q('SELECT * FROM voucher ORDER BY id DESC')->fetchAll() as $x) {
            echo '<div class="card"><div class="row"><span><b>' . h($x['kode']) . '</b> ' . ($x['aktif'] ? '' : m_badge('nonaktif', 'bad')) . '<div class="mut">' . h(ket_voucher($x)) . '</div></span><span><a class="btn gh" href="?p=konten&tab=promo&edit=' . $x['id'] . '">Edit</a> ' . m_hapus('voucher_hapus', $x['id']) . '</span></div>';
            if ($e == $x['id']) echo form_voucher($x, $jopt); echo '</div>';
        }
        echo '<div class="card"><b>Tambah voucher</b>' . form_voucher(null, $jopt) . '</div>';
    }
}

function form_faq($x) { return '<form method=post>' . m_hid('faq_simpan', ['id' => $x['id'] ?? 0]) . m_in('tanya', 'Pertanyaan', $x['pertanyaan'] ?? '', 'text', 'required') . m_ta('jawab', 'Jawaban', $x['jawaban'] ?? '', 3) . m_in('urut', 'Urutan', $x['urut'] ?? 0, 'number') . m_cek('aktif', 'Tampilkan', $x['aktif'] ?? 1) . '<button>Simpan</button></form>'; }

function form_blog($x) { return '<form method=post>' . m_hid('blog_simpan', ['id' => $x['id'] ?? 0]) . m_in('judul', 'Judul', $x['judul'] ?? '', 'text', 'required') . m_in('ringkasan', 'Ringkasan', $x['ringkasan'] ?? '') . m_ta('isi', 'Isi artikel', $x['isi'] ?? '', 8) . m_cek('publish', 'Publikasikan', $x['publish'] ?? 1) . '<button>Simpan</button></form>'; }

function form_voucher($x, $jopt) {
    $f = '<form method=post>' . m_hid('voucher_simpan', ['id' => $x['id'] ?? 0]) . m_in('kode', 'Kode', $x['kode'] ?? '', 'text', 'required' . ($x ? ' readonly' : ''));
    if (vk('jenis')) $f .= m_sel('jenis', 'Jenis (persen / nominal)', $jopt, vv($x, 'jenis', array_key_first($jopt)));
    $f .= m_in('nilai', 'Nilai (% atau Rp)', vv($x, 'nilai', ''), 'number', 'required step=any');
    if (vk('min')) $f .= m_in('min', 'Minimal belanja (Rp)', vv($x, 'min', 0), 'number');
    if (vk('maks')) $f .= m_in('maks', 'Maks. diskon (Rp, kosong = tanpa batas)', vv($x, 'maks', ''), 'number');
    if (vk('sampai')) $f .= m_in('sampai', 'Berlaku sampai (kosong = tanpa batas)', vv($x, 'sampai', ''), 'date');
    return $f . m_cek('aktif', 'Aktif', $x ? vv($x, 'aktif', 1) : 1) . '<button>Simpan</button></form>';
}
