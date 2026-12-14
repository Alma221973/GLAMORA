@props(['persona'])
@php($foto = config('retratos')[$persona->correo_contacto ?? ''] ?? null)
@if ($foto)
    <img class="clientes-inicial" loading="lazy" src="{{ asset('retratos-demo/'.$foto.'.jpg') }}" alt="" title="Retrato ilustrativo">
@else
    <span class="clientes-inicial" aria-hidden="true">{{ mb_strtoupper(mb_substr($persona->nombre, 0, 1)) }}</span>
@endif
