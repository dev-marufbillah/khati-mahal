{{-- Invoice footer line: the shop's own footer, then the required software credit. Params: $ftCls --}}
<p class="{{ $ftCls ?? 'mute' }}" style="font-size:.85em">{{ $shop['footer'] !== '' ? $shop['footer'] : 'Thank you for shopping with '.$shop['shop'].'.' }} <span style="opacity:.75">· <a href="{{ config('hellosquare.attribution.url') }}">{{ $shop['credit'] }}</a></span></p>
