@php $S=config('lettersgo.socials'); $L=collect($u->social_links??[])->filter(fn($v,$k)=>isset($S[$k])); @endphp
@if($L->count())<div class="lg-row mt-2">@foreach($L as $k=>$v)<a class="lg-chip text-decoration-none text-reset" href="{{ $v }}" target="_blank" rel="noopener nofollow ugc">{{ $S[$k][0] }}</a>@endforeach</div>@endif
