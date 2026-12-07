import { GridStack } from 'gridstack';
import 'gridstack/dist/gridstack.min.css';
import { gsap } from 'gsap';
import { Draggable } from 'gsap/Draggable';
import { InertiaPlugin } from 'gsap/InertiaPlugin';

gsap.registerPlugin(Draggable, InertiaPlugin);

const WIDGETS = ['now', 'progress', 'week', 'clock', 'roadmap', 'parking', 'quotes'];
const TIMER_MARGIN = 16;

let grid = null;
let layouts = {};
let orientation = 'landscape';
let editing = false;
let timerDrag = null;
let timerInterval = null;
let timerOverTriggered = false;
let audioContext = null;
let initialized = false;

function focusRoot() {
    return document.getElementById('fmb-focus');
}

function wire() {
    const root = focusRoot();

    if (!root) {
        return null;
    }

    const componentElement = root.closest('[wire\\:id]') ?? root;
    const component = componentElement.__livewire
        ?? (componentElement.getAttribute('wire:id') && window.Livewire
            ? window.Livewire.find(componentElement.getAttribute('wire:id'))
            : null);

    return component?.$wire ?? null;
}

function currentOrientation() {
    return window.matchMedia('(orientation: portrait)').matches ? 'portrait' : 'landscape';
}

function currentLayout() {
    return layouts[orientation] ?? layouts.landscape ?? { items: [], hidden: [] };
}

function widgetElements() {
    return Array.from(document.querySelectorAll('#fmb-grid [data-widget]'));
}

function cellHeightFor(value) {
    const rows = value === 'portrait' ? 25 : 12.5;
    const available = window.innerHeight - (value === 'portrait' ? 100 : 105);

    return Math.max(48, Math.round(available / rows));
}

function applyLayout(targetOrientation = orientation) {
    if (!grid) {
        return;
    }

    const root = focusRoot();

    if (!root) {
        return;
    }

    layouts = JSON.parse(root.dataset.layouts || '{}');
    orientation = targetOrientation;

    const layout = currentLayout();

    grid.onResize();
    grid.cellHeight(cellHeightFor(orientation));

    widgetElements().forEach((element) => {
        element.classList.remove('is-hidden');

        if (!element.gridstackNode) {
            grid.makeWidget(element);
        }
    });

    grid.load(layout.items ?? [], false);

    const hidden = new Set(layout.hidden ?? []);

    widgetElements().forEach((element) => {
        if (hidden.has(element.dataset.widget)) {
            element.classList.add('is-hidden');

            if (element.gridstackNode) {
                try {
                    grid.removeWidget(element, false);
                } catch (error) {
                    // GridStack puede lanzar un removeChild al desmontar handlers; el DOM se conserva.
                }
            }
        }
    });

    document.querySelectorAll('[data-widget-toggle]').forEach((button) => {
        button.setAttribute('aria-pressed', hidden.has(button.dataset.widgetToggle) ? 'false' : 'true');
    });
}

function syncLayoutFromGrid() {
    if (!grid) {
        return null;
    }

    const items = (grid.save(false) || [])
        .filter((node) => node.id && WIDGETS.includes(node.id))
        .map((node) => ({
            id: node.id,
            x: node.x ?? 0,
            y: node.y ?? 0,
            w: node.w ?? 4,
            h: node.h ?? 2,
        }));

    const hidden = widgetElements()
        .filter((element) => element.classList.contains('is-hidden'))
        .map((element) => element.dataset.widget);

    return { orientation, items, hidden };
}

async function startEditing() {
    if (editing || !grid) {
        return;
    }

    editing = true;
    const root = focusRoot();
    root?.classList.add('is-editing');

    const bar = document.querySelector('[data-editbar]');
    if (bar) {
        bar.hidden = false;
    }

    grid.enableMove(true);
    grid.enableResize(true);

    try {
        await wire()?.startLayoutEdit();
    } catch (error) {
        // Si la sesión caduca, Livewire redirige; no hay nada que hacer aquí.
    }

    applyLayout(orientation);
}

