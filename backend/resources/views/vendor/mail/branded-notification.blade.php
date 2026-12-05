<x-mail::layout>
<x-slot:header>
<x-mail::header :url="$brandUrl">
{{ $brand }}
</x-mail::header>
</x-slot:header>

# {{ $greeting }}

@isset($organisation)
<div>Organisation: {{ $organisation }}.</div>
@endisset

@foreach ($introLines as $line)
{{ $line }}

@endforeach

@isset($actionText)
<x-mail::button :url="$actionUrl">
{{ $actionText }}
</x-mail::button>
@endisset

@foreach ($outroLines as $line)
{{ $line }}

@endforeach

Regards,<br>
{{ $brand }}

<x-slot:footer>
<x-mail::footer>
© {{ date('Y') }} {{ $brand }}
</x-mail::footer>
</x-slot:footer>
</x-mail::layout>
