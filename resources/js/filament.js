import Sortable from 'sortablejs';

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
