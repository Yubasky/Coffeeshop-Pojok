<?= $this->extend('layouts/auth') ?>

<?= $this->section('content') ?>
<?php
$flashError   = session()->getFlashdata('error');
$verifiedUser = $verifiedUser ?? null;
$isVerified   = is_array($verifiedUser) && ! empty($verifiedUser['username']);
?>

<div class="auth-card">
    <div class="auth-card-header">
        <a href="<?= site_url('login') ?>" class="back-link">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M19 12H5"/>
                <path d="m12 19-7-7 7-7"/>
            </svg>
            Kembali ke Masuk
        </a>
        <h2 class="auth-card-title">Lupa password</h2>
        <p class="auth-card-subtitle">
            <?= $isVerified
                ? 'Username terverifikasi. Masukkan password baru untuk akun Anda.'
                : 'Masukkan username akun pelanggan Anda untuk verifikasi terlebih dahulu.' ?>
        </p>
    </div>

    <?php if (! $isVerified): ?>
        <!-- Tahap 1: Verifikasi Username -->
        <form id="form-forgot-verify" action="<?= site_url('lupa-password') ?>" method="post" class="auth-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="step" value="verify">

            <div class="form-field">
                <label class="form-label" for="forgot-username">Username</label>
                <div class="input-wrap">
                    <input
                        type="text"
                        id="forgot-username"
                        name="username"
                        class="form-input"
                        placeholder="Masukkan username terdaftar"
                        value="<?= esc(old('username')) ?>"
                        autocomplete="username"
                        aria-describedby="err-forgot-username"
                        required
                    >
                </div>
                <p id="err-forgot-username" class="field-error" role="alert"><?= $flashError ? esc($flashError) : '' ?></p>
            </div>

            <button type="submit" id="btn-verify-submit" class="btn-submit">
                <span class="btn-text">Verifikasi username</span>
            </button>
        </form>
    <?php else: ?>
        <!-- Tahap 2: Atur Password Baru -->
        <div class="verified-user-box">
            <div>
                <span class="verified-label">Username terverifikasi</span>
                <strong class="verified-name"><?= esc($verifiedUser['username']) ?></strong>
            </div>
            <a href="<?= site_url('lupa-password?ulang=1') ?>" class="forgot-link">Ganti username</a>
        </div>

        <form id="form-forgot-reset" action="<?= site_url('lupa-password') ?>" method="post" class="auth-form" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="step" value="reset">

            <div class="form-field">
                <label class="form-label" for="forgot-pass">Password baru</label>
                <div class="input-wrap">
                    <input
                        type="password"
                        id="forgot-pass"
                        name="password_baru"
                        class="form-input has-toggle"
                        placeholder="Minimal 8 karakter"
                        minlength="8"
                        autocomplete="new-password"
                        aria-describedby="hint-forgot-pass err-forgot-pass"
                        required
                    >
                    <button
                        type="button"
                        class="password-toggle"
                        aria-label="Tampilkan password"
                        aria-pressed="false"
                        onclick="togglePassword('forgot-pass', this)"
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
                <span id="hint-forgot-pass" class="field-hint">Minimal 8 karakter.</span>
                <p id="err-forgot-pass" class="field-error" role="alert"></p>
            </div>

            <div class="form-field">
                <label class="form-label" for="forgot-confirm">Konfirmasi password baru</label>
                <div class="input-wrap">
                    <input
                        type="password"
                        id="forgot-confirm"
                        name="konfirmasi_password"
                        class="form-input has-toggle"
                        placeholder="Ulangi password baru"
                        minlength="8"
                        autocomplete="new-password"
                        aria-describedby="err-forgot-confirm"
                        required
                    >
                    <button
                        type="button"
                        class="password-toggle"
                        aria-label="Tampilkan password"
                        aria-pressed="false"
                        onclick="togglePassword('forgot-confirm', this)"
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
                <p id="err-forgot-confirm" class="field-error" role="alert"><?= $flashError ? esc($flashError) : '' ?></p>
            </div>

            <button type="submit" id="btn-reset-submit" class="btn-submit">
                <span class="btn-text">Simpan password baru</span>
            </button>
        </form>
    <?php endif; ?>
</div>

<script>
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
    var verifyForm = document.getElementById('form-forgot-verify');
    if (verifyForm) {
        var userInput = document.getElementById('forgot-username');
        var verifyBtn = document.getElementById('btn-verify-submit');

        userInput.addEventListener('input', function () {
            clearFieldError(userInput, 'err-forgot-username');
        });

        verifyForm.addEventListener('submit', function (e) {
            if (!userInput.value.trim()) {
                setFieldError(userInput, 'err-forgot-username', 'Username wajib diisi.');
                e.preventDefault();
                return;
            }
            verifyBtn.disabled = true;
            verifyBtn.classList.add('is-loading');
            verifyBtn.querySelector('.btn-text').textContent = 'Memverifikasi...';
        });
    }

    var resetForm = document.getElementById('form-forgot-reset');
    if (resetForm) {
        var passInput = document.getElementById('forgot-pass');
        var confInput = document.getElementById('forgot-confirm');
        var resetBtn = document.getElementById('btn-reset-submit');

        passInput.addEventListener('input', function () { clearFieldError(passInput, 'err-forgot-pass'); });
        confInput.addEventListener('input', function () { clearFieldError(confInput, 'err-forgot-confirm'); });

        resetForm.addEventListener('submit', function (e) {
            var valid = true;
            if (passInput.value.length < 8) {
                setFieldError(passInput, 'err-forgot-pass', 'Password baru minimal 8 karakter.');
                valid = false;
            }
            if (confInput.value !== passInput.value) {
                setFieldError(confInput, 'err-forgot-confirm', 'Konfirmasi password tidak cocok.');
                valid = false;
            }
            if (!valid) {
                e.preventDefault();
                return;
            }
            resetBtn.disabled = true;
            resetBtn.classList.add('is-loading');
            resetBtn.querySelector('.btn-text').textContent = 'Menyimpan...';
        });
    }
})();
</script>
<?= $this->endSection() ?>
