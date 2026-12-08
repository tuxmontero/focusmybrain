# focusmybrain

Dashboard personal de enfoque, self-hosted y en español. Un monitor fijo (landscape o vertical)
muestra el roadmap de aprendizaje, el paso actual, el progreso y un temporizador de enfoque.
Se controla por VNC o desde otro equipo de la LAN.

**English:** [README.md](README.md)

**Estado:** completo (fases 1–5). Docker + Laravel 13 + Filament 5 + SQLite persistente; modelo y
servicio del árbol; panel completo; `/focus` con GridStack, timer flotante, frases, sincronización
y animaciones GSAP. **71 tests Pest en verde**.

## Qué es focusmybrain

focusmybrain es un dashboard de enfoque personal, self-hosted, pensado para vivir en una **pantalla
dedicada delante de ti**, no en otra pestaña del navegador. Muestra un único siguiente paso, el
progreso y el tiempo, y se controla desde otro equipo de la LAN o por VNC. El objetivo no es medirte:
es quitarte de delante la pregunta “¿y ahora qué hago?”.

## Pensado para TDAH

No es una app médica ni un tratamiento. Está diseñada con ideas que suelen ayudar a personas con
TDAH o dificultades de atención:

- **Una sola acción visible**: la pantalla no muestra una lista infinita; muestra “Ahora toca”.
- **Memoria externalizada**: roadmap, siguiente paso, ideas aparcadas y fechas viven fuera de tu cabeza.
- **Arranque de baja fricción**: un bloque de 10, 25 o 45 minutos y un botón. Sin configurar nada cada vez.
- **Conciencia del tiempo**: el timer siempre visible, el tiempo restante en la pestaña y Pomodoro con descansos.
- **Progreso sin culpa**: días con avance, no rachas que se rompen; las fechas vencidas son ámbar, nunca rojo.
- **Captura de distracciones sin abandonar la tarea**: input de ideas siempre visible y atajo `/`.
- **División de tareas grandes**: “¿Muy grande? Divídelo” convierte un paso en partes manejables.
- **Sin recarga manual**: el monitor se actualiza solo cada ~10 s y conserva el scroll.
- **Movimiento sutil**: animaciones que celebran avances, respetando `prefers-reduced-motion`.

## Stack

| Pieza | Versión |
|---|---|
| Laravel | 13.45 (PHP 8.4 en producción) |
| Filament | 5.12 (Livewire 4) |
| Base de datos | SQLite |
| Frontend | Blade + Livewire + Alpine + Tailwind 4 + Vite |
| Animación | GSAP 3.15 (SplitText, Flip, Draggable) |
| Layout | GridStack + SortableJS |
| Tests | Pest 5 |

## Arranque rápido

```bash
cp .env.example .env
# edita PUID/PGID si tu usuario no es 1000:1000 y, opcionalmente, ADMIN_EMAIL/ADMIN_PASSWORD
docker compose up -d --build
```

- Panel: <http://localhost:8080/admin>
- Login inicial: `ADMIN_EMAIL` (por defecto `admin@focusmybrain.local`).
- Si `ADMIN_PASSWORD` está vacío, la primera vez se genera una contraseña y se muestra
  **una sola vez** en los logs:

```bash
docker compose logs focusmybrain | grep -A1 "Contraseña generada"
```

Para restablecerla más tarde:

```bash
docker compose exec focusmybrain php artisan focus:ensure-admin --reset
```

Si `ADMIN_PASSWORD` sigue vacío, se generará otra y se mostrará en la salida.

Cambiar el puerto: `APP_PORT=9090` y `APP_URL=http://localhost:9090` en `.env`, después
`docker compose up -d`.

En el primer arranque se carga automáticamente el roadmap de ejemplo (`Mi ruta SRE 2027`) y 10
frases originales. El demo se siembra **una sola vez**: si lo borras desde el panel, no vuelve.
Para volver a cargarlo manualmente:

```bash
docker compose exec focusmybrain php artisan focus:seed-demo --force
```

## Panel `/admin`

- **Roadmaps**: CRUD, activar (solo uno puede estarlo) y duplicar con todo su árbol.
- **Editor de árbol**: arrastra con `⠿` para reordenar o cambiar de padre. `Enter` crea un hermano,
  `Tab` lo hace hijo del hermano anterior, `Shift+Tab` lo sube de nivel y `Backspace` en un título
  vacío lo borra. Los checks completan en cascada. Cada fase tiene fecha meta, color y progreso.
- **Frases**: CRUD y acción «Importar frases» aceptando una frase por línea con formato
  `frase — autor`.
- **Ideas estacionadas**: mover a la fase actual (como paso nuevo al final) o descartar.
- **Exportar / Importar**: JSON compatible con `docs/demo-referencia.html`; la importación siempre
  crea un roadmap nuevo. El roadmap de Kubernetes de roadmap.sh está en
  `docs/roadmaps/kubernetes-roadmap.json` y puede reimportarse desde esta página. Lo mismo para el
  roadmap `Homelab` en `docs/roadmaps/homelab-roadmap.json`.
