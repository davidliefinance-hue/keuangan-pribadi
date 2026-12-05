<script>
    document.addEventListener('DOMContentLoaded', () => {
        @if (session('success'))
            window.flashSuccess?.(@json(session('success')));
        @endif
        @if (session('error'))
            window.flashError?.(@json(session('error')));
        @endif
    });
</script>
