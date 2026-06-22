// numbering.php
function getNextNomor(mysqli $db, int $jenis_id): array {
    $tahun = (int)date('Y');
    $db->begin_transaction();
    try {
        // kunci baris counter
        $sel = $db->prepare("SELECT last_no FROM nomor_counter WHERE tahun=? AND jenis_id=? FOR UPDATE");
        $sel->bind_param("ii", $tahun, $jenis_id);
        $sel->execute();
        $res = $sel->get_result();

        if ($res->num_rows === 0) {
            $ins = $db->prepare("INSERT INTO nomor_counter (tahun, jenis_id, last_no) VALUES (?,?,0)");
            $ins->bind_param("ii", $tahun, $jenis_id);
            $ins->execute();
            $last = 0;
        } else {
            $last = (int)$res->fetch_assoc()['last_no'];
        }

        $next = $last + 1;
        $upd  = $db->prepare("UPDATE nomor_counter SET last_no=? WHERE tahun=? AND jenis_id=?");
        $upd->bind_param("iii", $next, $tahun, $jenis_id);
        $upd->execute();

        $db->commit();
        return [$next, $tahun]; // urutan, tahun
    } catch (Throwable $e) {
        $db->rollback();
        throw $e;
    }
}

function formatNomor(int $urutan, int $tahun, string $kodeJenis, string $kodeSeksi): string {
    // contoh: 005/SPT/SEKSI-UMUM/2025
    return sprintf("%03d/%s/%s/%d", $urutan, $kodeJenis, $kodeSeksi, $tahun);
}
