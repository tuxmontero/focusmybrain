@php
    $focusTheme = app(\App\Focus\SettingsService::class)->get('focus.theme', 'dark');
    $focusTheme = in_array($focusTheme, ['dark', 'light'], true) ? $focusTheme : 'dark';
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="{{ $focusTheme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="{{ $focusTheme === 'dark' ? '#141517' : '#f1f3f4' }}">
    <title>focusmybrain</title>
    @vite(['resources/css/focus.css', 'resources/js/focus.js'])
    @livewireStyles
</head>
<body class="fmb-body">
    @yield('content')

    <div id="fmb-toast" class="fmb-toast" role="status" aria-live="polite"></div>

    @livewireScripts
</body>
</html>
