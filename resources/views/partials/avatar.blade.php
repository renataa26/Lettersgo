@if($u->avatarUrl())<img class="lg-av {{ $cls??'' }}" src="{{ $u->avatarUrl() }}" alt="{{ $u->name }}">@else<span class="lg-av {{ $cls??'' }}">{{ $u->initials() }}</span>@endif
