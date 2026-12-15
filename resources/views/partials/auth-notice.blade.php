@if(session('ok'))
<div class="lg-notice" role="status">
    <span class="lg-notice-ic" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
    <p>{{ session('ok') }}</p>
</div>
@endif