async function stopEditing({ cancel = false } = {}) {
    if (!editing || !grid) {
        return;
    }

    editing = false;
    const root = focusRoot();
    root?.classList.remove('is-editing');

    const bar = document.querySelector('[data-editbar]');
    if (bar) {
        bar.hidden = true;
    }

    const payload = cancel ? null : syncLayoutFromGrid();

    if (payload) {
        layouts[orientation] = { items: payload.items, hidden: payload.hidden };
    }

    try {
        if (cancel) {
            await wire()?.cancelLayoutEdit();
        } else {
            const layout = layouts[orientation];

            await wire()?.saveLayout({
                orientation,
                items: layout.items,
                hidden: layout.hidden,
            });
        }
    } catch (error) {
        // El guardado puede fallar si la sesión caducó; el servidor sigue siendo la fuente de verdad.
    }

    applyLayout(orientation);
}

function toggleWidget(widgetId) {
    if (!grid) {
        return;
    }

    const element = document.querySelector(`#fmb-grid [data-widget="${widgetId}"]`);
    const button = document.querySelector(`[data-widget-toggle="${widgetId}"]`);

    if (!element) {
        return;
    }

    const isHidden = element.classList.contains('is-hidden');

    if (isHidden) {
        element.classList.remove('is-hidden');

        if (!element.gridstackNode) {
            grid.makeWidget(element);
        }

        button?.setAttribute('aria-pressed', 'true');
    } else {
        element.classList.add('is-hidden');

        if (element.gridstackNode) {
            try {
                grid.removeWidget(element, false);
            } catch (error) {
                // Ver nota en applyLayout().
            }
        }

        button?.setAttribute('aria-pressed', 'false');
    }
}

/* Timer ------------------------------------------------------------------ */
function timerElement() {
    return document.getElementById('fmb-timer');
}

function savedTimerPosition() {
    try {
        const saved = JSON.parse(localStorage.getItem(`fmb.timer.${orientation}`) || 'null');

        return saved && Number.isFinite(saved.x) && Number.isFinite(saved.y) ? saved : null;
    } catch (error) {
        return null;
    }
}

function clampTimerPosition(x, y) {
    const element = timerElement();

    if (!element) {
        return { x, y };
    }

    const maxX = Math.max(TIMER_MARGIN, window.innerWidth - element.offsetWidth - TIMER_MARGIN);
    const maxY = Math.max(TIMER_MARGIN, window.innerHeight - element.offsetHeight - TIMER_MARGIN);

    return {
        x: Math.max(TIMER_MARGIN, Math.min(x, maxX)),
        y: Math.max(TIMER_MARGIN, Math.min(y, maxY)),
    };
}

function snapTimerToCorner() {
    const element = timerElement();

    if (!element || !timerDrag) {
        return;
    }

    const maxX = Math.max(TIMER_MARGIN, window.innerWidth - element.offsetWidth - TIMER_MARGIN);
    const maxY = Math.max(TIMER_MARGIN, window.innerHeight - element.offsetHeight - TIMER_MARGIN);
    const x = timerDrag.x < maxX / 2 ? TIMER_MARGIN : maxX;
    const y = timerDrag.y < maxY / 2 ? TIMER_MARGIN : maxY;

    gsap.to(element, {
        x,
        y,
        duration: 0.32,
        ease: 'power2.out',
        onComplete: () => saveTimerPosition(x, y),
    });
}

function saveTimerPosition(x, y) {
    localStorage.setItem(`fmb.timer.${orientation}`, JSON.stringify({ x, y }));
}

function placeTimer({ keepPosition = true } = {}) {
    const element = timerElement();

    if (!element) {
        return;
    }

    const maxX = Math.max(TIMER_MARGIN, window.innerWidth - element.offsetWidth - TIMER_MARGIN);
    const maxY = Math.max(TIMER_MARGIN, window.innerHeight - element.offsetHeight - TIMER_MARGIN);
    const saved = keepPosition ? savedTimerPosition() : null;
    const position = saved ?? { x: maxX, y: maxY };
    const clamped = clampTimerPosition(position.x, position.y);

    gsap.set(element, { x: clamped.x, y: clamped.y });

    if (timerDrag) {
        timerDrag.applyBounds({
            minX: TIMER_MARGIN,
            minY: TIMER_MARGIN,
            maxX,
            maxY,
        });
    }
}

