<script>
    (() => {
        let dark = false;

        try {
            dark = localStorage.getItem('acadent-theme') === 'dark';
        } catch {
            // The default theme also works when browser storage is unavailable.
        }

        const root = document.documentElement;
        root.classList.toggle('dark', dark);
        root.dataset.agThemeMode = dark ? 'dark-blue' : 'light';
    })();
</script>
