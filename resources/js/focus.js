import { GridStack } from 'gridstack';
import 'gridstack/dist/gridstack.min.css';
import { gsap } from 'gsap';
import { Draggable } from 'gsap/Draggable';
import { Flip } from 'gsap/Flip';
import { InertiaPlugin } from 'gsap/InertiaPlugin';
import { SplitText } from 'gsap/SplitText';

gsap.registerPlugin(Draggable, Flip, InertiaPlugin, SplitText);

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
let roadmapScrollTop = 0;
let pageScrollY = 0;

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

function prepareGridHandles() {
    if (!grid) {
        return;
    }

    grid.engine?.nodes?.forEach((node) => {
        if (!node.el) {
            return;
        }

        const resizable = node.el.ddElement?.ddResizable;

        if (!resizable) {
            try {
                grid.prepareDragDrop?.(node.el, true);
            } catch (error) {
                // Se reintenta en el siguiente morph.
            }

            return;
        }

        resizable.handlers?.forEach((handle) => {
            if (handle.el && ! handle.el.isConnected) {
                node.el.appendChild(handle.el);
            }
        });
    });

    grid.enableMove(true);
    grid.enableResize(true);
}

function restoreGridStyles() {
    if (!grid) {
        return;
    }

    grid.el.style.setProperty('--gs-column-width', `${100 / grid.getColumn()}%`);

    const cellHeight = grid.opts?.cellHeight;
    const cellHeightUnit = grid.opts?.cellHeightUnit ?? 'px';

    if (cellHeight !== undefined) {
        grid.el.style.setProperty('--gs-cell-height', `${cellHeight}${cellHeightUnit}`);
    }

    const marginUnit = grid.opts?.marginUnit ?? 'px';

    ['Top', 'Right', 'Bottom', 'Left'].forEach((side) => {
        const value = grid.opts?.[`margin${side}`];

        if (value !== undefined) {
            grid.el.style.setProperty(
                `--gs-item-margin-${side.toLowerCase()}`,
                `${value}${marginUnit}`,
            );
        }
    });

    grid.engine?.nodes?.forEach((node) => {
        if (node.el) {
            grid._writePosAttr?.(node.el, node);
        }
    });

    grid._updateContainerHeight?.();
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

    restoreGridStyles();
}

function syncLayoutFromGrid() {
    if (!grid) {
        return null;
    }

    const activeOrientation = currentOrientation();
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

    return { orientation: activeOrientation, items, hidden };
}

