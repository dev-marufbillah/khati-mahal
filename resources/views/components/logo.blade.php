{{-- Shop logo: the uploaded logo, or the KHATI MAHAL wordmark. --}}
@props(['size' => 'header'])
@php
    use Illuminate\Support\Facades\Storage;
    $siteName = (string) settings('business.site_name', config('app.name'));
    $logo = settings('business.logo_path');
    $big = $size === 'footer';
@endphp
@if ($logo)
    <img src="{{ Storage::disk('public')->url($logo) }}" alt="{{ $siteName }}" {{ $attributes->merge(['class' => $big ? 'h-[50px] w-auto max-w-[190px] object-contain' : 'h-[32px] w-auto max-w-[120px] object-contain lg:h-[50px] lg:max-w-[190px]']) }}>
@else
    <span aria-label="{{ $siteName }}" {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5']) }}>
        <img src="{{ asset('images/brand/khati-mahal-mark.svg') }}" alt="" aria-hidden="true" style="width:{{ $big ? '44px' : '32px' }};height:{{ $big ? '44px' : '32px' }};flex:none">
        <span style="display:flex;flex-direction:column;line-height:1.05;color:var(--link,var(--brand,#17583f))">
            <span lang="bn" style="font-family:'Hind Siliguri','Nirmala UI',sans-serif;font-size:{{ $big ? '20px' : '15px' }};font-weight:700;white-space:nowrap">খাঁটি মহল</span>
            <span lang="en" style="font-family:'Open Sans',Arial,sans-serif;font-size:{{ $big ? '9px' : '7px' }};font-weight:700;letter-spacing:.2em;white-space:nowrap">KHATI MAHAL</span>
        </span>
    </span>
@endif
