<?php
$flashSuccess = session()->getFlashdata('success');
$flashError   = session()->getFlashdata('error');
?>
<?php if ($flashSuccess || $flashError): ?>
    <div class="toast-stack" role="status" aria-live="polite">
        <?php if ($flashSuccess): ?>
            <div class="toast toast-success" data-duration="3800">
                <span class="toast-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M5 13l4 4L19 7" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </span>
                <div class="toast-message"><?= esc($flashSuccess) ?></div>
                <button type="button" class="toast-close" aria-label="Tutup notifikasi">×</button>
                <span class="toast-progress" style="animation-duration: 3800ms;"></span>
            </div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="toast toast-error" data-duration="5500">
                <span class="toast-icon" aria-hidden="true">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="2"/><path d="M12 8v5M12 16h.01" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>
                </span>
                <div class="toast-message"><?= esc($flashError) ?></div>
                <button type="button" class="toast-close" aria-label="Tutup notifikasi">×</button>
                <span class="toast-progress" style="animation-duration: 5500ms;"></span>
            </div>
        <?php endif; ?>
    </div>
    <script>
    (function () {
        const stack = document.querySelector('.toast-stack');
        if (!stack) return;

        function dismissToast(toast) {
            if (!toast || toast.classList.contains('is-hiding')) return;
            toast.classList.add('is-hiding');
            setTimeout(() => {
                toast.remove();
                if (stack.children.length === 0) {
                    stack.remove();
                }
            }, 220);
        }

        stack.querySelectorAll('.toast').forEach((toast) => {
            const duration = parseInt(toast.dataset.duration || '3800', 10);
            const progress = toast.querySelector('.toast-progress');
            let remaining = duration;
            let start = Date.now();
            let timer = setTimeout(() => dismissToast(toast), remaining);

            const closeBtn = toast.querySelector('.toast-close');
            if (closeBtn) {
                closeBtn.addEventListener('click', () => {
                    clearTimeout(timer);
                    dismissToast(toast);
                });
            }

            toast.addEventListener('mouseenter', () => {
                clearTimeout(timer);
                remaining = Math.max(0, remaining - (Date.now() - start));
                if (progress) progress.style.animationPlayState = 'paused';
            });

            toast.addEventListener('mouseleave', () => {
                start = Date.now();
                if (progress) progress.style.animationPlayState = 'running';
                timer = setTimeout(() => dismissToast(toast), remaining);
            });
        });
    })();
    </script>
<?php endif; ?>
