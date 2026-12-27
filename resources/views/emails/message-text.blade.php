{!! $title !!}

{!! $body !!}
@if ($code)

{!! $code !!}
@endif
@if ($details)

@foreach ($details as $label => $value)
{!! $label !!}: {!! $value !!}
@endforeach
@endif
@if ($actionUrl && $actionText)

{!! $actionText !!}:
{!! $actionUrl !!}
@endif
@if ($note)

{!! $note !!}
@endif

--
{!! $brand !!}
{!! url('/') !!}
@if ($optional)
{!! $isAr ? 'لإيقاف رسائل البريد:' : 'Turn these emails off:' !!} {!! url('/profile') !!}
@endif
