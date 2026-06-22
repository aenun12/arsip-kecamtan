<label>Tipe Surat</label>
<select name="tipe_surat">
    <option>Surat Sangat Rahasia</option>
    <option>Surat Rahasia</option>
    <option>Surat Terbatas</option>
    <option>Surat Biasa</option>
</select>

<label>Nomor Surat</label>
<input type="text" name="nomor_surat">

<!-- arsiplist.php tanpa hardcoded judul_lv1 -->
<label>Judul Surat</label>
<select id="judul_lv1" name="judul_lv1" disabled>
    <option value="">-- Pilih Judul --</option>
</select>

<select name="judul_surat" id="judul_lv2" disabled>
    <option value="">-- Pilih Sub Judul --</option>
</select>

<input type="text" id="judul_manual" name="judul_manual" placeholder="Judul manual..." style="display:none;">

<label>Perihal</label>
<input type="text" name="perihal">

<label>Penerima</label>
<select id="penerima_select" name="penerima"></select>
<input type="text" id="penerima_manual" name="penerima_manual" style="display:none;">

<label>Pengirim</label>
<select id="pembuat_lv1" name="pembuat_lv1" onchange="populatePembuatLv2()"></select>
<select id="pembuat_lv2" name="pembuat" disabled></select>
<input type="text" name="pembuat_lainnya" id="pembuat_lainnya" style="display:none;">
