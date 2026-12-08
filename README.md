# focusmybrain

**A self-hosted, ADHD-friendly focus dashboard for an always-on screen.**

Spanish version: [README.es.md](README.es.md)

focusmybrain is a personal learning dashboard that lives on a **dedicated display in front of you**,
not in another browser tab. It shows one next action, your roadmap, progress, a floating focus timer
and gentle encouragement. You can control it from another computer on the LAN or over VNC; the
screen itself can stay untouched, always on, in kiosk mode.

It is built for people who get distracted easily — including people with ADHD traits, diagnosed or
not. The point is not to measure productivity or create pressure. The point is to remove the
“what should I do now?” question and make it easier to start, return and keep going.

> This is a personal tool, not a medical device or a treatment. It is inspired by common
> ADHD-friendly practices: one thing at a time, externalized memory, low-friction starting,
> visible time and guilt-free progress.

## Designed for ADHD

- **One visible action**: the screen leads with “Now — just this”. The rest of the roadmap is
  progressively disclosed.
- **Externalized working memory**: roadmap, next step, due dates, parked ideas and progress live
  outside your head.
- **Low activation energy**: start a 10, 25 or 45 minute block with one click. No setup ritual.
- **Time blindness support**: a fixed, always-visible timer, countdown in the tab title, Pomodoro
  breaks and a clear “time is up” screen.
- **Progress without guilt**: the week counts days with progress, never streaks that break.
  Overdue dates are amber and say “the date passed — adjust it without guilt”.
- **Capture distractions without leaving the task**: an always-visible idea box and the `/` shortcut.
- **Break big steps down**: “Too big? Split it” turns one step into smaller pieces.
- **No manual refresh**: the kiosk polls the server every ~10 seconds, keeps its scroll position and
  updates from another device automatically.
- **Calm motion**: subtle GSAP animations celebrate progress and respect `prefers-reduced-motion`.

## Features

### Focus dashboard (`/focus`)

- Current step, its phase path, the next step, and a large checkbox.
- Animated total percentage, progress bar and daily count.
- Seven-day consistency view based on completed leaf steps.
- Focus roadmap: current phase expanded, other phases compact with their percentage; “View all”
  opens the full tree with cascading checkboxes.
- Parked ideas with instant capture and a “Parked. Back to what you were doing.” message.
- Weighted encouragement quotes, without repeats until the cycle is exhausted.
- Clock and date, localized to the selected language.
- GridStack layout editor: drag, resize, show/hide widgets and save **one layout per orientation**
  (landscape / portrait). Typography scales with each widget.
- Floating Pomodoro timer: draggable with inertia and corner snap; remembers its position per
  orientation; server-backed state survives reloads and appears on other devices.
- Pomodoro: focus blocks, short breaks, long breaks every four completed focus blocks, round
  counter, optional auto-start of the next focus block, Web Audio chime.

### Admin panel (`/admin`, Filament)

- Roadmaps CRUD, activate one roadmap, duplicate a roadmap with its full tree.
- Dedicated tree editor with drag & drop reorder/re-parent, inline titles, cascading checks, due
  dates and colors per phase, child/sibling creation and Google Keep-style shortcuts:
  `Enter` sibling, `Tab` child, `Shift+Tab` outdent, `Backspace` on empty deletes.
- Quotes CRUD and bulk import (`quote — author` per line).
- Parked ideas with “move to current phase” and “discard”.
- Roadmap JSON export/import compatible with the bundled demo.
- Settings: interface language (Spanish/English), quote interval, focus block durations, short and
  long break lengths, rounds per cycle, auto-start, sound and theme.
- Dashboard widgets: total progress, days with progress (7/30), focus minutes per day and phases.
- English and Spanish UI; content you write is never translated automatically.

### Data model and domain rules

- SQLite only. Tree items have arbitrary depth; phases are root items.
- Marking a parent marks all descendant leaves; unmarking clears them.
- Parent state is derived, never stored.
- Progress = completed leaves / total leaves, per phase and overall.
- Current step = first incomplete leaf in DFS order by `sort`.
- All tree mutations go through a transactional service, covered by Pest tests.
- Only one active roadmap is enforced in the application and by a SQLite partial unique index.

## Stack

| Layer | Version |
|---|---|
| Laravel | 13.45 (PHP 8.4 in production) |
| Filament | 5.12 |
| Livewire | 4 |
| Database | SQLite |
| Frontend | Blade, Livewire, Alpine, Tailwind 4, Vite |
| Motion | GSAP 3.15 (SplitText, Flip, Draggable, Inertia) |
| Layout / sorting | GridStack, SortableJS |
| Tests | Pest 5 |

## Quick start

```bash
cp .env.example .env
# Set PUID/PGID to your host user/group if they are not 1000:1000.
# Optionally set ADMIN_EMAIL / ADMIN_PASSWORD.
docker compose up -d --build
```

Open:

- Focus screen: <http://localhost:8080/focus>
- Admin panel: <http://localhost:8080/admin>

The root URL redirects to `/focus`.

### First login

