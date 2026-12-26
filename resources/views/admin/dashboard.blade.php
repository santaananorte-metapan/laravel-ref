@extends('adminlte::page')

@section('title', 'Dashboard')

@section('content_header')
    <h1>Panel principal</h1>
@stop

@section('content')
    <div class="row">
        <div class="col-lg-3 col-6">
            <div class="small-box bg-info">
                <div class="inner"><h3>{{ number_format($totales['nacimientos']) }}</h3><p>Partidas de nacimiento</p></div>
                <div class="icon"><i class="fas fa-baby"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-success">
                <div class="inner"><h3>{{ number_format($totales['matrimonios']) }}</h3><p>Partidas de matrimonio</p></div>
                <div class="icon"><i class="fas fa-ring"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-warning">
                <div class="inner"><h3>{{ number_format($totales['defunciones']) }}</h3><p>Partidas de defunción</p></div>
                <div class="icon"><i class="fas fa-cross"></i></div>
            </div>
        </div>
        <div class="col-lg-3 col-6">
            <div class="small-box bg-danger">
                <div class="inner"><h3>{{ number_format($totales['divorcios']) }}</h3><p>Partidas de divorcio</p></div>
                <div class="icon"><i class="fas fa-file-contract"></i></div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h3 class="card-title">Bienvenido, {{ auth()->user()->nombre ?? auth()->user()->usuario }}</h3></div>
        <div class="card-body">
            <p>Sistema de Registro del Estado Familiar (REF). Datos vigentes hasta <b>noviembre de 2022</b>.</p>
            <p class="text-muted mb-0">Use el menú lateral para navegar por los módulos.</p>
        </div>
    </div>
@stop
