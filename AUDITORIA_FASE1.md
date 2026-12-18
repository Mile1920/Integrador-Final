# FASE 1 - AUDITORÍA (modo Plan, sin cambios)

Fecha: 2025-10-23
Rama: rediseno (commit backup previo hecho)

## 1) Tecnología y versiones
- Laravel Framework: ^12.0 (composer.json)
- PHP: ^8.2 (composer.json)
- PostgreSQL (configurado en .env: DB_CONNECTION=pgsql, DB_HOST=127.0.0.1, DB_PORT=5432, DB_DATABASE=BasePorco)
- Node/npm con laravel-mix ^6.0.49, tailwindcss ^3.1.0, alpinejs ^3.4.2
- Dependencias clave: barryvdh/laravel-dompdf ^3.1, kreait/firebase-php ^7.23, spatie/laravel-permission ^6.23, laravel/breeze ^2.3

**Ejecución:** Laragon (Windows), servidor `php artisan serve` o virtual host .test. Assets vía webpack.mix.js (mix). Vite no configurado (usa Mix).

## 2) Roles y qué ven
Roles creados por AdminUserSeeder: administrador-principal, administrador-area, tecnico, trabajador.

Permisos asignados (PermissionsSeeder):
- administrador-principal: TODOS los permisos
- administrador-area: ver-dashboard, ver-sensores, gestionar-sensores, ver-firebase, gestionar-firebase, ver-estadisticas, ver-reportes, gestionar-areas, gestionar-cargos, ver-trabajadores, crear-trabajadores, editar-trabajadores, gestionar-incidentes, gestionar-alertas, control-grupal, ver-business-flow
- tecnico: ver-dashboard, ver-sensores, gestionar-sensores, ver-reportes, gestionar-incidentes, gestionar-alertas, ver-business-flow
- trabajador: ver-dashboard, ver-business-flow

