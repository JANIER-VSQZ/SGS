<form method="POST" action="{{ route('logout') }}">
    @csrf
    <button type="submit" class="button-secondary">Cerrar sesión</button>
</form>
