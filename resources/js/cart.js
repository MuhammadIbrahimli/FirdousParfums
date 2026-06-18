import { computed, readonly, ref } from 'vue';

const storageKey = 'atelier_cart_items';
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
    window.dispatchEvent(new CustomEvent('atelier-cart:changed', {
        detail: { count: items.value.length },
    }));
}

function makeCartId() {
    return `cart_${Date.now()}_${Math.random().toString(36).slice(2, 10)}`;
}

if (typeof window !== 'undefined') {
    window.addEventListener('storage', (event) => {
        if (event.key === storageKey) {
            items.value = readItems();
        }
    });

    window.addEventListener('atelier-cart:changed', () => {
        items.value = readItems();
    });
}

export function useCart() {
    const parseMoney = (amount) => Number.parseFloat(String(amount ?? '0').replace(',', '.')) || 0;
    const itemUnitPrice = (item) => parseMoney(item.type === 'discovery_set' ? item.flat_price : item.displayed_unit_price);
    const count = computed(() => items.value.reduce((total, item) => total + (Number(item.quantity) || 1), 0));
    const subtotal = computed(() => items.value.reduce((total, item) => total + (itemUnitPrice(item) * (Number(item.quantity) || 1)), 0));

    const addItem = (item) => {
        items.value = [
            ...items.value,
            {
                cart_id: makeCartId(),
                added_at: new Date().toISOString(),
                ...item,
            },
        ];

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
    };

    const close = () => {
        isOpen.value = false;
    };

    const toggle = () => {
        isOpen.value = !isOpen.value;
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