async function startEditing() {
    if (editing || !grid) {
        return;
    }

    orientation = currentOrientation();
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
    window.setTimeout(prepareGridHandles, 0);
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
        layouts[payload.orientation] = { items: payload.items, hidden: payload.hidden };
    }

    try {
        if (cancel) {
            await wire()?.cancelLayoutEdit();
        } else {
            const saveOrientation = currentOrientation();
            const layout = layouts[saveOrientation];

            await wire()?.saveLayout({
                orientation: saveOrientation,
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

        const type = element.dataset.type;
        const breakOverTitle = element.dataset.breakOverTitle || 'Descanso terminado · focusmybrain';
        const focusOverTitle = element.dataset.overTitle || 'Tiempo cumplido · focusmybrain';

        document.title = mode === 'over'
            ? (type === 'break' ? breakOverTitle : focusOverTitle)
            : 'focusmybrain';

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
                document.title = element.dataset.type === 'break'
                    ? (element.dataset.breakOverTitle || 'Descanso terminado · focusmybrain')
                    : (element.dataset.overTitle || 'Tiempo cumplido · focusmybrain');

                window.setTimeout(() => {
                    const client = wire();

                    if (client?.call) {
                        client.call('refreshState');
                    } else {
                        client?.$refresh?.();
                    }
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
    const intlLocale = root?.dataset.intlLocale || 'es-NL';
    const now = new Date();

    if (root?.dataset.locale) {
        document.documentElement.lang = root.dataset.locale;
    }

    const time = new Intl.DateTimeFormat(intlLocale, {
        timeZone: timezone,
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    }).format(now);

    const date = new Intl.DateTimeFormat(intlLocale, {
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

/* Animaciones ------------------------------------------------------------- */
let motionEnabled = true;
const motionMedia = gsap.matchMedia();

motionMedia.add('(prefers-reduced-motion: reduce)', () => {
    motionEnabled = false;
});

motionMedia.add('(prefers-reduced-motion: no-preference)', () => {
    motionEnabled = true;
});

let lastPercent = null;
let lastQuoteId = null;
let quoteSplit = null;
let quoteFade = null;
let quoteFaded = false;
let treeFlipState = null;
let treeInitialized = false;
let lastFullTree = null;
let phaseDoneIds = new Set();
let phaseTrackerInitialized = false;
const barWidths = new WeakMap();

function animatePercent() {
    const element = document.querySelector('.fmb-pct-number');

    if (!element) {
        return;
    }

    const target = Number.parseInt(element.textContent, 10) || 0;

    if (!motionEnabled) {
        element.textContent = String(target);
        lastPercent = target;

        return;
    }

    if (lastPercent === target) {
        return;
    }

    const start = lastPercent ?? 0;
    lastPercent = target;
    const proxy = { value: start };

    gsap.to(proxy, {
        value: target,
        duration: 0.9,
        ease: 'power2.out',
        onUpdate() {
            element.textContent = String(Math.round(proxy.value));
        },
        onComplete() {
            element.textContent = String(target);
        },
    });
}

function animateBars() {
    document.querySelectorAll('.fmb-progress-bar i, .fmb-phase-bar i').forEach((bar) => {
        const target = Number.parseFloat(bar.style.width) || 0;
        const previous = barWidths.get(bar) ?? 0;

        barWidths.set(bar, target);

        if (!motionEnabled || previous === target) {
            return;
        }

        gsap.fromTo(
            bar,
            { width: `${previous}%` },
            { width: `${target}%`, duration: 0.7, ease: 'power2.out' },
        );
    });
}

function animatePhaseGlow() {
    const cards = Array.from(
        document.querySelectorAll('.fmb-phase-card[data-phase-id], .fmb-phase-compact[data-phase-id]'),
    );
    const nextDone = new Set();

    cards.forEach((card) => {
        const id = card.dataset.phaseId;
        const isDone = card.classList.contains('is-done');

        if (isDone) {
            nextDone.add(id);
        }

        if (phaseTrackerInitialized && motionEnabled && isDone && !phaseDoneIds.has(id)) {
            gsap.fromTo(
                card,
                { boxShadow: '0 0 0 0 rgba(129, 201, 149, 0)' },
                {
                    boxShadow: '0 0 0 5px rgba(129, 201, 149, 0.32)',
                    yoyo: true,
                    repeat: 1,
                    duration: 0.45,
                    ease: 'power2.out',
                },
            );

            gsap.fromTo(
                card,
                { scale: 1 },
                { scale: 1.008, yoyo: true, repeat: 1, duration: 0.22, ease: 'power2.out' },
            );
        }
    });

    phaseDoneIds = nextDone;
    phaseTrackerInitialized = true;
}

function animateQuote() {
    const block = document.querySelector('[data-quote-block]');

    if (!block) {
        return;
    }

    const quoteId = block.dataset.quoteId;

    if (quoteId === lastQuoteId) {
        if (quoteFaded) {
            const currentText = block.querySelector('[data-quote-text]');

            if (currentText) {
                gsap.set(currentText, { opacity: 0.18 });
            }
        }

        return;
    }

    lastQuoteId = quoteId;
    quoteFaded = false;

    const text = block.querySelector('[data-quote-text]');

    if (!text) {
        return;
    }

    quoteSplit?.revert?.();
    quoteSplit = null;
    quoteFade?.kill();
    quoteFade = null;
    gsap.set(text, { opacity: 1 });

    if (!motionEnabled) {
        return;
    }

    quoteSplit = SplitText.create(text, { type: 'words', wordsClass: 'fmb-quote-word' });

    gsap.from(quoteSplit.words, {
        opacity: 0,
        y: 10,
        rotateX: -22,
        stagger: 0.035,
        duration: 0.45,
        ease: 'power2.out',
    });

    quoteFade = gsap.to(text, {
        opacity: 0.18,
        duration: 1.2,
        delay: 12,
        ease: 'power1.inOut',
        onComplete() {
            quoteFaded = true;
        },
    });
}

function captureTreeFlip() {
    if (!motionEnabled || editing) {
        return;
    }

    const root = focusRoot();

    if (!root) {
        return;
    }

    const nodes = root.querySelectorAll(
        '.fmb-phase-card, .fmb-phase-compact, .fmb-leaf',
    );

    if (nodes.length > 0) {
        treeFlipState = Flip.getState(nodes);
    }
}

function playTreeFlip() {
    if (!treeFlipState) {
        return;
    }

    const state = treeFlipState;
    treeFlipState = null;

    if (motionEnabled) {
        Flip.from(state, {
            duration: 0.38,
            ease: 'power2.out',
            absolute: true,
            nested: true,
        });
    }
}

function animateTreeEntrance() {
    const root = focusRoot();

    if (!root || !motionEnabled) {
        return;
    }

    const fullTree = root.dataset.showFullTree === '1';
    const tree = document.querySelector('.fmb-widget-roadmap');

    if (!tree) {
        return;
    }

    const cards = tree.querySelectorAll('.fmb-phase-card, .fmb-phase-compact');

    if (!treeInitialized) {
        treeInitialized = true;
        lastFullTree = fullTree;

        gsap.from(cards, {
            opacity: 0,
            y: 8,
            stagger: 0.035,
            duration: 0.45,
            ease: 'power2.out',
        });

        return;
    }

    if (lastFullTree !== fullTree) {
        lastFullTree = fullTree;

        gsap.from(cards, {
            opacity: 0,
            y: 6,
            stagger: 0.025,
            duration: 0.35,
            ease: 'power2.out',
        });
    }
}

function animateCheckBounce(target) {
    if (!motionEnabled || !target) {
        return;
    }

    gsap.fromTo(
        target,
        { scale: 1 },
        { scale: 1.16, duration: 0.12, yoyo: true, repeat: 1, ease: 'power2.out' },
    );
}
/* Livewire lifecycle ------------------------------------------------------ */
function restoreScrollPositions() {
    const roadmap = document.querySelector('.fmb-roadmap-scroll');

    if (roadmap && Math.abs(roadmap.scrollTop - roadmapScrollTop) > 1) {
        roadmap.scrollTop = roadmapScrollTop;
    }

    if (Math.abs(window.scrollY - pageScrollY) > 1) {
        window.scrollTo(0, pageScrollY);
    }
}

function refreshAfterMorph() {
    const root = focusRoot();

    if (!root) {
        return;
    }

    layouts = JSON.parse(root.dataset.layouts || '{}');

    if (editing) {
        root.classList.add('is-editing');
        applyLayout(orientation);
        grid?.enableMove(true);
        grid?.enableResize(true);
        window.setTimeout(prepareGridHandles, 0);
    } else {
        root.classList.remove('is-editing');
        applyLayout(orientation);
    }

    initTimerDrag();
    updateTimer();
    updateClock();
    animatePercent();
    animateBars();
    animatePhaseGlow();
    animateQuote();
    animateTreeEntrance();
    playTreeFlip();
    restoreScrollPositions();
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
                float: true,
                minRow: 1,
                handle: '.widget-drag',
                draggable: { handle: '.widget-drag' },
                resizable: { handles: 'se,sw,ne,nw,e,w,s,n', autoHide: false },
                disableOneColumnMode: true,
                alwaysShowResizeHandle: true,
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
    animatePercent();
    animateBars();
    animatePhaseGlow();
    animateQuote();
    animateTreeEntrance();

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;

        if (!target) {
            return;
        }

        if (target.closest('.fmb-widget-roadmap, .fmb-widget-now')) {
            captureTreeFlip();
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

    document.addEventListener('scroll', (event) => {
        const target = event.target;

        if (target instanceof Element && target.matches('.fmb-roadmap-scroll')) {
            roadmapScrollTop = target.scrollTop;
        }
    }, true);

    window.addEventListener('scroll', () => {
        pageScrollY = window.scrollY;
    }, { passive: true });

    const initialRoadmapScroll = document.querySelector('.fmb-roadmap-scroll');

    if (initialRoadmapScroll) {
        roadmapScrollTop = initialRoadmapScroll.scrollTop;
    }

    pageScrollY = window.scrollY;

    document.addEventListener('pointerdown', (event) => {
        const target = event.target instanceof Element
            ? event.target.closest('.fmb-check, .fmb-bigcheck')
            : null;

        animateCheckBounce(target);
    }, true);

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


document.addEventListener('DOMContentLoaded', initFocus);
document.addEventListener('livewire:init', () => {
    initFocus();
    window.Livewire?.hook('morphed', refreshAfterMorph);
});