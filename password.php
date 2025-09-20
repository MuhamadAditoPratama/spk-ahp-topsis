<!-- Password.php -->
<div class="page-header">
    <h1>Ubah Password</h1>
</div>

<div class="row">
    <div class="col-sm-5">
        <div id="alert-box"></div>

        <form method="post" action="Password_ubah_action.php" autocomplete="off" id="form-pass" novalidate>
            <div class="form-group">
                <label for="pass1">Password Lama <span class="text-danger">*</span></label>
                <input class="form-control" type="password" name="pass1" id="pass1"
                    required minlength="4" autocomplete="current-password" />
                <small><a href="javascript:void(0);" id="toggle1"
                        onclick="togglePassword('pass1', 'toggle1')">Tampilkan</a></small>
            </div>

            <div class="form-group">
                <label for="pass2">Password Baru <span class="text-danger">*</span></label>
                <input class="form-control" type="password" name="pass2" id="pass2"
                    required minlength="6" autocomplete="new-password" />
                <small><a href="javascript:void(0);" id="toggle2"
                        onclick="togglePassword('pass2', 'toggle2')">Tampilkan</a></small>
                <small id="strength-text" class="form-text text-muted"></small>
            </div>

            <div class="form-group">
                <label for="pass3">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                <input class="form-control" type="password" name="pass3" id="pass3"
                    required minlength="6" autocomplete="new-password" />
                <small><a href="javascript:void(0);" id="toggle3"
                        onclick="togglePassword('pass3', 'toggle3')">Tampilkan</a></small>
            </div>

            <div class="form-group">
                <button class="btn btn-primary" type="submit" id="btn-submit">
                    <span class="glyphicon glyphicon-save"></span> Simpan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function togglePassword(inputId, toggleId) {
        const input = document.getElementById(inputId);
        const toggle = document.getElementById(toggleId);
        if (input.type === "password") {
            input.type = "text";
            toggle.innerText = "Sembunyikan";
        } else {
            input.type = "password";
            toggle.innerText = "Tampilkan";
        }
    }

    const form = document.getElementById('form-pass');
    const btn = document.getElementById('btn-submit');
    const alertBox = document.getElementById('alert-box');
    const passwordInput = document.getElementById('pass2');
    const confirmInput = document.getElementById('pass3');
    const strengthText = document.getElementById('strength-text');

    passwordInput.addEventListener('input', function() {
        const val = this.value;
        if (val.length < 6) {
            strengthText.innerText = 'Terlalu pendek';
            strengthText.style.color = 'red';
        } else if (!/[A-Z]/.test(val) || !/[0-9]/.test(val)) {
            strengthText.innerText = 'Gunakan huruf besar & angka';
            strengthText.style.color = 'orange';
        } else {
            strengthText.innerText = 'Kuat';
            strengthText.style.color = 'green';
        }
    });

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        if (passwordInput.value.length < 6) {
            alert('Password baru minimal 6 karakter.');
            return;
        }
        if (passwordInput.value !== confirmInput.value) {
            alert('Konfirmasi password baru tidak sama.');
            return;
        }
        btn.disabled = true;
        btn.innerText = 'Menyimpan...';
        try {
            const resp = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form)
            });
            const data = await resp.json();
            alertBox.innerHTML = `<div class="alert alert-${data.ok?'success':'danger'}">${data.msg}</div>`;
        } catch (err) {
            alertBox.innerHTML = `<div class="alert alert-danger">Gagal terhubung ke server.</div>`;
        } finally {
            btn.disabled = false;
            btn.innerText = 'Simpan';
        }
    });
</script>