Accesos por módulo (según rutas web.php):
- Dashboard: auth+verified (todos logueados)
- Alertas (/alerts): auth+verified (visible para todos logueados, controlador AlertController)
- Flujo/Mina 2D: role administrador-principal|administrador-area|tecnico|trabajador
- Sensores: role tecnico|administrador-area|administrador-principal (index + dispositivos para admins)
- Firebase/Sensores simulados: role administrador-principal|administrador-area
- Estadísticas: role administrador-principal|administrador-area
- Reportes: role administrador-principal|administrador-area|tecnico (algunos subrutas)
- Áreas/Cargos: role administrador-principal|administrador-area (resource)
- Trabajadores: ver para admins (index/clasificación); crear/editar/eliminar solo administrador-principal; acciones admin/área sobre trabajadores; trabajador puede gestionar su propio ingreso/salida/reporte vía /mi/*
- Control Grupal: role administrador-principal|administrador-area
- Incidentes: resource generalmente para admins/técnico según rutas (revisar)
- Sistema/Backups/Auditoría: principalmente administrador-principal

## 3) Módulos, rutas y vistas principales
Módulos con vistas en resources/views/: adminS, alerts, areas, auditoria, auth, backups, cargos, components, control-grupal, dashboard, emails, estadisticas, firebase-sensors, incidentes, layouts, layouts_brezze, mi, modules, partials, profile, reportes, sensors, system, tool_requests, trabajadores (140 archivos aprox.)

Rutas clave en routes/web.php, api.php (revisar si existe), webhooks/sensores.

## 4) Layout, estilos y scripts
- Layout principal: resources/views/layouts/app.blade.php (usa @include('layouts.material-sidebar'))
- Sidebar: resources/views/layouts/material-sidebar.blade.php (usa <img class="icon-img"> desde public/img/*.png; texto e iconos)
- Navegación/topbar: parte de app.blade.php
- Estilos globales: public/css/style.css, public/css/porco-theme.css
- Tema actual: body class {{ session('theme','dark-edition') }} con toggleTheme() guardando en localStorage
- Scripts: jQuery, popper, bootstrap-material-design, perfect-scrollbar, material-dashboard.js, js/app.js
- Fuentes: Roboto/Roboto Slab + Material+Icons desde CDN (Google) - CAUSA DE CUADROS □ (Material Icons no carga o bloqueado) + FontAwesome desde CDN
- Iconos: mayormente <img src="{{ asset('img/*.png') }}"> en sidebar; algunos usan Material Icons (<i class="material-icons">)

## 5) Causa de cuadros □ (iconos)
- Material Icons cargado desde fonts.googleapis.com con family Material+Icons pero puede fallar si offline/bloqueo; también algunos navegadores muestran □ si fuente no disponible.
- FontAwesome desde CDN.
- Iconos PNG usados en sidebar pero estilos .icon-img pueden tener problemas; además colores: sidebar usa fondo oscuro con iconos negros/oscurecidos en algunos casos (según CSS actual) - "iconos del sidebar son negros sobre vino y casi no se ven"
- Regla: NUNCA fuentes por CDN ni emojis. Usar SVG inline o librería local.

## 6) Medición login (diagnóstico actual)
Script medida local (php measure_login.php):
- db_query: ~0.0817s
- auth_hash: ~0.2823s (Bcrypt/Hash por defecto Laravel; costo por defecto suele ser 10)
- total Auth::attempt: ~0.364s
- ok: 1

Diagnóstico:
- DB_HOST 127.0.0.1 (correcto, no localhost) - bien
- Xdebug: no detectado en php -m
- OPcache.enable: false (ini_get devuelve bool(false)) - PROBABLE CAUSA DE LENTITUD EN DESARROLLO/CIERTO ENTORNO
- APP_DEBUG=true en .env
- php artisan serve vs Laragon host .test: usar Laragon (.test) suele ser más rápido que serve
- Sesión/cache en archivo (SESSION_DRIVER=file, CACHE_STORE=file) - OK
- Hash costo: revisar (config/hashing.php) - por defecto bcrypt con rounds 12 en .env (BCRYPT_ROUNDS=12). 12 rondas es razonable pero puede sumar; meta <1.5s total login completo (incluyendo assets/carga) - auth hash ya ~0.28s local, total proceso auth ~0.36s; la percepción >5s puede deberse a assets, red, o carga inicial pesada

## 7) Plan por fases
Fase 1: AUDITORÍA - COMPLETADA (este documento)
Fase 2: SISTEMA DE DISEÑO Y LAYOUT - tokens CSS variables (oscuros/claros), paleta exacta, gradientes, fuentes locales (Space Grotesk + Inter), botón tema persistente + sistema, sidebar colapsable con degradado vino->azul, iconos SVG inline (eliminar CDN fonts/icons), componentes reutilizables base
Fase 3: LOGIN Y DASHBOARD - login dos columnas, validaciones cliente/servidor login, rate limiting ajustar a 5/min según regla, medir antes/después
Fase 4: PERSONAL (Áreas/Cargos/Trabajadores/Control Grupal)
Fase 5: MONITOREO (Sensores/Mapa 2D/Alertas/Incidentes)
Fase 6: ANÁLISIS Y SISTEMA (Estadísticas/Reportes/Estado Sistema)
Fase 7: CIERRE - recorrido 4 roles, pruebas, tiempos

## Archivos que tocará Fase 2 (inicial)
- resources/css/app.css o nuevo design tokens CSS
- public/css/design-tokens.css (nuevo)
- resources/views/layouts/app.blade.php (quitar CDN fonts/icons, añadir fuentes locales)
- resources/views/layouts/material-sidebar.blade.php (rediseñar, SVG inline)
- resources/views/components/* (nuevos componentes)
- public/js/theme.js (nuevo)
- webpack.mix.js / recursos de fuentes
- public/fonts/* (agregar si necesario)

[NOTAS]
- Material Dashboard CSS actual sigue; habrá que sobreescribir con tokens.
- Iconos PNG actuales reemplazados por SVG inline donde aplique.
- No cambiar rutas/permisos/lógica negocio.

## Tiempos medidos (Fase 1)
- Auth::attempt (local): db_query 0.0817s, auth_hash 0.2823s, total 0.364s
- OPcache: desactivado (recomendado proponer habilitar tras aprobación)
- Xdebug: no detectado

## Pendientes Fase 1
[PENDIENTE] Confirmar CI formato exacto para validación
[PENDIENTE] Definir límite máximo meses para reportes (se propone 12 meses, confirmar)
[PENDIENTE] Decidir si mantener Material Dashboard o reemplazar estructura - se propone mantener estructura y sobreescribir con sistema de diseño propio
[PENDIENTE] Aprobar adición de fuentes locales (Space Grotesk, Inter) sin CDN
[PENDIENTE] Aprobar cambios a php.ini/opcache si se desea tras mostrar diff
[PENDIENTE] Verificar si usar Laravel Mix o mantener actual

**COMMIT FASE 1:** audit: fase 1 auditoria completa - rediseno
**ESPERANDO:** "continuar"
