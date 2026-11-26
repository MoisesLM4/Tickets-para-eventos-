@extends('layouts.app')
@section('content')
<section class="dashboard"><div class="container">
    <div class="dash-head">
        <div><div class="eyebrow">Panel organizador</div><h1>Mis eventos</h1><p class="muted">Crea, edita, publica, cancela o elimina tus eventos.</p></div>
        <a class="btn btn-red" href="{{ route('organizer.events.create') }}">+ Crear evento</a>
    </div>

    <div class="stat-grid">
        <div class="card stat"><b>{{ $events->total() }}</b><span>Eventos</span></div>
        <div class="card stat"><b>{{ $sales }}</b><span>Entradas vendidas</span></div>
        <div class="card stat"><b>{{ auth()->user()->events()->where('status','published')->count() }}</b><span>Publicados</span></div>
        <div class="card stat"><b>4</b><span>Roles del sistema</span></div>
    </div>

    <div class="card table-wrap">
        <table class="table">
            <thead><tr><th>Imagen</th><th>Evento</th><th>Ciudad</th><th>Estado</th><th>Entradas</th><th>Acciones</th></tr></thead>
            <tbody>
            @forelse($events as $event)
                <tr>
                    <td><img class="thumb" src="{{ asset($event->image ?: 'images/events/event-1.svg') }}" alt="{{ $event->title }}"></td>
                    <td><b>{{ $event->title }}</b><br><small class="muted">{{ $event->start_at->format('d/m/Y H:i') }}</small></td>
                    <td>{{ $event->city }}</td>
                    <td><span class="badge {{ $event->status==='published'?'green':($event->status==='cancelled'?'red':'') }}">{{ ucfirst($event->status) }}</span></td>
                    <td>{{ $event->ticketTypes->sum('sold') }} / {{ $event->ticketTypes->sum('capacity') }}</td>
                    <td>
                        <div class="action-row">
                            <a class="btn btn-dark btn-sm" href="{{ route('events.show',$event) }}">Ver</a>
                            <form method="POST" action="{{ route('organizer.events.status',$event) }}">@csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $event->status === 'published' ? 'cancelled' : 'published' }}">
                                <button class="btn btn-outline btn-sm" type="submit">{{ $event->status === 'published' ? 'Cancelar' : 'Publicar' }}</button>
                            </form>
                            <a class="btn btn-outline btn-sm" href="{{ route('organizer.events.edit',$event) }}">Editar</a>
                            <form method="POST" action="{{ route('organizer.events.destroy',$event) }}" onsubmit="return confirm('¿Eliminar definitivamente este evento? Esta acción no se puede deshacer. Los eventos con ventas solo pueden cancelarse.')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit">Eliminar</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="center">Todavía no tienes eventos. Crea el primero.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $events->links('events.pagination') }}
    </div>
</div></section>
@endsection
