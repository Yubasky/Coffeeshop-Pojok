<?php
$flashSuccess = session()->getFlashdata('success');
$flashError   = session()->getFlashdata('error');
?>
<?php if ($flashSuccess || $flashError): ?>
    <div class="toast-stack" role="status" aria-live="polite">
        <?php if ($flashSuccess): ?>
            <div class="toast toast-success" data-duration="3600">
                <span class="toast-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 20 20" fill="none">
                        <circle cx="10" cy="10" r="9" fill="currentColor"/>
                        <path d="M6.4 10.3l2.3 2.3 4.9-5.1" stroke="#fff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                <div class="toast-message"><?= esc($flashSuccess) ?></div>
                <button type="button" class="toast-close" aria-label="Tutup notifikasi">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                </button>
            </div>
        <?php endif; ?>
        <?php if ($flashError): ?>
            <div class="toast toast-error" data-duration="5200">
                <span class="toast-icon" aria-hidden="true">
                    <svg width="18" height="18" viewBox="0 0 20 20" fill="none">
                        <circle cx="10" cy="10" r="9" fill="currentColor"/>
                        <path d="M10 6.2v4.4M10 13.7h.01" stroke="#fff" stroke-width="2" stroke-linecap="round"/>
                    </svg>
                </span>
                <div class="toast-message"><?= esc($flashError) ?></div>
                <button type="button" class="toast-close" aria-label="Tutup notifikasi">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                        <path d="M18 6 6 18M6 6l12 12"/>
                    </svg>
                </button>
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
            const duration = parseInt(toast.dataset.duration || '3600', 10);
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
            });

            toast.addEventListener('mouseleave', () => {
                start = Date.now();
                timer = setTimeout(() => dismissToast(toast), remaining);
            });
        });
    })();
    </script>
<?php endif; ?>
