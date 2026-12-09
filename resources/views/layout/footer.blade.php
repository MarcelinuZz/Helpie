<footer class="site-footer">
    <div class="shell footer-inner">
        <a href="{{ route('home') }}" class="brand" aria-label="Helpie home">
            <img src="{{ asset('media/logo.webp') }}" width="28" height="28" alt="">
            <span>helpie<span class="brand-period">.</span></span>
        </a>
        <a href="{{ route('home') }}#discover">Find a place to help <i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
        <small>© {{ now()->year }} Helpie</small>
    </div>
</footer>
