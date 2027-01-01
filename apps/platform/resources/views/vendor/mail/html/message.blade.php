@props(['firm' => null])
<x-mail::layout>
    {{-- Header --}}
    <x-slot:header>
        <x-mail::header :url="$firm === null ? config('app.url') : null">
            {{ $firm ?? config('app.name') }}
        </x-mail::header>
    </x-slot:header>

    {{-- Body --}}
    {!! $slot !!}

    {{-- Subcopy --}}
    @isset($subcopy)
        <x-slot:subcopy>
            <x-mail::subcopy>
                {!! $subcopy !!}
            </x-mail::subcopy>
        </x-slot:subcopy>
    @endisset

    {{-- Footer --}}
    <x-slot:footer>
        <x-mail::footer>
            @if ($firm === null)
            © {{ date('Y') }} {{ config('app.name') }}. {{ __('All rights reserved.') }}
            @else
            {{ __('Sent securely on behalf of :firm via :app.', ['firm' => $firm, 'app' => config('app.name')]) }}
            @endif
        </x-mail::footer>
    </x-slot:footer>
</x-mail::layout>