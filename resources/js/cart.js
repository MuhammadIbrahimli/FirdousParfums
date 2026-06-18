import { computed, readonly, ref } from 'vue';

const storageKey = 'atelier_cart_items';
const items = ref(readItems());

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
    const count = computed(() => items.value.length);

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

    const removeItem = (cartId) => {
        items.value = items.value.filter((item) => item.cart_id !== cartId);
        persist();
    };

    const clear = () => {
        items.value = [];
        persist();
    };

    return {
        items: readonly(items),
        count,
        addItem,
        removeItem,
        clear,
    };
}
