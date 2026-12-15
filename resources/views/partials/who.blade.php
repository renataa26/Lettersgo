@php $au=auth()->user(); $on=in_array($s->id,$fol??[]); @endphp
<div class="lg-who{{ !empty($searchResult)?' lg-search-result':'' }}">
 <a href="{{ route('profil.show',$s) }}" tabindex="-1" aria-hidden="true">@include('partials.avatar',['u'=>$s])</a>
 <div class="lg-who-t"><a class="n" href="{{ route('profil.show',$s) }}">{{ $s->name }}</a><p>{{ \Illuminate\Support\Str::limit($s->bio?:'@'.$s->username,70) }}</p></div>
 @if(!$au)<a class="lg-fol" href="{{ route('login') }}">{{ __('Follow') }}</a>
 @elseif($au->id!==$s->id)<button type="button" class="lg-fol {{ $on?'on':'' }}" data-follow="{{ route('ikuti',$s) }}" data-follow-label="{{ __('Follow') }}" data-following-label="{{ __('Following') }}" aria-pressed="{{ $on?'true':'false' }}">{{ $on?__('Following'):__('Follow') }}</button>@endif
</div>
