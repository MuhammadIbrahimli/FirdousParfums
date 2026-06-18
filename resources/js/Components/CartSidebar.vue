<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted } from 'vue';
import { useCart } from '../cart';

const cart = useCart();
const page = usePage();

const translations = computed(() => page.props.i18n?.translations ?? {});
const currentLocale = computed(() => page.props.i18n?.locale ?? 'az');
const t = (key) => translations.value[key] ?? key;

const localize = (value) => {
    if (value === null || value === undefined) {
        return '';
    }

    if (typeof value === 'string') {
        return value;
    }

    return value[currentLocale.value] ?? value.az ?? Object.values(value)[0] ?? '';
};

const formatMoney = (amount) => `${(Number(amount) || 0).toFixed(2)} AZN`;
const itemUnitPrice = (item) => Number.parseFloat(String(item.type === 'discovery_set' ? item.flat_price : item.displayed_unit_price).replace(',', '.')) || 0;
const linePrice = (item) => itemUnitPrice(item) * (Number(item.quantity) || 1);

const itemSubtitle = (item) => {
    if (item.type === 'discovery_set') {
        return 'Discovery Set (5 Samples)';
    }

    return `${localize(item.bottle_design_name)} / ${item.volume_ml} ml`;
};

const sampleTitles = (item) => (item.selected_product_titles ?? []).map(localize);

const onKeydown = (event) => {
    if (event.key === 'Escape' && cart.isOpen.value) {
        cart.close();
    }
};

onMounted(() => window.addEventListener('keydown', onKeydown));
onBeforeUnmount(() => window.removeEventListener('keydown', onKeydown));
</script>

