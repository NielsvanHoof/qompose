@props(['url' => null])
{{-- PNG is more reliable in email clients than SVG. Without a url this is client mail: the firm's name alone. --}}
<tr>
    <td class="header">
        @if ($url === null)
        <span class="firm-name">{{ $slot }}</span>
        @else
        <a href="{{ $url }}" style="display: inline-block;">
            <img src="{{ asset('images/brand/mark.png') }}" class="logo" alt="{{ config('app.name') }}">
            <span class="brand-name">{{ $slot }}</span>
        </a>
        @endif
    </td>
</tr>