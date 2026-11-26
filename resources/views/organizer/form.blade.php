@extends('layouts.app')
@section('content')
<section class="section"><div class="container" style="max-width:900px">
    <div class="dash-head"><div><div class="eyebrow">Organizador</div><h1>{{ $event->exists ? 'Editar evento' : 'Crear evento' }}</h1><p class="muted">Agrega una imagen propia o deja que el sistema seleccione una imagen aleatoria.</p></div><a class="btn btn-outline" href="{{ route('organizer.dashboard') }}">Volver</a></div>

    <form class="form card" method="POST" enctype="multipart/form-data" action="{{ $event->exists ? route('organizer.events.update',$event) : route('organizer.events.store') }}">
        @csrf @if($event->exists) @method('PUT') @endif
        <div class="image-preview-wrap">
            <img class="form-cover" src="{{ asset($event->image ?: 'images/events/event-1.svg') }}" alt="Vista previa">
            <div><b>Imagen del evento</b><p class="muted" style="margin:5px 0 12px">JPG, PNG o WEBP. Máximo 4 MB. Si no subes una, se asignará una aleatoria.</p><label class="btn btn-outline" style="cursor:pointer">📷 Seleccionar imagen<input type="file" name="image_file" accept="image/jpeg,image/png,image/webp" hidden onchange="this.form.querySelector('.file-name').textContent=this.files[0]?.name || 'Ninguna imagen seleccionada'"></label><div class="file-name muted" style="margin-top:8px">Ninguna imagen seleccionada</div></div>
        </div>
        @if($event->exists && $event->image)
        <label class="check"><input type="checkbox" name="remove_image" value="1"> Quitar imagen actual y usar una imagen aleatoria</label>
        @endif

        <div class="split"><label class="label">Título<input class="input" name="title" value="{{ old('title',$event->title) }}" required></label><label class="label">Categoría<input class="input" name="category" value="{{ old('category',$event->category) }}" placeholder="Concierto, festival..." required></label></div>
        <label class="label">Descripción<textarea class="textarea" name="description" required>{{ old('description',$event->description) }}</textarea></label>
        <div class="split"><label class="label">Lugar<input class="input" name="venue" value="{{ old('venue',$event->venue) }}" required></label><label class="label">Ciudad<input class="input" name="city" value="{{ old('city',$event->city) }}" required></label></div>
        <label class="label">Dirección<input class="input" name="address" value="{{ old('address',$event->address) }}"></label>
        <div class="split"><label class="label">Inicio<input class="input" type="datetime-local" name="start_at" value="{{ old('start_at',$event->start_at?->format('Y-m-d\TH:i')) }}" required></label><label class="label">Fin<input class="input" type="datetime-local" name="end_at" value="{{ old('end_at',$event->end_at?->format('Y-m-d\TH:i')) }}"></label></div>
        <div class="split"><label class="label">Estado<select class="select" name="status"><option value="draft" @selected(old('status',$event->status)==='draft')>Borrador</option><option value="published" @selected(old('status',$event->status)==='published')>Publicado</option><option value="cancelled" @selected(old('status',$event->status)==='cancelled')>Cancelado</option><option value="finished" @selected(old('status',$event->status)==='finished')>Finalizado</option></select></label><label class="label">Destacado<br><input type="checkbox" name="featured" value="1" @checked(old('featured',$event->featured))> Mostrar como destacado</label></div>
        <hr><div style="display:flex;justify-content:space-between;align-items:center;gap:10px"><h2>Tipos de entrada</h2><button type="button" class="btn btn-outline btn-sm" onclick="addTicketRow()">+ Agregar tipo</button></div>
        <div id="ticketRows">
        @php $rows=$event->exists?$ticketTypes->values():collect([null]); @endphp
        @foreach($rows as $i=>$ticket)
        <div class="card ticket-form-row" style="background:#fafafa;margin-bottom:12px"><div class="split">@if($ticket)<input type="hidden" name="tickets[{{ $i }}][id]" value="{{ $ticket->id }}">@endif<label class="label">Nombre<input class="input" name="tickets[{{ $i }}][name]" value="{{ old("tickets.$i.name", $ticket->name??'General') }}"></label><label class="label">Precio<input class="input" type="number" step="0.01" min="0" name="tickets[{{ $i }}][price]" value="{{ old("tickets.$i.price", $ticket->price??50) }}"></label></div><div class="split"><label class="label">Capacidad<input class="input" type="number" min="1" name="tickets[{{ $i }}][capacity]" value="{{ old("tickets.$i.capacity", $ticket->capacity??100) }}"></label><label class="label">Descripción<input class="input" name="tickets[{{ $i }}][description]" value="{{ old("tickets.$i.description", $ticket->description??'Acceso general') }}"></label></div>
        @if($ticket && $ticket->sold == 0 && $ticket->orderItems()->doesntExist())<form method="POST" action="{{ route('organizer.ticket-types.destroy',[$event,$ticket]) }}" style="display:inline" onsubmit="return confirm('¿Eliminar este tipo de entrada?')">@csrf @method('DELETE')<button class="btn btn-danger btn-sm" type="submit">🗑 Eliminar tipo</button></form>@endif
        </div>
        @endforeach
        </div>
        <template id="ticketTemplate"><div class="card ticket-form-row" style="background:#fafafa;margin-bottom:12px"><div class="split"><label class="label">Nombre<input class="input" name="tickets[__INDEX__][name]" value="VIP"></label><label class="label">Precio<input class="input" type="number" step="0.01" min="0" name="tickets[__INDEX__][price]" value="80"></label></div><div class="split"><label class="label">Capacidad<input class="input" type="number" min="1" name="tickets[__INDEX__][capacity]" value="100"></label><label class="label">Descripción<input class="input" name="tickets[__INDEX__][description]" value="Acceso preferencial"></label></div><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('.ticket-form-row').remove()">Quitar fila</button></div></template>
        <script>let ticketIndex={{ $rows->count() }}; function addTicketRow(){let html=document.getElementById('ticketTemplate').innerHTML.replaceAll('__INDEX__',ticketIndex++);document.getElementById('ticketRows').insertAdjacentHTML('beforeend',html);}</script>
        <button class="btn btn-red">{{ $event->exists ? 'Guardar cambios' : 'Crear evento' }}</button>
    </form>

    @if($event->exists)
    <div class="danger-zone">
        <div><b>Zona de peligro</b><p class="muted">Eliminar borra el evento definitivamente si todavía no tiene entradas vendidas. Si ya existen ventas, usa cancelar para conservar el historial.</p></div>
        <form method="POST" action="{{ route('organizer.events.destroy',$event) }}" onsubmit="return confirm('¿Confirmas la eliminación definitiva?')">@csrf @method('DELETE')<button class="btn btn-danger" type="submit">🗑 Eliminar evento</button></form>
    </div>
    @endif
</div></section>
@endsection
