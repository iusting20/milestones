@props(['text'])
<span{{ $attributes }}>{!! \App\Support\AsteriskEmphasis::html((string) $text) !!}</span>
