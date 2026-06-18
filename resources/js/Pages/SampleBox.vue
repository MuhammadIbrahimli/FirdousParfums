<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { useCart } from '../cart';
import AppLayout from '../Layouts/AppLayout.vue';

const props = defineProps({
    products: {
        type: Array,
        default: () => [],
    },
    flatPrice: {
        type: String,
        default: '35.00',
    },
});

const page = usePage();
const cart = useCart();
const selectedSamples = ref([]);
const boxNotice = ref('');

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

const slots = computed(() => {
    return Array.from({ length: 5 }, (_, index) => selectedSamples.value[index] ?? null);
});

const selectedIds = computed(() => selectedSamples.value.map((product) => product.id));
const isComplete = computed(() => selectedSamples.value.length === 5);
const formattedPrice = computed(() => `${Number.parseFloat(props.flatPrice).toFixed(2)} AZN`);

const isSelected = (product) => selectedIds.value.includes(product.id);

const addSample = (product) => {
    boxNotice.value = '';

    if (isSelected(product) || selectedSamples.value.length >= 5) {
        return;
    }

    selectedSamples.value = [...selectedSamples.value, product];
};

const removeSample = (productId) => {
    selectedSamples.value = selectedSamples.value.filter((product) => product.id !== productId);
    boxNotice.value = '';
};

const addBoxToCart = () => {
    if (!isComplete.value) {
        return;
    }

    cart.addItem({
        type: 'discovery_set',
        product_ids: selectedIds.value,
        selected_product_titles: selectedSamples.value.map((product) => product.title),
        quantity: 1,
        flat_price: Number.parseFloat(props.flatPrice).toFixed(2),
        currency: 'AZN',
    });

    boxNotice.value = t('Added to cart');
};
</script>

