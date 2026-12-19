{{-- Anti-flash: applies the stored theme before first paint (only inline JS allowed, mirrors resources/js/core/theme.js) --}}
<script>
    (() => {
        let mode = null;
        try { mode = localStorage.getItem('occ-theme'); } catch (e) {}
        const dark = mode === 'dark' || (mode !== 'light' && matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
    })();
</script>
