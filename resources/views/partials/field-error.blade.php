@error($f)
<small class="lg-ferr" id="err-{{ $f }}" role="alert"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M12 7.5v5.5M12 16.4v.1"/></svg><span>{{ $message }}</span></small>
@enderror
@once
<script>document.addEventListener('DOMContentLoaded',function(){var e=document.querySelector('.lg-f.is-error');if(e){e.focus();}});</script>
@endonce
