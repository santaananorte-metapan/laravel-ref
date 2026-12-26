{{-- Arriba a la derecha solo va el nombre; "Mi perfil" y "Cerrar sesión" están en el menú izquierdo. --}}
<li class="nav-item">
    <span class="navbar-text px-3">{{ Auth::user()->name }}</span>
</li>
