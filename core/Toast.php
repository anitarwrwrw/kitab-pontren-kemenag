<?php
// Toast & Alert Notification Helper System Component

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Function to set toast notification
function setToast($message, $type = 'success', $title = '') {
    $_SESSION['toast'] = [
        'message' => $message,
        'type' => $type, // 'success', 'error', 'info', 'warning'
        'title' => $title
    ];
}

// Render Toast Container & JS Script
function renderToast() {
    $toast = $_SESSION['toast'] ?? null;
    unset($_SESSION['toast']);
    ?>
    <!-- Toast Notification Floating Container -->
    <div id="toast-container" class="fixed top-5 right-5 z-[9999] flex flex-col gap-3 max-w-md w-full pointer-events-none px-4 sm:px-0"></div>

    <script>
        function showToast(message, type = 'success', title = '') {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = 'pointer-events-auto flex items-start gap-3 p-4 rounded-2xl border shadow-2xl backdrop-blur-xl transition-all duration-500 transform translate-x-full opacity-0';

            let bgClass = 'bg-emerald-950/90 border-emerald-500/40 text-emerald-200';
            let icon = '✅';
            let defaultTitle = 'Berhasil';

            if (type === 'error') {
                bgClass = 'bg-rose-950/90 border-rose-500/40 text-rose-200';
                icon = '⚠️';
                defaultTitle = 'Gagal';
            } else if (type === 'warning') {
                bgClass = 'bg-amber-950/90 border-amber-500/40 text-amber-200';
                icon = '🔔';
                defaultTitle = 'Peringatan';
            } else if (type === 'info') {
                bgClass = 'bg-cyan-950/90 border-cyan-500/40 text-cyan-200';
                icon = 'ℹ️';
                defaultTitle = 'Informasi';
            }

            toast.className += ' ' + bgClass;

            toast.innerHTML = `
                <span class="text-xl flex-shrink-0 mt-0.5">${icon}</span>
                <div class="flex-1">
                    <div class="font-extrabold text-xs uppercase tracking-wider mb-0.5 text-white">${title || defaultTitle}</div>
                    <div class="text-xs leading-relaxed opacity-90">${message}</div>
                </div>
                <button onclick="this.parentElement.remove()" class="text-slate-400 hover:text-white text-lg font-bold ml-2 flex-shrink-0">&times;</button>
            `;

            container.appendChild(toast);

            // Animate In
            setTimeout(() => {
                toast.classList.remove('translate-x-full', 'opacity-0');
                toast.classList.add('translate-x-0', 'opacity-100');
            }, 50);

            // Auto Remove after 4 seconds
            setTimeout(() => {
                toast.classList.remove('translate-x-0', 'opacity-100');
                toast.classList.add('translate-x-full', 'opacity-0');
                setTimeout(() => toast.remove(), 500);
            }, 4500);
        }

        <?php if ($toast): ?>
            document.addEventListener('DOMContentLoaded', function() {
                showToast(
                    <?= json_encode($toast['message']) ?>, 
                    <?= json_encode($toast['type']) ?>, 
                    <?= json_encode($toast['title']) ?>
                );
            });
        <?php endif; ?>
    </script>
    <?php
}
