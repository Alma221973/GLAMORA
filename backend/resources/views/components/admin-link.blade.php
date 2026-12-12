@props(['href', 'active' => false])
<a href="{{ $href }}" @if ($active) aria-current="page" @endif>{{ $slot }}</a>