The initial admin is created on first boot from `ADMIN_EMAIL`. If `ADMIN_PASSWORD` is empty, a
random password is generated and printed **once** in the container logs:

```bash
docker compose logs focusmybrain | grep -A1 "Contraseña generada"
```

Reset it later with:

```bash
docker compose exec focusmybrain php artisan focus:ensure-admin --reset
```

On first boot the demo roadmap and ten original quotes are seeded once. Deleting the demo from the
panel does not bring it back.

Change the published port:

```dotenv
APP_PORT=9090
APP_URL=http://localhost:9090
```

Then run `docker compose up -d`.

## Language

Change the system language in **Settings → Language** (`es` / `en`). It applies to the admin panel
(including Filament’s own translations), `/focus`, the clock and timer labels. The change is stored
in `settings` as `app.locale` and takes effect on the next request; the kiosk receives it on the next
poll (~10 s). Your roadmap titles, steps, quotes and parked ideas are never translated automatically.

## Docker

The image is multi-stage:

1. Node builds Vite assets.
2. Composer installs production dependencies.
3. Runtime is `serversideup/php:8.4-fpm-nginx` (multi-arch amd64/arm64).

Why `serversideup/php`: it provides NGINX + PHP-FPM already configured for Laravel, multi-arch
images, a non-root application user and an extensible entrypoint. FrankenPHP was not chosen because
the NGINX/PHP-FPM stack is more predictable for a small self-hosted kiosk and `wire:poll`.

The container starts as root only during initialization to map `PUID/PGID`, create the SQLite file,
run migrations and fix permissions. PHP-FPM and NGINX run as `www-data`.

There are **no named volumes**. Persistence uses bind mounts:

| Host | Container | Content |
|---|---|---|
| `./data/database` | `/data/database` | `database.sqlite` |
| `./data/storage` | `/var/www/html/storage/app` | app key and files |
| `./data/logs` | `/var/www/html/storage/logs` | Laravel logs |

Sessions and cache are stored in SQLite, so recreating the container does not log out the kiosk.
The entrypoint is idempotent: it creates the database, migrates, links storage, creates the admin,
seeds the demo once, and refreshes config/route/view/Filament caches.

### Permissions

```bash
id -u
id -g
# put those values in .env as PUID/PGID, then recreate:
docker compose up -d
sudo chown -R 1000:1000 data   # only if needed
```

On SELinux hosts, add `:Z` to the bind mounts in `docker-compose.yml`.

## Backup and restore

Copy SQLite while the container is stopped:

```bash
docker compose stop
cp -a data "focusmybrain-backup-$(date +%F)"
docker compose start
```

Restore:

```bash
docker compose stop
rm -rf data
cp -a focusmybrain-backup-2026-12-07 data
docker compose start
```

Keep `data/storage/app-key` in the backup. Without it, encrypted Laravel data cannot be decrypted.

## Update

```bash
cp -a data "focusmybrain-backup-$(date +%F)"
docker compose stop
git pull
docker compose up -d --build
docker compose logs -f focusmybrain
```

## Operations

```bash
docker compose ps
docker compose logs -f focusmybrain
docker compose exec focusmybrain php artisan about
docker compose exec focusmybrain php artisan migrate:status
```

Healthcheck: `GET /up`.

## Tests and development

```bash
composer install
npm install
vendor/bin/pest
vendor/bin/pint --dirty
```

The suite currently has **71 tests / 263 assertions** and uses SQLite in memory; it does not touch `./data`.
Coverage includes the tree,
derived state, progress, current step, split/move, one-active-roadmap, timer/Pomodoro, quotes,
layouts, JSON import/export, parked ideas, locale switching and admin pages.

## Kiosk on a Raspberry Pi

Point Chromium at `http://<server-ip>:8080/focus`, log in once and check **remember me**. The login
returns to `/focus`. Use a dedicated Chromium profile and disable screen blanking.

### X11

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

Add `xset s off -dpms` to the autostart. Optionally use `unclutter -idle 0.5` to hide the cursor.

### Wayland (Wayfire / labwc)

```bash
chromium --kiosk --ozone-platform=wayland \
  --app=http://192.168.1.50:8080/focus \
  --no-first-run --disable-session-crashed-bubble \
  --password-store=basic --user-data-dir=/home/pi/.config/focusmybrain-chromium
```

Add it to `~/.config/wayfire.ini` (`[autostart]`) or `~/.config/labwc/autostart`. Disable screen
blanking in the desktop settings or with `wlopm --on`.

## Included example data

- `docs/demo-referencia.html` — the original design/behaviour reference.
- `docs/roadmaps/kubernetes-roadmap.json` — a Spanish-language import of roadmap.sh/kubernetes.
- `docs/roadmaps/homelab-roadmap.json` — a Homelab roadmap covering Proxmox, Terraform, Ansible,
  Kubernetes, GitOps, platform services and CI/CD.

Import any of them from **Admin → Export / Import**. Example roadmaps are personal starting points;
they do not overwrite your existing data.

## License

MIT. See [LICENSE](LICENSE).