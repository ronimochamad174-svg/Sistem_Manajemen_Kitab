<!-- Modal Ganti Foto Profil -->
<div class="modal fade no-print" id="modalGantiFoto" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Ganti Foto Profil</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="formGantiFoto" action="proses-foto.php" method="POST">
                <input type="hidden" name="halaman_asal" value="<?php echo htmlspecialchars(basename($_SERVER['PHP_SELF']) . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '')); ?>">
                <input type="hidden" name="foto_base64" id="inputFotoBase64">
                <input type="hidden" name="foto_nama" id="inputFotoNama">
                <div class="modal-body text-center">
                    <img id="previewFotoProfil"
                         src="<?php echo $src_foto; ?>"
                         alt="Preview Foto"
                         class="rounded-circle mb-3 border"
                         style="width: 110px; height: 110px; object-fit: cover;">

                    <div class="text-start">
                        <label for="inputFotoProfil" class="form-label small fw-semibold">Pilih Foto Baru</label>
                        <input type="file" class="form-control form-control-sm" id="inputFotoProfil" accept=".jpg,.jpeg,.png,.webp" required>
                        <div class="form-text" style="font-size: 0.72rem;">Format JPG/PNG/WEBP, maksimal 2 MB.</div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light btn-sm" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success btn-sm">Simpan Foto</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    (function () {
        const formFoto = document.getElementById('formGantiFoto');
        const inputFoto = document.getElementById('inputFotoProfil');
        const previewFoto = document.getElementById('previewFotoProfil');
        const inputFotoBase64 = document.getElementById('inputFotoBase64');
        const inputFotoNama = document.getElementById('inputFotoNama');

        function bacaFileFoto(file, callback) {
            const reader = new FileReader();
            reader.onload = function (ev) {
                inputFotoBase64.value = ev.target.result;
                inputFotoNama.value = file.name;
                if (callback) callback();
            };
            reader.readAsDataURL(file);
        }

        if (inputFoto && previewFoto) {
            inputFoto.addEventListener('change', function (e) {
                const file = e.target.files[0];
                if (file) {
                    previewFoto.src = URL.createObjectURL(file);
                    inputFotoBase64.value = '';
                    inputFotoNama.value = '';
                    bacaFileFoto(file);
                }
            });
        }

        if (formFoto && inputFoto) {
            formFoto.addEventListener('submit', function (e) {
                const file = inputFoto.files[0];
                if (!file) {
                    e.preventDefault();
                    alert('Silakan pilih file foto terlebih dahulu.');
                    return;
                }
                if (file.size > 2 * 1024 * 1024) {
                    e.preventDefault();
                    alert('Ukuran foto terlalu besar! Maksimal 2 MB.');
                    return;
                }
                if (!inputFotoBase64.value || inputFotoNama.value !== file.name) {
                    e.preventDefault();
                    bacaFileFoto(file, function () {
                        formFoto.submit();
                    });
                }
            });
        }
    })();
</script>
