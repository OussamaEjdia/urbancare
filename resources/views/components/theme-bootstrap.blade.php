<script>
    (() => {
        let preference = 'system';
        try {
            const stored = localStorage.getItem('urbancare-theme');
            const previousAdminTheme = localStorage.getItem('urbancare-admin-theme');
            if (['light', 'dark', 'system'].includes(stored)) preference = stored;
            else if (['light', 'dark'].includes(previousAdminTheme)) preference = previousAdminTheme;
        } catch {}

        const systemTheme = window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        document.documentElement.dataset.themePreference = preference;
        document.documentElement.dataset.theme = preference === 'system' ? systemTheme : preference;
    })();
</script>
