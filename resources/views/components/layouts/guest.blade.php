{{--
    Staff sign-in screens (sign in, forgot/reset password, two-step check, confirm password).
    Only the admin auth views use this layout; the storefront has its own.
    Mirrors the design boards (Login, Forgot password, …): .hs kit, light/dark switch remembered in this browser.
--}}
@props(['title' => null, 'heading' => null, 'sub' => null])
@php
    $shopName = settings('business.name', config('app.name'));
    $siteName = settings('business.site_name', $shopName);
    $mark = settings('business.favicon_path');
@endphp
<!DOCTYPE html>
<html lang="en" class="hs">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, interactive-widget=resizes-content">
    <meta name="robots" content="noindex, nofollow">
    <x-generator />
    <title>{{ $title ? $title.' · ' : '' }}{{ $siteName }}</title>
    @if ($mark)
        <link rel="icon" type="image/png" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($mark) }}">
    @else
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="alternate icon" href="{{ asset('favicon.ico') }}">
    @endif
    {{-- Light or dark before the first paint: the saved choice, else the device setting. --}}
    <script>(function(){try{var t=localStorage.getItem('hs-theme');var d=t?t==='dark':matchMedia('(prefers-color-scheme: dark)').matches;document.documentElement.classList.toggle('dark',d);}catch(e){}})();</script>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <x-brand-style />
</head>
<body>
<div style="min-height:100vh;min-height:100dvh;display:flex;flex-direction:column;background:var(--bg)"
     x-data="{ dark: document.documentElement.classList.contains('dark'), toggle() { this.dark = !this.dark; document.documentElement.classList.toggle('dark', this.dark); try { localStorage.setItem('hs-theme', this.dark ? 'dark' : 'light'); } catch (e) {} } }">
    <div style="display:flex;justify-content:space-between;align-items:center;padding:16px 24px"><span style="display:flex;align-items:center;gap:10px;min-width:0"><x-logo /></span>
        <button type="button" class="icon-btn" aria-label="Switch light or dark theme" title="Light or dark" :aria-pressed="dark" @click="toggle()"><x-admin.lucide name="sun" x-show="dark" /><x-admin.lucide name="moon" x-show="!dark" x-cloak /></button></div>
    <main style="flex:1;display:grid;place-items:center;padding:24px 16px">
        <div class="card" style="width:100%;max-width:440px;padding:32px;display:flex;flex-direction:column;gap:20px">
            @if ($heading ?? $title)
                <div style="display:flex;flex-direction:column;gap:6px"><h1 class="h1">{{ $heading ?? $title }}</h1>@if ($sub)<p class="sub">{{ $sub }}</p>@endif</div>
            @endif
            {{ $slot }}
        </div>
    </main>
    {{-- Licence attribution (NOTICE, AGPL-3.0 section 7(b)): keep. --}}
    <x-attribution class="k" style="text-align:center;padding:16px" />
</div>
{{-- Alpine (bundled with Livewire) for the theme switch, the two-step code boxes and the password strength bar. --}}
@livewireScripts
</body>
</html>