<template>
    <Teleport to="body">
        <transition name="cart-backdrop">
            <button
                v-if="cart.isOpen.value"
                type="button"
                class="fixed inset-0 z-[80] cursor-default bg-stone-950/55 backdrop-blur-md"
                aria-label="Close cart"
                @click="cart.close"
            />
        </transition>

        <transition name="cart-panel">
            <aside
                v-if="cart.isOpen.value"
                class="fixed inset-y-0 right-0 z-[90] flex w-full max-w-xl flex-col border-l border-white/30 bg-[#faf7f0]/95 shadow-[0_0_120px_rgba(31,27,22,0.28)] backdrop-blur-2xl sm:w-[32rem]"
                role="dialog"
                aria-modal="true"
                aria-label="Cart"
            >
                <header class="flex items-start justify-between gap-6 border-b border-stone-950/10 px-6 py-7 sm:px-8">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-500">
                            {{ t('Cart') }}
                        </p>
                        <h2 class="mt-3 text-4xl font-light tracking-[-0.06em] text-stone-950">
                            Your Firdous Parfums edit.
                        </h2>
                    </div>
                    <button
                        type="button"
                        class="rounded-full border border-stone-950/10 bg-white/70 px-4 py-2 text-xs font-semibold uppercase tracking-[0.22em] text-stone-600 transition duration-300 hover:border-stone-950/25 hover:bg-white hover:text-stone-950"
                        @click="cart.close"
                    >
                        Close
                    </button>
                </header>

                <div class="flex-1 overflow-y-auto px-6 py-6 sm:px-8">
                    <div v-if="cart.items.value.length" class="space-y-4">
                        <article
                            v-for="item in cart.items.value"
                            :key="item.cart_id"
                            class="rounded-[1.9rem] border border-white/70 bg-white/72 p-5 shadow-[0_18px_55px_rgba(31,27,22,0.08)]"
                        >
                            <div class="flex items-start justify-between gap-5">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.24em] text-stone-400">
                                        {{ itemSubtitle(item) }}
                                    </p>
                                    <h3 class="mt-2 text-2xl font-light tracking-[-0.04em] text-stone-950">
                                        {{ item.type === 'discovery_set' ? 'Discovery Set (5 Samples)' : localize(item.product_title) }}
                                    </h3>
                                </div>
                                <button
                                    type="button"
                                    class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-400 transition duration-300 hover:text-stone-950"
                                    @click="cart.removeItem(item.cart_id)"
                                >
                                    Remove
                                </button>
                            </div>

                            <ul v-if="item.type === 'discovery_set'" class="mt-4 grid gap-2">
                                <li
                                    v-for="title in sampleTitles(item)"
                                    :key="`${item.cart_id}-${title}`"
                                    class="rounded-full bg-stone-100 px-4 py-2 text-sm text-stone-600"
                                >
                                    {{ title }}
                                </li>
                            </ul>

                            <div class="mt-5 flex items-center justify-between gap-5">
                                <div class="inline-flex items-center rounded-full border border-stone-950/10 bg-stone-50 p-1">
                                    <button
                                        type="button"
                                        class="flex h-9 w-9 items-center justify-center rounded-full text-lg text-stone-600 transition duration-300 hover:bg-white hover:text-stone-950"
                                        :disabled="(Number(item.quantity) || 1) <= 1"
                                        @click="cart.updateQuantity(item.cart_id, (Number(item.quantity) || 1) - 1)"
                                    >
                                        -
                                    </button>
                                    <span class="min-w-10 text-center text-sm font-semibold text-stone-950">
                                        {{ Number(item.quantity) || 1 }}
                                    </span>
                                    <button
                                        type="button"
                                        class="flex h-9 w-9 items-center justify-center rounded-full text-lg text-stone-600 transition duration-300 hover:bg-white hover:text-stone-950"
                                        @click="cart.updateQuantity(item.cart_id, (Number(item.quantity) || 1) + 1)"
                                    >
                                        +
                                    </button>
                                </div>

                                <div class="text-right">
                                    <p class="text-xs uppercase tracking-[0.2em] text-stone-400">
                                        {{ formatMoney(itemUnitPrice(item)) }} each
                                    </p>
                                    <p class="mt-1 text-2xl font-light tracking-[-0.04em] text-stone-950">
                                        {{ formatMoney(linePrice(item)) }}
                                    </p>
                                </div>
                            </div>
                        </article>
                    </div>

                    <div v-else class="rounded-[2rem] border border-dashed border-stone-950/15 bg-white/55 p-10 text-center">
                        <p class="text-2xl font-light text-stone-800">
                            Your cart is still empty.
                        </p>
                        <p class="mt-3 text-sm leading-6 text-stone-500">
                            Choose a perfume or build a discovery set to begin checkout.
                        </p>
                    </div>
                </div>

                <footer class="border-t border-stone-950/10 bg-white/65 px-6 py-6 shadow-[0_-28px_70px_rgba(31,27,22,0.08)] sm:px-8">
                    <div class="flex items-end justify-between gap-6">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-stone-500">
                                Subtotal
                            </p>
                            <p class="mt-2 text-4xl font-light tracking-[-0.06em] text-stone-950">
                                {{ formatMoney(cart.subtotal.value) }}
                            </p>
                        </div>
                        <p class="text-right text-xs leading-5 text-stone-500">
                            Delivery is calculated on the next step.
                        </p>
                    </div>

                    <Link
                        href="/checkout"
                        class="mt-5 inline-flex w-full items-center justify-center rounded-full bg-stone-950 px-7 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-white shadow-[0_22px_60px_rgba(31,27,22,0.22)] transition duration-300 hover:-translate-y-0.5 hover:bg-stone-800"
                        :class="cart.items.value.length ? '' : 'pointer-events-none opacity-35'"
                        @click="cart.close"
                    >
                        Proceed to Checkout
                    </Link>
                </footer>
            </aside>
        </transition>
    </Teleport>
</template>

<style scoped>
.cart-backdrop-enter-active,
.cart-backdrop-leave-active {
    transition: opacity 260ms ease;
}

.cart-backdrop-enter-from,
.cart-backdrop-leave-to {
    opacity: 0;
}

.cart-panel-enter-active,
.cart-panel-leave-active {
    transition: opacity 320ms ease, transform 320ms ease;
}

.cart-panel-enter-from,
.cart-panel-leave-to {
    opacity: 0;
    transform: translateX(2rem);
}
</style>
