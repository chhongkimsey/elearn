{{-- Fonts និង Assets រួម (Inter + Noto Sans Khmer) --}}
<meta name="theme-color" content="#0F766E">
<link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">

{{-- អនុវត្ត Theme + ទំហំអក្សរដែលបានរក្សាទុក មុនពេលបង្ហាញទំព័រ (កុំឱ្យភ្លឹបភ្លែត) --}}
<script>
    (function () {
        var theme = 'light', size = 'base';
        try { theme = localStorage.getItem('theme') || 'light'; size = localStorage.getItem('fontSize') || 'base'; } catch (e) {}
        var dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
        document.documentElement.style.fontSize = ({ sm: '14px', base: '16px', lg: '18px' })[size] || '16px';
    })();
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Noto+Sans+Khmer:wght@400;500;600;700&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])
