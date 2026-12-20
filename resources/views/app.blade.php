<!DOCTYPE html>
<html lang="en" class="th-light">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    {{-- Apply the saved theme before first paint. Keep in step with composables/useTheme.ts. --}}
    <script>
        (function () {
            var saved = null;
            try { saved = localStorage.getItem('bd-theme'); } catch (e) {}
            var dark = saved === 'dark' || ((!saved || saved === 'auto') && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.remove('th-light', 'th-dark');
            document.documentElement.classList.add(dark ? 'th-dark' : 'th-light');
        })();
    </script>
    @vite('resources/js/app.ts')
    @inertiaHead
</head>
<body>
    @inertia
</body>
</html>