function initTimerDrag() {
    const element = timerElement();

    if (!element) {
        return;
    }

    if (!timerDrag) {
        placeTimer({ keepPosition: false });

        timerDrag = Draggable.create(element, {
            type: 'x,y',
            trigger: '.fmb-timer-drag',
            inertia: true,
            edgeResistance: 0.82,
            bounds: {
                minX: TIMER_MARGIN,
                minY: TIMER_MARGIN,
                maxX: window.innerWidth - element.offsetWidth - TIMER_MARGIN,
                maxY: window.innerHeight - element.offsetHeight - TIMER_MARGIN,
            },
            onPress() {
                gsap.killTweensOf(element);
            },
            onDragEnd() {
                snapTimerToCorner();
            },
        })[0];
    } else {
        placeTimer();
    }
}

function destroyTimerDrag() {
    if (timerDrag) {
        timerDrag.kill();
        timerDrag = null;
    }
}

function unlockAudio() {
    if (!audioContext) {
        const AudioCtx = window.AudioContext || window.webkitAudioContext;
        if (AudioCtx) {
            audioContext = new AudioCtx();
        }
    }

    audioContext?.resume().catch(() => {});
}

function playChime() {
    const element = timerElement();

    if (!element || element.dataset.sound !== '1') {
        return;
    }

    unlockAudio();

    if (!audioContext) {
        return;
    }

    [0, 0.34, 0.68].forEach((offset) => {
        const oscillator = audioContext.createOscillator();
        const gain = audioContext.createGain();
        const start = audioContext.currentTime + offset;

        oscillator.frequency.value = 660;
        gain.gain.setValueAtTime(0.0001, start);
        gain.gain.exponentialRampToValueAtTime(0.18, start + 0.03);
        gain.gain.exponentialRampToValueAtTime(0.0001, start + 0.3);
        oscillator.connect(gain).connect(audioContext.destination);
        oscillator.start(start);
        oscillator.stop(start + 0.32);
    });
}

function formatRemaining(seconds) {
    const minutes = Math.floor(seconds / 60);
    const rest = Math.max(0, seconds % 60);

    return `${minutes}:${String(rest).padStart(2, '0')}`;
}

function updateTimer() {
    const element = timerElement();

    if (!element) {
        return;
    }

    if (timerInterval) {
        window.clearInterval(timerInterval);
        timerInterval = null;
    }

    const mode = element.dataset.mode;
    const clock = element.querySelector('[data-timer-clock]');
    const bar = element.querySelector('[data-timer-bar]');

    if (mode !== 'running') {
        timerOverTriggered = false;

        if (clock) {
            clock.textContent = '0:00';
        }

        if (bar) {
            bar.style.width = '0%';
        }

        document.title = mode === 'over' ? 'Tiempo cumplido · focusmybrain' : 'focusmybrain';

        return;
    }

    const endsAt = Date.parse(element.dataset.endsAt || '');
    const serverNow = Date.parse(element.dataset.serverNow || '');
    const total = Number(element.dataset.total || 0);

    if (!Number.isFinite(endsAt) || !Number.isFinite(serverNow)) {
        return;
    }

    const offset = Date.now() - serverNow;

    const paint = () => {
        const remaining = Math.max(0, Math.floor((endsAt - (Date.now() - offset)) / 1000));

        if (clock) {
            clock.textContent = formatRemaining(remaining);
        }

        if (bar && total > 0) {
            bar.style.width = `${Math.max(0, Math.min(100, (remaining / total) * 100))}%`;
        }

        document.title = `${formatRemaining(remaining)} · focusmybrain`;

        if (remaining <= 0) {
            window.clearInterval(timerInterval);
            timerInterval = null;

            if (!timerOverTriggered) {
                timerOverTriggered = true;
                playChime();
                document.title = 'Tiempo cumplido · focusmybrain';

                window.setTimeout(() => {
                    wire()?.$refresh?.();
                }, 250);
            }
        }
    };

    paint();
    timerInterval = window.setInterval(paint, 1000);
}

