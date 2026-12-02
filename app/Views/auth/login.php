<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<?php
$isDbActive  = ! empty($usingDb);
$defaultUser = $isDbActive ? 'dewi_l' : 'ayu.pelanggan';
$defaultPass = $isDbActive ? 'Pojok123!' : 'password123';
$activeMode  = ($mode ?? 'login') === 'register' ? 'register' : 'login';
$flashError  = session()->getFlashdata('error');
?>

<div class="auth-card">
    <div class="auth-card-header">
        <h2 class="auth-card-title">Selamat datang</h2>
        <p class="auth-card-subtitle">Masuk atau daftar akun pelanggan untuk melanjutkan.</p>
    </div>

    <!-- Segmented Control -->
    <div class="segmented-control" role="tablist" aria-label="Pilih mode autentikasi">
        <button
            type="button"
            id="tab-masuk"
            role="tab"
            aria-selected="<?= $activeMode === 'login' ? 'true' : 'false' ?>"
            aria-controls="panel-masuk"
            class="segmented-btn <?= $activeMode === 'login' ? 'is-active' : '' ?>"
            onclick="switchAuthTab('masuk')"
        >Masuk</button>
        <button
            type="button"
            id="tab-daftar"
            role="tab"
            aria-selected="<?= $activeMode === 'register' ? 'true' : 'false' ?>"
            aria-controls="panel-daftar"
            class="segmented-btn <?= $activeMode === 'register' ? 'is-active' : '' ?>"
            onclick="switchAuthTab('daftar')"
        >Daftar Pelanggan</button>
    </div>

    <!-- Panel Masuk -->
    <div id="panel-masuk" role="tabpanel" aria-labelledby="tab-masuk" <?= $activeMode === 'login' ? '' : 'hidden' ?>>
        <form id="form-masuk" action="<?= site_url('login') ?>" method="post" class="auth-form" novalidate>
            <?= csrf_field() ?>

            <div class="form-field">
                <label class="form-label" for="login-username">Username</label>
                <div class="input-wrap">
                    <input
                        type="text"
                        id="login-username"
                        name="username"
                        class="form-input"
                        placeholder="Masukkan username"
                        value="<?= esc(old('username') ?: $defaultUser) ?>"
                        autocomplete="username"
                        aria-describedby="err-login-username"
                        required
                    >
                </div>
                <p id="err-login-username" class="field-error" role="alert"></p>
            </div>

            <div class="form-field">
                <div class="label-row">
                    <label class="form-label" for="login-password">Password</label>
                    <a href="<?= site_url('lupa-password') ?>" class="forgot-link">Lupa password?</a>
                </div>
                <div class="input-wrap">
                    <input
                        type="password"
                        id="login-password"
                        name="password"
                        class="form-input has-toggle"
                        placeholder="Masukkan password"
                        value="<?= esc($defaultPass) ?>"
                        autocomplete="current-password"
                        aria-describedby="err-login-password"
                        required
                    >
                    <button
                        type="button"
                        class="password-toggle"
                        aria-label="Tampilkan password"
                        aria-pressed="false"
                        onclick="togglePassword('login-password', this)"
                    >
                        <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                            <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                            <line x1="2" y1="2" x2="22" y2="22"/>
                        </svg>
                    </button>
                </div>
                <p id="err-login-password" class="field-error" role="alert"><?= ($activeMode === 'login' && $flashError) ? esc($flashError) : '' ?></p>
            </div>

            <button type="submit" id="btn-login-submit" class="btn-submit">
                <span class="btn-text">Masuk</span>
            </button>
        </form>
    </div>

    <!-- Panel Daftar Pelanggan -->
    <div id="panel-daftar" role="tabpanel" aria-labelledby="tab-daftar" <?= $activeMode === 'register' ? '' : 'hidden' ?>>
        <form id="form-daftar" action="<?= site_url('register') ?>" method="post" class="auth-form" novalidate>
            <?= csrf_field() ?>

            <div class="form-field">
                <label class="form-label" for="reg-nama">Nama lengkap</label>
                <div class="input-wrap">
                    <input
                        type="text"
                        id="reg-nama"
                        name="nama_lengkap"
                        class="form-input"
                        placeholder="Nama lengkap"
                        value="<?= esc(old('nama_lengkap')) ?>"
                        autocomplete="name"
                        aria-describedby="err-reg-nama"
                        required
                    >
                </div>
                <p id="err-reg-nama" class="field-error" role="alert"></p>
            </div>

            <div class="form-field">
                <label class="form-label" for="reg-user">Username baru</label>
                <div class="input-wrap">
                    <input
                        type="text"
                        id="reg-user"
                        name="username"
                        class="form-input"
                        placeholder="Username baru (unik)"
                        value="<?= esc(old('username')) ?>"
                        autocomplete="username"
                        aria-describedby="err-reg-user"
                        required
                    >
                </div>
                <p id="err-reg-user" class="field-error" role="alert"></p>
            </div>

            <div class="form-field">
                <label class="form-label" for="reg-pass">Password baru</label>
                <div class="input-wrap">
                    <input
                        type="password"
                        id="reg-pass"
                        name="password"
                        class="form-input has-toggle"
                        placeholder="Minimal 8 karakter"
                        minlength="8"
                        autocomplete="new-password"
                        aria-describedby="hint-reg-pass err-reg-pass"
                        required
                    >
                    <button
                        type="button"
                        class="password-toggle"
                        aria-label="Tampilkan password"
                        aria-pressed="false"
                        onclick="togglePassword('reg-pass', this)"
                    >
                        <svg class="icon-eye" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg class="icon-eye-off" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" hidden>
                            <path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/>
                            <path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c6.5 0 10 7 10 7a13.16 13.16 0 0 1-1.67 2.68"/>
                            <path d="M6.61 6.61A13.526 13.526 0 0 0 2 12s3.5 7 10 7a9.74 9.74 0 0 0 5.39-1.61"/>
                            <line x1="2" y1="2" x2="22" y2="22"/>
                        </svg>
                    </button>
                </div>
                <span id="hint-reg-pass" class="field-hint">Minimal 8 karakter.</span>
                <p id="err-reg-pass" class="field-error" role="alert"><?= ($activeMode === 'register' && $flashError) ? esc($flashError) : '' ?></p>
            </div>

            <button type="submit" id="btn-register-submit" class="btn-submit">
                <span class="btn-text">Daftar sebagai pelanggan</span>
            </button>
        </form>
    </div>
