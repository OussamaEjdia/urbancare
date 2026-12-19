<script>
    (() => {
        let preference = 'system';
        try { preference = localStorage.getItem('urbancare-theme') || preference; } catch {}
        if (!['light', 'dark', 'system'].includes(preference)) preference = 'system';
        const dark = preference === 'dark' || (preference === 'system' && matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.dataset.theme = dark ? 'dark' : 'light';
        document.documentElement.dataset.themePreference = preference;
    })();
</script>
