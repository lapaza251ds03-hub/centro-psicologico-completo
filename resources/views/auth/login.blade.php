
@extends('layouts.app')
@section('titulo', 'Iniciar Sesión · Centro Psicológico Integral')

@section('contenido')
    <article>
        <header>
            <h3 style="margin:0;">Centro Psicológico Integral</h3>
            <small>Acceso exclusivo para personal autorizado</small>
        </header>
        <h1>Iniciar sesión</h1>
        <form method="POST" action="{{ route('login.post') }}">
            @csrf
            <label>Correo electrónico
                <input type="email" name="email" value="{{ old('email') }}"
                       autocomplete="username" autofocus
                       @error('email') aria-invalid="true" @enderror>
                @error('email') <small>{{ $message }}</small> @enderror
            </label>
            <label>Contraseña
                <input type="password" name="password"
                       autocomplete="current-password"
                       @error('password') aria-invalid="true" @enderror>
                @error('password') <small>{{ $message }}</small> @enderror
            </label>
            <button type="submit">Ingresar al Sistema</button>
        </form>
        <footer>
            <small>¿Eres psicólogo o recepcionista nuevo? <a href="{{ route('solicitud.form') }}">Solicitar habilitación de cuenta</a></small>
        </footer>
    </article>
@endsection
