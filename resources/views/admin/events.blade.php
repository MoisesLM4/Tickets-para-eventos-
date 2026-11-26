@extends('layouts.app')
@section('content')
<section class="dashboard"><div class="container">
    <div class="dash-head"><div><div class="eyebrow">Administración</div><h1>Moderación de eventos</h1><p class="muted">Control total: publicar, cancelar, revisar y eliminar eventos.</p></div><a class="btn btn-outline" href="{{ route('admin.dashboard') }}">Volver</a></div>
    <div class="card table-wrap"><table class="table"><thead><tr><th>Imagen</th><th>Evento</th><th>Organizador</th><th>Ciudad</th><th>Estado</th><th>Acciones</th></tr></thead><tbody>
    @foreach($events as $event)
    <tr><td><img class="thumb" src="{{ asset($event->image ?: 'images/events/event-1.svg') }}" alt="{{ $event->title }}"></td><td><b>{{ $event->title }}</b><br><small>{{ $event->ticketTypes->sum('sold') }} entradas vendidas</small></td><td>{{ $event->organizer->name }}</td><td>{{ $event->city }}</td><td><span class="badge {{ $event->status==='published'?'green':($event->status==='cancelled'?'red':'') }}">{{ ucfirst($event->status) }}</span></td><td><div class="action-row"><form method="POST" action="{{ route('admin.events.status',$event) }}">@csrf @method('PATCH')<select class="select" name="status" style="width:150px"><option value="draft" @selected($event->status==='draft')>Borrador</option><option value="published" @selected($event->status==='published')>Publicado</option><option value="cancelled" @selected($event->status==='cancelled')>Cancelado</option><option value="finished" @selected($event->status==='finished')>Finalizado</option></select><button class="btn btn-dark btn-sm">Aplicar</button></form><form method="POST" action="{{ route('admin.events.destroy',$event) }}" onsubmit="return confirm('¿Eliminar definitivamente este evento?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Eliminar</button></form></div></td></tr>
    @endforeach
    </tbody></table>{{ $events->links('events.pagination') }}</div>
</div></section>
@endsection
