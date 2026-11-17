{{-- Aplica el tema guardado antes de pintar (evita el destello claro→oscuro) --}}
<script>
    try {
        var t = localStorage.getItem('tema');
        if (t === 'oscuro' || (! t && window.matchMedia('(prefers-color-scheme: dark)').matches)) document.documentElement.classList.add('dark');
        if (localStorage.getItem('barra') === 'contraida') document.documentElement.classList.add('barra-contraida');
    } catch (e) {}
</script>