</div>

<script>
function switchAuthTab(tab) {
    var isMasuk = tab === 'masuk';
    var panelMasuk = document.getElementById('panel-masuk');
    var panelDaftar = document.getElementById('panel-daftar');
    var tabMasuk = document.getElementById('tab-masuk');
    var tabDaftar = document.getElementById('tab-daftar');

    panelMasuk.hidden = !isMasuk;
    panelDaftar.hidden = isMasuk;

    tabMasuk.classList.toggle('is-active', isMasuk);
    tabDaftar.classList.toggle('is-active', !isMasuk);
    tabMasuk.setAttribute('aria-selected', isMasuk ? 'true' : 'false');
    tabDaftar.setAttribute('aria-selected', isMasuk ? 'false' : 'true');
}

function togglePassword(inputId, btn) {
    var input = document.getElementById(inputId);
    var showText = input.type === 'password';
    input.type = showText ? 'text' : 'password';

    btn.setAttribute('aria-pressed', showText ? 'true' : 'false');
    btn.setAttribute('aria-label', showText ? 'Sembunyikan password' : 'Tampilkan password');

    var eye = btn.querySelector('.icon-eye');
    var eyeOff = btn.querySelector('.icon-eye-off');
    if (eye && eyeOff) {
        eye.hidden = showText;
        eyeOff.hidden = !showText;
    }
}

function setFieldError(input, errId, message) {
    var errEl = document.getElementById(errId);
    if (errEl) {
        errEl.textContent = message;
    }
    input.setAttribute('aria-invalid', message ? 'true' : 'false');
}

function clearFieldError(input, errId) {
    setFieldError(input, errId, '');
}

(function () {
    var formMasuk = document.getElementById('form-masuk');
    if (formMasuk) {
        var loginUser = document.getElementById('login-username');
        var loginPass = document.getElementById('login-password');
        var loginBtn = document.getElementById('btn-login-submit');

        loginUser.addEventListener('input', function () {
            clearFieldError(loginUser, 'err-login-username');
        });
        loginPass.addEventListener('input', function () {
            clearFieldError(loginPass, 'err-login-password');
        });

        formMasuk.addEventListener('submit', function (e) {
            var valid = true;
            if (!loginUser.value.trim()) {
                setFieldError(loginUser, 'err-login-username', 'Username wajib diisi.');
                valid = false;
            }
            if (!loginPass.value) {
                setFieldError(loginPass, 'err-login-password', 'Password wajib diisi.');
                valid = false;
            }
            if (!valid) {
                e.preventDefault();
                return;
            }
            loginBtn.disabled = true;
            loginBtn.classList.add('is-loading');
            loginBtn.querySelector('.btn-text').textContent = 'Memproses...';
        });
    }

    var formDaftar = document.getElementById('form-daftar');
    if (formDaftar) {
        var regNama = document.getElementById('reg-nama');
        var regUser = document.getElementById('reg-user');
        var regPass = document.getElementById('reg-pass');
        var regBtn = document.getElementById('btn-register-submit');

        regNama.addEventListener('input', function () {
            clearFieldError(regNama, 'err-reg-nama');
        });
        regUser.addEventListener('input', function () {
            clearFieldError(regUser, 'err-reg-user');
        });
        regPass.addEventListener('input', function () {
            clearFieldError(regPass, 'err-reg-pass');
        });

        formDaftar.addEventListener('submit', function (e) {
            var valid = true;
            if (!regNama.value.trim()) {
                setFieldError(regNama, 'err-reg-nama', 'Nama lengkap wajib diisi.');
                valid = false;
            }
            if (!regUser.value.trim()) {
                setFieldError(regUser, 'err-reg-user', 'Username baru wajib diisi.');
                valid = false;
            }
            if (regPass.value.length < 8) {
                setFieldError(regPass, 'err-reg-pass', 'Password minimal 8 karakter.');
                valid = false;
            }
            if (!valid) {
                e.preventDefault();
                return;
            }
            regBtn.disabled = true;
            regBtn.classList.add('is-loading');
            regBtn.querySelector('.btn-text').textContent = 'Mendaftarkan...';
        });
    }
})();
</script>
<?= $this->endSection() ?>
