# focusmybrain — guía para agentes

Dashboard personal de enfoque, self-hosted, en español. Monitor fijo en kiosko (Raspberry Pi)
controlando un roadmap de aprendizaje. La UI y los mensajes van **siempre en español**.

## Stack y versiones

- Laravel 13 (verificado: 13.45.0), PHP 8.4 en producción (8.3+ requerido).
- Filament 5 (verificado: 5.12.5) + Livewire 4.
- SQLite como única base de datos.
- Blade + Livewire + Alpine (incluido por Livewire) + Tailwind 4 + Vite.
- GSAP 3.15 (core + SplitText + Flip + Draggable), GridStack, SortableJS.
- Pest 5 + Pint. No usar PHPUnit directamente en tests nuevos.

Antes de usar una API de un paquete, verifica la versión instalada (`composer show`,
`package.json`, `vendor/`). No asumas APIs de Filament 3/4.

## Estructura

- `app/Focus/` — lógica de dominio (servicios/actions). Livewire y Filament sólo la llaman.
- `app/Models/` — Eloquent.
- `app/Filament/` — panel `/admin` (recursos, páginas, widgets).
- `app/Livewire/` — componentes del dashboard `/focus`.
- `resources/views/focus/` — Blade del dashboard.
- `resources/js/` — Vite (GSAP, GridStack, SortableJS).
- `data/` — persistencia por bind mount (NO versionar su contenido).
- `docs/demo-referencia.html` — referencia visual y de comportamiento original.

## Reglas de negocio (críticas)

- Marcar un padre marca todos sus descendientes; desmarcar los desmarca.
- El estado del padre es derivado (todos/completado parcial): no se guarda.
- Progreso = hojas completadas / hojas totales.
- Paso actual = primera hoja no completada en orden DFS por `sort`.
- "Dividir" una hoja limpia `done_at`.
- Toda mutación del árbol pasa por un servicio/action transaccional y tiene tests Pest.
- No inventar frases ni atribuirlas a personas reales. Sólo frases originales sin autor.

## Convenciones

- Mensajes y UI en español; lenguaje sin culpa (fechas vencidas en ámbar, nunca rojo).
- Estética Google Keep: tarjetas pastel, Figtree local, mucho aire, claro/oscuro.
- Nada de CDNs en producción. Fuentes y assets empaquetados.
- Respetar `prefers-reduced-motion` con `gsap.matchMedia()`.
- El timer es estado de servidor (`focus_sessions`), no sólo localStorage.
- Ejecuta `vendor/bin/pint --dirty --format agent` tras tocar PHP.
- Tests: `vendor/bin/pest` (config en `phpunit.xml`, BD en memoria).

## Docker

- Imagen multi-stage: node (assets) → composer (vendor) → serversideup/php 8.4 + NGINX.
- El contenedor arranca como root sólo para mapear PUID/PGID y preparar `./data`;
  PHP-FPM/NGINX corren como `www-data`.
- Sin volúmenes con nombre: `./data/database`, `./data/storage`, `./data/logs`.
- Entrypoint idempotente en `docker/entrypoint.d/2-focusmybrain-init.sh`.
- Cualquier comando artisan nuevo debe funcionar con `config:cache` (sin `env()` en runtime;
  usa `config()`).