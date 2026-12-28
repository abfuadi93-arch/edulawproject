{{ $kind }} baru

@foreach ($details as $label => $value)
{{ $label }}: {!! $value !!}
@endforeach

{!! $body !!}

Buka di admin: {!! $adminUrl !!}
Balas surel ini untuk menjawab pengirim langsung.
