@extends('layouts.app')

@section('title', 'UI Demo')

@section('content')
<div class="container-fluid">
    <div class="row mb-4">
        <div class="col-12">
            <h2 style="font-family: var(--font-heading);">Componentes UI - Demo</h2>
            <p class="text-secondary">Solo visible en modo debug y para administrador-principal</p>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <x-ui.card title="Botones" subtitle="Variantes principales">
                <div class="d-flex flex-wrap gap-2">
                    <x-ui.button variant="primary">Primario (Carmesí)</x-ui.button>
                    <x-ui.button variant="secondary">Secundario</x-ui.button>
                    <x-ui.button variant="danger">Peligro</x-ui.button>
                    <x-ui.button variant="primary" disabled>Deshabilitado</x-ui.button>
                    <x-ui.button variant="primary" loading>Cargando</x-ui.button>
                </div>
            </x-ui.card>
        </div>

        <div class="col-lg-6">
            <x-ui.card title="Insignias de Estado" subtitle="Solo verde/amarillo/rojo para estados">
                <div class="d-flex flex-wrap gap-2">
                    <x-ui.badge status="ok">Normal</x-ui.badge>
                    <x-ui.badge status="warn">Advertencia</x-ui.badge>
                    <x-ui.badge status="danger">Alerta</x-ui.badge>
                    <x-ui.badge status="neutral">Neutro</x-ui.badge>
                </div>
            </x-ui.card>
        </div>

        <div class="col-lg-6">
            <x-ui.card title="Tarjeta KPI">
                <div class="row g-3">
                    <div class="col-md-6">
                        <x-ui.kpi-card title="Trabajadores Activos" value="42" />
                    </div>
                    <div class="col-md-6">
                        <x-ui.kpi-card title="Alertas" value="3" />
                    </div>
                </div>
            </x-ui.card>
        </div>

        <div class="col-lg-6">
            <x-ui.card title="Campos de Formulario">
                <x-ui.input label="Correo Electrónico" name="email" type="email" required placeholder="ejemplo@minaporco.com" />
                <x-ui.input label="Campo con Error" name="test" type="text" error="Este campo es obligatorio" />
            </x-ui.card>
        </div>

        <div class="col-lg-6">
            <x-ui.card title="Estado Vacío">
                <x-ui.empty-state title="Sin incidentes" description="No hay incidentes registrados en este periodo.">
                    <x-ui.button variant="primary">Crear Incidente</x-ui.button>
                </x-ui.empty-state>
            </x-ui.card>
        </div>

        <div class="col-lg-6">
            <x-ui.card title="Esqueleto de Carga">
                <x-ui.skeleton :lines="4" />
            </x-ui.card>
        </div>
    </div>
</div>
@endsection
