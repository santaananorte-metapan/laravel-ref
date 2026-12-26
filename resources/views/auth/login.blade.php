<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión — Registro del Estado Familiar</title>

    <link rel="icon" type="image/png" href="{{ asset('images/escudo-blanco.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link href="{{ asset('vendor/fontawesome-free/css/all.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/toastr.min.css') }}" rel="stylesheet">
    <link href="{{ asset('css/login/acceso.css') }}?v={{ filemtime(public_path('css/login/acceso.css')) }}" rel="stylesheet">
</head>

<body>
<main class="login-wrap">

    <div class="brand">
        <img src="{{ asset('images/logosantaana_blanco.png') }}" alt="">
        <div class="brand-name">SANTA ANA NORTE</div>
        <div class="brand-country">EL SALVADOR</div>
        <div class="brand-subtitle">Registro del Estado Familiar</div>
    </div>

    <div class="login-card">
        <h1>Iniciar sesión</h1>
        <p class="hint">Ingrese su usuario y contraseña</p>

        <form id="form-login" action="{{ route('login') }}" method="POST" autocomplete="off" novalidate>
            @csrf

            <div class="field">
                <label for="usuario">Usuario<span class="req">*</span></label>
                <input class="input" id="usuario" name="usuario" value="{{ old('usuario') }}" maxlength="100"
                       autocomplete="off" type="text" autofocus>
            </div>

            <div class="field">
                <label for="password">Contraseña<span class="req">*</span></label>
                <div class="input-group">
                    <input class="input" id="password" name="password" maxlength="100"
                           autocomplete="current-password" type="password">
                    <button type="button" class="toggle-pass" id="togglePass" aria-label="Mostrar contraseña">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-login" id="btn-login">Iniciar sesión</button>
        </form>
    </div>

</main>

<script src="{{ asset('vendor/jquery/jquery.min.js') }}"></script>
<script src="{{ asset('js/toastr.min.js') }}"></script>
<script>
    toastr.options = { closeButton: true, progressBar: true, positionClass: 'toast-top-right', timeOut: 4500, escapeHtml: true };

    @if ($errors->any())
        toastr.error(@json($errors->first()));
    @endif

    // mostrar / ocultar contraseña
    document.getElementById('togglePass').addEventListener('click', function () {
        var input = document.getElementById('password');
        var mostrar = input.type === 'password';
        input.type = mostrar ? 'text' : 'password';
        this.querySelector('i').className = mostrar ? 'fas fa-eye-slash' : 'fas fa-eye';
        this.setAttribute('aria-label', mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña');
    });

    // valida y bloquea el botón mientras responde el servidor
    var boton = document.getElementById('btn-login');
    document.getElementById('form-login').addEventListener('submit', function (e) {
        var falta = !this.usuario.value.trim() ? ['usuario', 'El usuario es requerido']
            : !this.password.value ? ['password', 'La contraseña es requerida'] : null;
        if (falta) {
            e.preventDefault();
            toastr.error(falta[1]);
            this[falta[0]].focus();
            return;
        }
        boton.disabled = true;
        boton.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verificando...';
    });

    // al volver atrás el navegador puede restaurar la página con el botón bloqueado
    window.addEventListener('pageshow', function () {
        boton.disabled = false;
        boton.textContent = 'Iniciar sesión';
    });
</script>
</body>
</html>
