{{-- firmName is set on client mail only: clients see their firm, staff see Qompose. --}}
<x-mail::message :firm="$firmName ?? null">
@if (! empty($greeting))
# {{ $greeting }}
@else
# {{ __('Hello!') }}
@endif

@foreach ($introLines as $line)
{{ $line }}

@endforeach

@isset($actionText)
<x-mail::button :url="$actionUrl" :color="in_array($level, ['success', 'error'], true) ? $level : 'primary'">
{{ $actionText }}
</x-mail::button>
@endisset

@foreach ($outroLines as $line)
{{ $line }}

@endforeach

@if (! empty($salutation))
{{ $salutation }}
@else
{{ __('Kind regards,') }}<br>
{{ config('app.name') }}
@endif

@isset($actionText)
<x-slot:subcopy>
{{ __('Does the button not work? Copy this address into your browser:') }} <span class="break-all">[{{ $displayableActionUrl }}]({{ $actionUrl }})</span>
</x-slot:subcopy>
@endisset
</x-mail::message>