<template>
    <Head title="Discovery Set" />

    <AppLayout>
        <section class="mx-auto max-w-7xl px-5 pb-24 pt-10 sm:px-8 lg:px-10">
            <div class="mb-10 flex flex-col justify-between gap-6 md:flex-row md:items-end">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-500">
                        Discovery Set
                    </p>
                    <h1 class="mt-4 max-w-4xl text-5xl font-light tracking-[-0.07em] text-stone-950 sm:text-7xl">
                        Custom Box of 5 Samples.
                    </h1>
                    <p class="mt-6 max-w-2xl text-lg font-light leading-8 text-stone-600">
                        Build a precise edit of five active perfumes before committing to a full bottle.
                    </p>
                </div>
                <Link href="/quiz" class="text-sm font-semibold uppercase tracking-[0.24em] text-stone-600 transition duration-300 hover:text-stone-950">
                    {{ t('Find Your Scent') }} ->
                </Link>
            </div>

            <div class="grid gap-8 lg:grid-cols-[0.92fr_1.08fr]">
                <aside class="rounded-[2.75rem] bg-stone-950 p-5 text-white shadow-[0_34px_110px_rgba(31,27,22,0.22)] sm:p-8 lg:sticky lg:top-28 lg:self-start">
                    <div class="relative overflow-hidden rounded-[2.25rem] border border-white/10 bg-[#15110d] p-5">
                        <div class="absolute inset-x-10 top-8 h-24 rounded-full bg-amber-100/15 blur-3xl" />
                        <div class="relative rounded-[2rem] border border-amber-100/20 bg-gradient-to-br from-stone-900 to-stone-950 p-5 shadow-[inset_0_1px_30px_rgba(255,255,255,0.06)]">
                            <div class="mb-5 flex items-center justify-between text-xs font-semibold uppercase tracking-[0.28em] text-stone-400">
                                <span>Firdous Parfums</span>
                                <span>{{ selectedSamples.length }}/5</span>
                            </div>

                            <div class="grid grid-cols-5 gap-3">
                                <button
                                    v-for="(sample, index) in slots"
                                    :key="`slot-${index}`"
                                    type="button"
                                    class="group relative flex aspect-[0.58] min-h-40 items-end justify-center overflow-hidden rounded-t-full rounded-b-[1.4rem] border transition duration-300"
                                    :class="sample ? 'border-amber-100/30 bg-amber-50/90 text-stone-950 shadow-[0_18px_50px_rgba(0,0,0,0.28)]' : 'border-dashed border-white/20 bg-white/[0.04] text-stone-500'"
                                    @click="sample && removeSample(sample.id)"
                                >
                                    <span v-if="!sample" class="pb-5 text-xs font-semibold uppercase tracking-[0.2em]">
                                        Empty
                                    </span>
                                    <span v-else class="line-clamp-3 px-2 pb-5 text-center text-[0.68rem] font-semibold uppercase tracking-[0.12em]">
                                        {{ localize(sample.title) }}
                                    </span>
                                    <span v-if="sample" class="absolute inset-x-2 top-4 rounded-full bg-stone-950/90 px-2 py-1 text-[0.6rem] font-semibold uppercase tracking-[0.14em] text-white opacity-0 transition duration-300 group-hover:opacity-100">
                                        Remove
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-6 rounded-[2rem] border border-white/10 bg-white/[0.06] p-6">
                        <div class="flex items-end justify-between gap-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-400">
                                    Flat set price
                                </p>
                                <p class="mt-3 text-5xl font-light tracking-[-0.06em]">
                                    {{ formattedPrice }}
                                </p>
                            </div>
                            <p class="text-right text-sm leading-6 text-stone-400">
                                Exactly five unique active perfumes.
                            </p>
                        </div>

                        <button
                            type="button"
                            class="mt-6 inline-flex w-full items-center justify-center rounded-full bg-white px-7 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-stone-950 transition duration-300 hover:-translate-y-0.5 hover:bg-amber-50 disabled:cursor-not-allowed disabled:opacity-35"
                            :disabled="!isComplete"
                            @click="addBoxToCart"
                        >
                            Add Box to Cart
                        </button>

                        <transition name="soft-fade">
                            <p v-if="boxNotice" class="mt-4 rounded-full bg-white/10 px-4 py-3 text-center text-sm text-stone-200">
                                {{ boxNotice }}
                            </p>
                        </transition>
                    </div>
                </aside>

                <section class="rounded-[2.75rem] border border-white/70 bg-white/58 p-5 shadow-[0_30px_90px_rgba(31,27,22,0.1)] backdrop-blur-2xl sm:p-7">
                    <div class="mb-6 flex items-center justify-between gap-5">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-500">
                                Catalog
                            </p>
                            <h2 class="mt-2 text-3xl font-light tracking-[-0.04em] text-stone-950">
                                Add five scents.
                            </h2>
                        </div>
                        <p class="rounded-full bg-stone-950 px-4 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-white">
                            {{ 5 - selectedSamples.length }} left
                        </p>
                    </div>

                    <div v-if="products.length" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        <article
                            v-for="product in products"
                            :key="product.id"
                            class="group overflow-hidden rounded-[1.9rem] border border-white/70 bg-white/65 p-3 shadow-[0_18px_60px_rgba(31,27,22,0.07)] transition duration-500 hover:-translate-y-1 hover:bg-white"
                            :class="isSelected(product) ? 'ring-1 ring-stone-950' : ''"
                        >
                            <button type="button" class="block w-full text-left" :disabled="isSelected(product) || selectedSamples.length >= 5" @click="addSample(product)">
                                <div class="relative aspect-[4/3] overflow-hidden rounded-[1.4rem] bg-stone-100">
                                    <img
                                        v-if="product.image"
                                        :src="product.image"
                                        :alt="localize(product.title)"
                                        class="h-full w-full object-cover transition duration-700 group-hover:scale-105"
                                        loading="lazy"
                                    >
                                    <div v-else class="flex h-full items-center justify-center bg-gradient-to-br from-white via-amber-50 to-stone-200">
                                        <div class="h-28 w-16 rounded-t-full rounded-b-[1.5rem] border border-stone-950/10 bg-white/55 shadow-inner" />
                                    </div>
                                    <span class="absolute right-3 top-3 rounded-full px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.16em]" :class="isSelected(product) ? 'bg-stone-950 text-white' : 'bg-white/85 text-stone-700'">
                                        {{ isSelected(product) ? 'Selected' : 'Add' }}
                                    </span>
                                </div>

                                <div class="p-4">
                                    <h3 class="text-2xl font-light tracking-[-0.03em] text-stone-950">
                                        {{ localize(product.title) }}
                                    </h3>
                                    <p class="mt-3 line-clamp-2 text-sm leading-6 text-stone-600">
                                        {{ localize(product.description) }}
                                    </p>
                                    <div class="mt-4 flex flex-wrap gap-2">
                                        <span
                                            v-for="note in product.main_notes"
                                            :key="`${product.id}-${note}`"
                                            class="rounded-full bg-stone-100 px-3 py-1.5 text-xs font-medium text-stone-600"
                                        >
                                            {{ note }}
                                        </span>
                                    </div>
                                </div>
                            </button>
                        </article>
                    </div>

                    <div v-else class="rounded-[2rem] border border-dashed border-stone-950/15 bg-white/55 p-10 text-center">
                        <p class="text-2xl font-light text-stone-800">
                            Active perfumes will appear here when the catalog is published.
                        </p>
                    </div>
                </section>
            </div>
        </section>
    </AppLayout>
</template>