- **Ajustes**: idioma de la interfaz (español/English), intervalo de frases, duraciones de bloque,
  descanso corto/largo, bloques por ciclo, auto-inicio del siguiente enfoque, sonido y tema de
  `/focus`.
- **Escritorio**: progreso total, días con avance (7 y 30), minutos de enfoque por día y progreso
  por fase.
## Dashboard `/focus`

Abre <http://localhost:8080/focus> a pantalla completa (sin el chrome de Filament). Usa la misma
sesión: si no has entrado, te redirige al login y luego vuelve a `/focus`.

- **Ahora toca**: el paso actual, su ruta, el siguiente paso, checkbox para completarlo y
  «¿Muy grande? Divídelo» (crea la primera parte con nombre inline).
- **Progreso**: porcentaje grande, barra y «N de M pasos · X hoy».
- **Semana**: 7 días con intensidad suave; cuenta días con avance, nunca rachas.
- **Roadmap**: solo la fase actual expandida; el resto compacto con su %. «Ver todo» abre el árbol
  completo con checks en cascada.
- **Ideas**: input siempre visible; atajo `/` para enfocarlo. Enter guarda y muestra
  «Estacionada. Vuelve a lo tuyo.».
- **Frases**: ponderadas por `weight`, sin repetir hasta agotar el ciclo; rotan al empezar un
  bloque, al completar pasos y cada N minutos (Ajustes, 20 por defecto).
- **Reloj y fecha**.

### Layout

- Botón **Editar diseño** o tecla `E`.
- Arrastra y redimensiona widgets con GridStack; la colocación es **libre** (puedes dejar huecos y
  los widgets no se compactan solos). En modo edición aparecen asas azules en las esquinas para
  cambiar el tamaño. La tipografía usa container queries y escala en proporción al cuadro, tanto
  al ampliarlo como al reducirlo. Oculta/muestra widgets con los chips y pulsa **Guardar**.
  Se guarda **un layout por orientación** (`landscape` y `portrait`) y se aplica automáticamente
  con `matchMedia('(orientation: portrait)')`.
- `Esc`/`Cancelar` descarta los cambios de esa sesión de edición.
- El layout por defecto está pensado para 1920×1080 y 1080×1920.

### Temporizador flotante

- Siempre fijo (aunque hagas scroll), arrastrable con GSAP Draggable + inercia; al soltar se pega
  a la esquina más cercana. Recuerda su posición por orientación.
- Bloques de 10/25/45 min (configurables en Ajustes). Muestra mm:ss, barra que se vacía, el paso
  y el % total. El título de la pestaña muestra el tiempo restante.
- **Pomodoro**: tras cada bloque, «Sí, hecho» o «Descansar» inician un descanso con temporizador
  propio. Cada 4 bloques completados toca un **descanso largo** (por defecto 5 min corto / 15 min
  largo, configurable). El descanso muestra su cuenta atrás y se puede saltar.
- Al terminar un enfoque: sonido suave (Web Audio, si está activado), pantalla «Tiempo cumplido.
  Levántate, agua, 5 minutos.» con «Sí, hecho», «10 min más» y «Descansar».
- Al terminar el descanso: «Descanso terminado» con «Empezar enfoque». Opcionalmente, en Ajustes
  puedes activar el **inicio automático del siguiente bloque de enfoque**.
- El estado vive en `focus_sessions` en el servidor (tipo `focus` o `break`): recargar o abrir
  `/focus` en otro equipo muestra el mismo timer. `/focus` se sincroniza cada ~10 s con `wire:poll`.
  Los descansos no cuentan como minutos de enfoque en las métricas.
## Idioma

El idioma del sistema se cambia en **Panel → Ajustes → Idioma** (`es` / `en`). Afecta al panel de
Filament (incluidas sus traducciones internas), a los textos de `/focus`, al reloj y a las etiquetas
del temporizador. El cambio se guarda en `settings` (`app.locale`) y se aplica en la siguiente
petición; `/focus` lo recibe en el siguiente poll (~10 s). **No se traduce el contenido**: títulos de
roadmaps, pasos, frases e ideas se mantienen tal cual los escribiste.

## Animaciones y accesibilidad

- GSAP core + **SplitText** para revelar las frases palabra a palabra; se desvanecen a los ~12 s y
  se renuevan en los momentos definidos (inicio de bloque, paso/fase completada, intervalo).
- **Conteo animado** del porcentaje y llenado de barras.
- El check “rebota” al marcar y las fases completadas emiten un brillo breve.
- **Flip** en el árbol al reordenar en Filament y al actualizar el roadmap de `/focus`; entrada
  escalonada de fases y plegado animado en el editor.
- Todo respeta `prefers-reduced-motion` con `gsap.matchMedia()` y CSS; con reducción de movimiento
  no hay animaciones ni SplitText.
- Nada de movimiento en bucle: el timer es el único ritmo constante.
- Figtree está empaquetada localmente; ningún CDN en producción.

## Calidad

