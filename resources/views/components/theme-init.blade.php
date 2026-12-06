<script>
    (() => {
        const isDark = localStorage.getItem('arsipkuliah_theme') === 'dark';
        if (isDark) {
            document.documentElement.classList.add('dark');
        }
        const applyThemeColor = () => {
            const meta = document.getElementById('pwa-theme-color');
            if (meta) {
                meta.setAttribute('content', isDark ? '#1c2536' : '#ffffff');
            }
        };
        if (document.getElementById('pwa-theme-color')) {
            applyThemeColor();
        } else {
            document.addEventListener('DOMContentLoaded', applyThemeColor, { once: true });
        }
    })();
</script>
