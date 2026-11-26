@extends('layouts.app')
@section('content')
<section class="section"><div class="container" style="max-width:700px">
    <div class="section-head"><div class="eyebrow">Control de acceso</div><h1>Validar entrada</h1><p>Escribe o pega el código de la entrada. El sistema comprueba que exista y la marca como utilizada.</p></div>
    <div class="card">
        <form method="POST" action="{{ route('tickets.validate') }}" class="form">
            @csrf
            <label class="label">Código de entrada<input class="input" name="code" placeholder="ENT-XXXXXXXXXXXX" value="{{ old('code') }}" required autofocus></label>
            <button class="btn btn-red" type="submit">✓ Validar acceso</button>
        </form>
    </div>
</div></section>
@endsection
