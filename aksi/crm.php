<?php
/* Aksi CRM (lead & interaksi). Fungsi aksi_crm($a) dipanggil index.php; aksi yang tidak dikenali diabaikan. */
function aksi_crm($a) {
    global $pdo, $me;
    switch ($a) {
    // ---------- CRM ----------
    case 'crm_lead_tambah':
        izin('crm'); $n = trim($_POST['nama'] ?? ''); if (!$n) throw new Exception('Isi nama lead.');
        q("INSERT INTO crm_leads(nama,email,telp,sumber,status,pesan) VALUES(?,?,?,?,'baru',?)", [$n, trim($_POST['email'] ?? '') ?: null, trim($_POST['telp'] ?? '') ?: null, substr($_POST['sumber'] ?? 'lainnya', 0, 30), trim($_POST['pesan'] ?? '') ?: null]); kembali('Lead ditambahkan.');
    case 'crm_lead_status':
        izin('crm'); if (!in_array($_POST['status'] ?? '', ['baru', 'dihubungi', 'prospek', 'deal', 'batal'])) throw new Exception('Status tidak valid.'); q('UPDATE crm_leads SET status=? WHERE id=?', [$_POST['status'], (int)$_POST['id']]); kembali('Status lead diubah.');
    case 'crm_interaksi':
        izin('crm'); [$tp, $tid] = explode(':', ($_POST['target'] ?? '') . ':0'); $tid = (int)$tid; $cat = trim($_POST['catatan'] ?? '');
        if (!in_array($tp, ['L', 'P']) || !$tid || !$cat) throw new Exception('Pilih kontak dan isi catatan.');
        q('INSERT INTO crm_interaksi(lead_id,pengguna_id,jenis,catatan,staf_id) VALUES(?,?,?,?,?)', [$tp == 'L' ? $tid : null, $tp == 'P' ? $tid : null, substr($_POST['jenis'] ?? 'lainnya', 0, 20), $cat, $me['id']]); kembali('Interaksi dicatat.');
    }
}
