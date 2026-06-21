import { computed, readonly, ref } from 'vue';
import { lockBodyScroll, unlockBodyScroll } from './scrollLock';

const storageKey = 'firdous_cart_items';
const items = ref(readItems());
const isOpen = ref(false);

function readItems() {
    if (typeof window === 'undefined') {
        return [];
    }

    try {
        const stored = window.localStorage.getItem(storageKey);

        return stored ? JSON.parse(stored) : [];
    } catch {
        return [];
    }
}

function persist() {
    if (typeof window === 'undefined') {
        return;
    }

    window.localStorage.setItem(storageKey, JSON.stringify(items.value));
    window.dispatchEvent(new CustomEvent('firdous-cart:changed', {
        detail: { count: items.value.length },
    }));
}

function makeCartId() {
    return `cart_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
}

function sameProductIds(left, right) {
    const leftIds = [...(left ?? [])].map(Number).sort((a, b) => a - b);
    const rightIds = [...(right ?? [])].map(Number).sort((a, b) => a - b);

    if (leftIds.length !== rightIds.length) {
        return false;
    }

    return leftIds.every((id, index) => id === rightIds[index]);
}

function itemsMatch(existing, incoming) {
    if (existing.type === 'discovery_set' || incoming.type === 'discovery_set') {
        return existing.type === 'discovery_set'
            && incoming.type === 'discovery_set'
            && sameProductIds(existing.product_ids, incoming.product_ids);
    }

    return existing.type === 'perfume'
        && incoming.type === 'perfume'
        && existing.product_id === incoming.product_id
        && existing.bottle_variant_id === incoming.bottle_variant_id
        && existing.bottle_design_id === incoming.bottle_design_id;
}

if (typeof window !== 'undefined') {
    window.addEventListener('storage', (event) => {
        if (event.key === storageKey) {
            items.value = readItems();
        }
    });

    window.addEventListener('firdous-cart:changed', () => {
        items.value = readItems();
    });
}

export function useCart() {
    const parseMoney = (amount) => Number.parseFloat(String(amount ?? '0').replace(',', '.')) || 0;
    const itemUnitPrice = (item) => parseMoney(item.type === 'discovery_set' ? item.flat_price : item.displayed_unit_price);
    const count = computed(() => items.value.reduce((total, item) => total + (Number(item.quantity) || 1), 0));
    const subtotal = computed(() => items.value.reduce((total, item) => total + (itemUnitPrice(item) * (Number(item.quantity) || 1)), 0));

    const addItem = (item) => {
        const incoming = {
            added_at: new Date().toISOString(),
            quantity: Number(item.quantity) || 1,
            ...item,
        };

        const existingIndex = items.value.findIndex((existing) => itemsMatch(existing, incoming));

        if (existingIndex !== -1) {
            const existing = items.value[existingIndex];
            const nextQuantity = (Number(existing.quantity) || 1) + (Number(incoming.quantity) || 1);

            items.value = items.value.map((cartItem, index) => index === existingIndex
                ? {
                    ...cartItem,
                    quantity: nextQuantity,
                    added_at: incoming.added_at,
                    displayed_unit_price: incoming.displayed_unit_price ?? cartItem.displayed_unit_price,
                    flat_price: incoming.flat_price ?? cartItem.flat_price,
                }
                : cartItem);
        } else {
            items.value = [
                ...items.value,
                {
                    cart_id: makeCartId(),
                    ...incoming,
                },
            ];
        }

        persist();
    };

    const updateQuantity = (cartId, quantity) => {
        const nextQuantity = Math.max(1, Number(quantity) || 1);

        items.value = items.value.map((item) => item.cart_id === cartId
            ? { ...item, quantity: nextQuantity }
            : item);

        persist();
    };

    const removeItem = (cartId) => {
        items.value = items.value.filter((item) => item.cart_id !== cartId);
        persist();
    };

    const clear = () => {
        items.value = [];
        persist();
    };

    const open = () => {
        isOpen.value = true;
        lockBodyScroll();
    };

    const close = () => {
        isOpen.value = false;
        unlockBodyScroll();
    };

    const toggle = () => {
        if (isOpen.value) {
            close();
        } else {
            open();
        }
    };

    const checkoutItems = computed(() => items.value.map((item) => {
        if (item.type === 'discovery_set') {
            return {
                type: 'discovery_set',
                product_ids: item.product_ids ?? [],
                quantity: Number(item.quantity) || 1,
            };
        }

        return {
            type: 'perfume',
            product_id: item.product_id,
            bottle_variant_id: item.bottle_variant_id,
            quantity: Number(item.quantity) || 1,
        };
    }));

    return {
        items: readonly(items),
        isOpen: readonly(isOpen),
        count,
        subtotal,
        checkoutItems,
        addItem,
        updateQuantity,
        removeItem,
        clear,
        open,
        close,
        toggle,
    };
}
