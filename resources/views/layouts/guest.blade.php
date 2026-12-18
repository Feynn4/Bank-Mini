<!DOCTYPE html>
<html lang="id" data-bs-theme="light" data-compact="0">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Masuk') · Bank Mini Sekolah</title>
    <script>try{var t=localStorage.getItem('bms-theme');if(t)document.documentElement.setAttribute('data-bs-theme',t)}catch(e){}</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body>
<div class="sky" aria-hidden="true">
    <div class="sun"></div><div class="stars"></div>
    <div class="cloud" style="--w:640px;--h:230px;--l:-6%;--tp:4%;--t:90s;--o:.95"><i></i></div>
    <div class="cloud" style="--w:520px;--h:190px;--l:52%;--tp:0%;--t:75s;--o:.85"><i></i></div>
    <div class="cloud" style="--w:700px;--h:260px;--l:72%;--tp:50%;--t:100s;--o:.8"><i></i></div>
    <div class="cloud" style="--w:760px;--h:250px;--l:10%;--tp:70%;--t:110s;--o:.7"><i></i></div>
</div>

@yield('content')

<div class="toast-wrap" id="toastWrap">
    @if(session('success'))<div class="toast-x" data-toast><i class="bi bi-check-circle-fill"></i><span>{{ session('success') }}</span></div>@endif
    @if(session('error'))<div class="toast-x error" data-toast><i class="bi bi-exclamation-triangle-fill"></i><span>{{ session('error') }}</span></div>@endif
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="{{ asset('js/app.js') }}"></script>
</body>
</html>
