{{--
    Web setup page (shared hosting). No database settings exist yet, so this uses the KHATI MAHAL identity.
--}}
<!DOCTYPE html>
<html lang="en" class="hs">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <meta name="robots" content="noindex, nofollow">
    <x-generator />
    <title>{{ $title ?? 'Set up your shop' }} · খাঁটি মহল</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    {{-- Light or dark before the first paint: the saved choice, else the device setting. --}}
    <script>(function(){try{var t=localStorage.getItem('hs-theme');var d=t?t==='dark':matchMedia('(prefers-color-scheme: dark)').matches;document.documentElement.classList.toggle('dark',d);}catch(e){}})();</script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div style="min-height:100vh;min-height:100dvh;display:flex;flex-direction:column;background:var(--bg)"
     x-data="{ dark: document.documentElement.classList.contains('dark'), toggle() { this.dark = !this.dark; document.documentElement.classList.toggle('dark', this.dark); try { localStorage.setItem('hs-theme', this.dark ? 'dark' : 'light'); } catch (e) {} } }">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:16px 24px"><span style="display:flex;align-items:center;gap:10px"><span class="logo"><img src="{{ asset('images/brand/khati-mahal-mark.svg') }}" alt="" width="24" height="24"></span><span style="display:flex;flex-direction:column;line-height:1.05;color:var(--link)"><b style="font-size:17px">খাঁটি মহল</b><small style="font-size:9px;letter-spacing:.2em">KHATI MAHAL</small></span></span>
        <button type="button" class="icon-btn" aria-label="Switch light or dark theme" title="Light or dark" :aria-pressed="dark" @click="toggle()"><x-admin.lucide name="sun" x-show="dark" /><x-admin.lucide name="moon" x-show="!dark" x-cloak /></button></div>
    <main style="flex:1;display:grid;place-items:center;padding:24px 16px">
        {{ $slot }}
    </main>

    {{-- Licence attribution (NOTICE, AGPL-3.0 section 7(b)): keep. --}}
    <x-attribution class="k" style="text-align:center;padding:16px" />
</div>
</body>
</html>
