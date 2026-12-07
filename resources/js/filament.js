import Sortable from 'sortablejs';
import { gsap } from 'gsap';
import { Flip } from 'gsap/Flip';

gsap.registerPlugin(Flip);

const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
let motionEnabled = ! reducedMotion.matches;
reducedMotion.addEventListener('change', (event) => {
    motionEnabled = ! event.matches;
});

let adminFlipState = null;

function initTree(root = document) {
    root.querySelectorAll('ul.fmb-sortable').forEach((list) => {
        if (list.__fmbSortable) {
            list.__fmbSortable.destroy();
        }

        list.__fmbSortable = new Sortable(list, {
            group: 'fmb-tree',
            handle: '.fmb-handle',
            animation: 140,
            fallbackOnBody: true,
            swapThreshold: 0.65,
            ghostClass: 'fmb-ghost',
            dragClass: 'fmb-drag',
            onStart() {
                if (motionEnabled) {
                    const tree = document.querySelector('.fmb-tree');

                    if (tree) {
                        adminFlipState = Flip.getState(tree.querySelectorAll('li.fmb-node'));
                    }
                }
            },
            onEnd(event) {
                const item = event.item;
                const itemId = Number(item?.dataset?.id);

                if (!Number.isFinite(itemId) || !event.to) {
                    return;
                }

                const parentId = event.to.dataset.parentId
                    ? Number(event.to.dataset.parentId)
                    : null;

                const siblings = Array.from(event.to.children)
                    .filter((element) => element.matches('li[data-id]'));
                let position = siblings.indexOf(item);

                if (position < 0) {
                    position = siblings.length;
                }

                const componentElement = item.closest('[wire\\:id]');
                const component = componentElement
                    ? window.Livewire?.find(componentElement.getAttribute('wire:id'))
                    : null;

                if (component?.$wire?.moveItem) {
                    component.$wire.moveItem(itemId, parentId, position);
                } else {
                    component?.call('moveItem', itemId, parentId, position);
                }
            },
        });
    });
}

function playAdminFlip() {
    if (!adminFlipState) {
        return;
    }

    const state = adminFlipState;
    adminFlipState = null;

    if (motionEnabled) {
        Flip.from(state, {
            duration: 0.3,
            ease: 'power2.out',
            absolute: true,
            nested: true,
        });
    }
}

let scheduled = false;

function schedule() {
    if (scheduled) {
        return;
    }

    scheduled = true;
    window.setTimeout(() => {
        scheduled = false;
        initTree();
    }, 40);
}

window.fmbInitTree = initTree;

document.addEventListener('DOMContentLoaded', schedule);
document.addEventListener('livewire:init', () => {
    try {
        window.Livewire?.hook('morphed', schedule);
        window.Livewire?.hook('morphed', playAdminFlip);
        window.Livewire?.hook('morph.updated', schedule);
    } catch (error) {
        // Livewire puede no exponer hooks en versiones antiguas.
    }

    schedule();
});
window.addEventListener('fmb-tree-updated', schedule);

window.addEventListener('fmb-focus', (event) => {
    const detail = event.detail ?? {};
    const id = detail.id ?? (Array.isArray(detail) ? detail[0] : null);

    if (id === null || id === undefined) {
        return;
    }

    window.setTimeout(() => {
        const input = document.querySelector(
            `input.fmb-title[data-fmb-id="${CSS.escape(String(id))}"]`,
        );

        if (input) {
            input.focus();
            input.select();
        }
    }, 60);
});

if (document.readyState !== 'loading') {
    schedule();
}

document.addEventListener('pointerdown', (event) => {
    const target = event.target instanceof Element
        ? event.target.closest('.fmb-check')
        : null;

    if (!target || !motionEnabled) {
        return;
    }

    gsap.fromTo(
        target,
        { scale: 1 },
        { scale: 1.16, duration: 0.12, yoyo: true, repeat: 1, ease: 'power2.out' },
    );
}, true);

document.addEventListener('click', (event) => {
    const fold = event.target instanceof Element
        ? event.target.closest('.fmb-fold')
        : null;

    if (!fold || !motionEnabled) {
        return;
    }

    const node = fold.closest('li.fmb-node');

    if (!node) {
        return;
    }

    const state = Flip.getState(
        node.querySelectorAll(':scope > .fmb-children, :scope > .fmb-children li'),
    );

    window.setTimeout(() => {
        Flip.from(state, { duration: 0.22, ease: 'power2.out' });
    }, 30);
}, true);