/* Clock and shortcuts ------------------------------------------------------ */
function updateClock() {
    const root = focusRoot();
    const timezone = root?.dataset.timezone || 'Europe/Amsterdam';
    const now = new Date();

    const time = new Intl.DateTimeFormat('es-NL', {
        timeZone: timezone,
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(now);

    const date = new Intl.DateTimeFormat('es-NL', {
        timeZone: timezone,
        weekday: 'long',
        day: 'numeric',
        month: 'long',
    }).format(now);

    document.querySelectorAll('[data-clock-time]').forEach((element) => {
        element.textContent = time;
    });

    document.querySelectorAll('[data-clock-date]').forEach((element) => {
        element.textContent = date;
    });
}

let toastTimeout = null;

function showToast(message) {
    const toast = document.getElementById('fmb-toast');

    if (!toast || !message) {
        return;
    }

    toast.textContent = message;
    toast.classList.add('is-visible');
    window.clearTimeout(toastTimeout);
    toastTimeout = window.setTimeout(() => toast.classList.remove('is-visible'), 3000);
}

function isTypingTarget(target) {
    return target instanceof HTMLElement
        && (target.matches('input, textarea, select') || target.isContentEditable);
}

/* Livewire lifecycle ------------------------------------------------------ */
function refreshAfterMorph() {
    const root = focusRoot();

    if (!root) {
        return;
    }

    layouts = JSON.parse(root.dataset.layouts || '{}');

    if (editing) {
        root.classList.add('is-editing');
        grid?.enableMove(true);
        grid?.enableResize(true);
    } else {
        root.classList.remove('is-editing');
        applyLayout(orientation);
    }

    initTimerDrag();
    updateTimer();
    updateClock();
}

function initFocus() {
    const root = focusRoot();
    const gridElement = document.getElementById('fmb-grid');

    if (!root || !gridElement) {
        return;
    }

    if (initialized) {
        refreshAfterMorph();

        return;
    }

    initialized = true;

    layouts = JSON.parse(root.dataset.layouts || '{}');
    orientation = currentOrientation();

    if (!grid) {
        grid = GridStack.init(
            {
                column: 12,
                cellHeight: cellHeightFor(orientation),
                margin: 10,
                float: false,
                minRow: 1,
                handle: '.widget-drag',
                draggable: { handle: '.widget-drag' },
                resizable: { handles: 'se,sw,ne,nw,e,w,s,n' },
                disableOneColumnMode: true,
            },
            gridElement,
        );

        grid.enableMove(true);
        grid.enableResize(true);
    }

    applyLayout(orientation);
    initTimerDrag();
    updateTimer();
    updateClock();

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;

        if (!target) {
            return;
        }

        if (target.closest('[data-layout-save]')) {
            event.preventDefault();
            stopEditing();

            return;
        }

        if (target.closest('[data-layout-cancel]')) {
            event.preventDefault();
            stopEditing({ cancel: true });

            return;
        }

        if (target.closest('[data-layout-edit]')) {
            event.preventDefault();

            if (editing) {
                stopEditing({ cancel: true });
            } else {
                startEditing();
            }

            return;
        }

        const chip = target.closest('[data-widget-toggle]');

        if (chip) {
            event.preventDefault();
            toggleWidget(chip.dataset.widgetToggle);
        }
    });

    document.addEventListener('pointerdown', unlockAudio, { once: true });

    window.addEventListener('resize', () => {
        orientation = currentOrientation();
        applyLayout(orientation);
        placeTimer();
    });

    window.matchMedia('(orientation: portrait)').addEventListener('change', () => {
        orientation = currentOrientation();
        destroyTimerDrag();
        applyLayout(orientation);
        initTimerDrag();
    });

    document.addEventListener('keydown', (event) => {
        if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.altKey) {
            return;
        }

        if (isTypingTarget(event.target)) {
            return;
        }

        if (event.key === '/') {
            event.preventDefault();
            document.querySelector('[data-park-input]')?.focus();
        }

        if (event.key.toLowerCase() === 'e') {
            event.preventDefault();

            if (editing) {
                stopEditing({ cancel: true });
            } else {
                startEditing();
            }
        }
    });

    if (window.Livewire) {
        try {
            window.Livewire.hook('morphed', refreshAfterMorph);
        } catch (error) {
            // Sin hooks: al menos mantenemos el timer vivo.
        }
    }

    window.addEventListener('fmb-toast', (event) => {
        const detail = event.detail ?? {};
        showToast(detail.message ?? detail[0] ?? '');
    });

    window.addEventListener('fmb-idea-parked', () => {
        window.setTimeout(() => {
            wire()?.set('parkedMessage', null);
        }, 5000);
    });
}

window.fmbFocus = { startEditing, stopEditing, applyLayout, toggleWidget, getGrid: () => grid };

document.addEventListener('DOMContentLoaded', initFocus);
document.addEventListener('livewire:init', () => {
    initFocus();
    window.Livewire?.hook('morphed', refreshAfterMorph);
});