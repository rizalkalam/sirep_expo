@props(['title'])

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="robots" content="noindex">
{{-- Halaman tidak disimpan Turbo, supaya data tidak tampil lagi setelah keluar. --}}
<meta name="turbo-cache-control" content="no-cache">
<title>{{ $title }} | {{ config('app.name') }}</title>
<link rel="stylesheet" href="/fonts/poppins/index.css">
@vite(['resources/css/app.css', 'resources/js/app.js'])