- `vendor/bin/pest`: 65 tests, 235 aserciones.
- `vendor/bin/pint --dirty` para estilo.
- Verificado en Chrome real a 1920×1080 y 1080×1920: layout, tema claro/oscuro, edición y guardado,
  drag del timer, recarga con timer activo, “Tiempo cumplido”, “10 min más”, teclado y drag & drop
  del árbol.
- Healthcheck `/up`, build multi-stage y persistencia en `./data`.

## Docker: decisiones

- **serversideup/php:8.4-fpm-nginx**: imagen multi-arch (amd64/arm64), NGINX + PHP-FPM ya
  configurados para Laravel, usuario no-root para la app, healthcheck y entrypoints extensibles.
  Se descartó FrankenPHP por simplicidad operativa en Raspberry Pi y por el soporte nativo de
  NGINX/PHP-FPM, más predecible para `wire:poll`.
- **Multi-stage**: Node compila Vite; Composer instala `vendor` sin dev; el runtime sólo lleva
  lo necesario. `ext-intl` se instala en runtime porque Filament 5 la requiere.
- **El contenedor arranca como root sólo durante el entrypoint** para mapear `PUID/PGID`,
  crear la SQLite, aplicar migraciones y ajustar permisos. PHP-FPM y NGINX corren como
  `www-data`.
- **Sin volúmenes con nombre**. Persistencia por bind mounts:

| Host | Contenedor | Contenido |
|---|---|---|
| `./data/database` | `/data/database` | `database.sqlite` |
| `./data/storage` | `/var/www/html/storage/app` | clave de app y archivos |
| `./data/logs` | `/var/www/html/storage/logs` | logs de Laravel |

Las sesiones y la caché viven en SQLite (`SESSION_DRIVER=database`,
`CACHE_STORE=database`), así que recrear el contenedor no cierra la sesión del kiosko.

### Permisos

El entrypoint hace `chown -R PUID:PGID` sobre `./data`. Si ves errores de escritura:

```bash
id -u   # normalmente 1000
id -g
# ajusta PUID/PGID en .env y recrea:
docker compose up -d
sudo chown -R 1000:1000 data   # si hiciera falta
```

En hosts con SELinux, añade `:Z` a los bind mounts de `docker-compose.yml`.

## Backup y restauración

La SQLite debe copiarse en frío para evitar un snapshot a medias:

```bash
docker compose stop
cp -a data "focusmybrain-backup-$(date +%F)"
docker compose start
```

Restaurar:

```bash
docker compose stop
rm -rf data
cp -a focusmybrain-backup-2026-12-07 data
docker compose start
```

Incluye `data/storage/app-key` en el backup: sin ella se pierden los datos cifrados por Laravel
(no la SQLite en sí).

## Actualizar

```bash
cp -a data "focusmybrain-backup-$(date +%F)"
docker compose stop
git pull
docker compose up -d --build
docker compose logs -f focusmybrain
```

El entrypoint vuelve a ejecutar migraciones, enlaces y cachés de forma idempotente.

## Operación

```bash
docker compose ps
docker compose logs -f focusmybrain
docker compose exec focusmybrain php artisan about
docker compose exec focusmybrain php artisan migrate:status
```

Healthcheck: `GET /up` (200). El compose lo consulta cada 20 s.

## Tests

Con PHP 8.3+ y Composer en local:

```bash
composer install
npm install
vendor/bin/pest
vendor/bin/pint --dirty
```

Los tests usan SQLite en memoria (`phpunit.xml`), no tocan `./data`.

## Kiosko en Raspberry Pi

Apunta Chromium a `http://<ip-del-servidor>:8080/focus`. Inicia sesión una vez y marca
**recordarme**; el login vuelve solo a `/focus`.

### X11 (Raspberry Pi OS con escritorio X11)

```bash
mkdir -p ~/.config/autostart
cat > ~/.config/autostart/focusmybrain.desktop <<'EOF'
[Desktop Entry]
Type=Application
Name=focusmybrain
Exec=chromium --kiosk --app=http://192.168.1.50:8080/focus --no-first-run --disable-session-crashed-bubble --password-store=basic --user-data-dir=/home/pi/.config/focusmybrain-chromium
X-GNOME-Autostart-enabled=true
EOF
```

Evita el salvapantallas: `xset s off -dpms` en el autostart. Opcional: `unclutter -idle 0.5`
para ocultar el cursor.

### Wayland (Raspberry Pi OS Bookworm, Wayfire/labwc)

```bash
chromium --kiosk --ozone-platform=wayland \
  --app=http://192.168.1.50:8080/focus \
  --no-first-run --disable-session-crashed-bubble \
  --password-store=basic --user-data-dir=/home/pi/.config/focusmybrain-chromium
```

En Wayfire añádelo a `~/.config/wayfire.ini` (`[autostart]`); en labwc, a
`~/.config/labwc/autostart`. Desactiva el apagado de pantalla desde la configuración del
escritorio o con `wlopm --on`.

## Licencia

MIT (ver `LICENSE`).