<script setup>
import { Head, Link } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { useCart } from '../cart';
import AppLayout from '../Layouts/AppLayout.vue';
import NoteBadge from '../Components/NoteBadge.vue';
import { useI18n } from '../useI18n';

const props = defineProps({
    flatPrice: {
        type: String,
        default: '35.00',
    },
});

const cart = useCart();
const selectedSamples = ref([]);
const boxNotice = ref('');

const { t, localize, currentLocale, tu, upper } = useI18n();

const searchQuery = ref('');
const searchResults = ref([]);
const searchOpen = ref(false);
const searchLoading = ref(false);
const searchError = ref('');

let searchDebounceTimer = null;
let searchBlurTimer = null;
let searchRequestId = 0;

const slots = computed(() => {
    return Array.from({ length: 5 }, (_, index) => selectedSamples.value[index] ?? null);
});

const selectedIds = computed(() => selectedSamples.value.map((product) => product.id));
const isComplete = computed(() => selectedSamples.value.length === 5);
const formattedPrice = computed(() => `${Number.parseFloat(props.flatPrice).toFixed(2)} AZN`);

const isSelected = (product) => selectedIds.value.includes(product.id);

const addSample = (product) => {
    boxNotice.value = '';

    if (isSelected(product)) {
        boxNotice.value = t('This fragrance is already in your box.');

        return;
    }

    if (selectedSamples.value.length >= 5) {
        boxNotice.value = t('Your box is full. Remove a sample to add another.');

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

const clearSearch = () => {
    searchQuery.value = '';
    searchResults.value = [];
    searchOpen.value = false;
    searchError.value = '';
};

const closeSearchDropdown = () => {
    searchOpen.value = false;
};

const handleSearchFocus = () => {
    if (searchBlurTimer) {
        window.clearTimeout(searchBlurTimer);
        searchBlurTimer = null;
    }

    if (searchResults.value.length > 0) {
        searchOpen.value = true;
    }
};

const handleSearchBlur = () => {
    searchBlurTimer = window.setTimeout(() => {
        closeSearchDropdown();
    }, 160);
};

const runSearch = async (value) => {
    const trimmed = value.trim();

    if (trimmed.length < 2) {
        searchResults.value = [];
        searchOpen.value = false;
        searchLoading.value = false;
        searchError.value = '';

        return;
    }

    const currentRequest = ++searchRequestId;
    searchLoading.value = true;
    searchError.value = '';

    try {
        const response = await axios.get('/api/search', {
            params: {
                query: trimmed,
                locale: currentLocale.value,
            },
        });

        if (currentRequest !== searchRequestId) {
            return;
        }

        searchResults.value = response.data?.data ?? [];
        searchOpen.value = searchResults.value.length > 0;
    } catch {
        if (currentRequest !== searchRequestId) {
            return;
        }

        searchResults.value = [];
        searchOpen.value = false;
        searchError.value = t('We could not load matches. Please try again.');
    } finally {
        if (currentRequest === searchRequestId) {
            searchLoading.value = false;
        }
    }
};

const selectSearchResult = (product) => {
    addSample(product);
    clearSearch();
};

watch(searchQuery, (value) => {
    if (searchDebounceTimer) {
        window.clearTimeout(searchDebounceTimer);
    }

    searchDebounceTimer = window.setTimeout(() => {
        runSearch(value);
    }, 320);
});

onBeforeUnmount(() => {
    if (searchDebounceTimer) {
        window.clearTimeout(searchDebounceTimer);
    }

    if (searchBlurTimer) {
        window.clearTimeout(searchBlurTimer);
    }
});
</script>

<template>
    <Head :title="t('Discovery Set')" />

    <AppLayout>
        <section class="mx-auto max-w-7xl px-5 pb-24 pt-10 sm:px-8 lg:px-10">
            <div class="mb-10 flex flex-col justify-between gap-6 md:flex-row md:items-end">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-500">
                        {{ tu('Discovery Set') }}
                    </p>
                    <h1 class="mt-4 max-w-4xl text-5xl font-light tracking-[-0.07em] text-stone-950 sm:text-7xl">
                        {{ t('Custom Box of 5 Samples.') }}
                    </h1>
                    <p class="mt-6 max-w-2xl text-lg font-light leading-8 text-stone-600">
                        {{ t('Build a precise edit of five active perfumes before committing to a full bottle.') }}
                    </p>
                    <p class="mt-3 text-sm font-medium uppercase tracking-[0.22em] text-stone-500">
                        {{ tu('Each sample is a 5 ml vial.') }}
                    </p>
                </div>
                <Link href="/quiz" class="text-sm font-semibold uppercase tracking-[0.24em] text-stone-600 transition duration-300 hover:text-stone-950">
                    {{ tu('Find Your Scent') }} ->
                </Link>
            </div>

            <div class="grid min-w-0 gap-8 lg:grid-cols-[0.92fr_1.08fr]">
                <aside class="min-w-0 rounded-[2.75rem] bg-stone-950 p-5 text-white shadow-[0_34px_110px_rgba(31,27,22,0.22)] sm:p-8 lg:sticky lg:top-28 lg:self-start">
                    <div class="relative min-w-0 overflow-hidden rounded-[2.25rem] border border-white/10 bg-[#15110d] p-3 sm:p-4">
                        <div class="absolute inset-x-10 top-8 h-24 rounded-full bg-amber-100/15 blur-3xl" />
                        <div class="relative min-w-0 overflow-hidden rounded-[2rem] border border-amber-100/20 bg-gradient-to-br from-stone-900 to-stone-950 p-3 sm:p-4 shadow-[inset_0_1px_30px_rgba(255,255,255,0.06)]">
                            <div class="mb-4 flex items-center justify-between text-xs font-semibold uppercase tracking-[0.28em] text-stone-400">
                                <span>{{ tu('Firdous Parfums') }}</span>
                                <span>{{ selectedSamples.length }}/5</span>
                            </div>

                            <div class="grid w-full grid-cols-[repeat(5,minmax(0,1fr))] gap-1 sm:gap-1.5">
                                <button
                                    v-for="(sample, index) in slots"
                                    :key="`slot-${index}`"
                                    type="button"
                                    class="group relative block min-w-0 w-full p-0 text-left transition duration-300"
                                    @click="sample && removeSample(sample.id)"
                                >
                                    <span class="relative block w-full pb-[172%]">
                                        <span
                                            class="absolute inset-0 flex items-end justify-center overflow-hidden rounded-t-full rounded-b-[1.4rem] border"
                                            :class="sample ? 'border-amber-100/30 bg-amber-50/90 text-stone-950 shadow-[0_18px_50px_rgba(0,0,0,0.28)]' : 'border-dashed border-white/20 bg-white/[0.04] text-stone-500'"
                                        >
                                            <span v-if="!sample" class="px-0.5 pb-4 text-[0.58rem] font-semibold uppercase tracking-[0.12em] sm:pb-5 sm:text-[0.65rem]">
                                                {{ tu('Empty') }}
                                            </span>
                                            <span v-else class="line-clamp-3 px-1.5 pb-4 text-center text-[0.58rem] font-semibold uppercase tracking-[0.1em] sm:px-2 sm:pb-5 sm:text-[0.68rem]">
                                                {{ upper(localize(sample.title)) }}
                                            </span>
                                            <span v-if="sample" class="absolute inset-x-1 top-3 rounded-full bg-stone-950/90 px-1.5 py-0.5 text-[0.55rem] font-semibold uppercase tracking-[0.12em] text-white opacity-0 transition duration-300 group-hover:opacity-100 sm:inset-x-2 sm:top-4 sm:px-2 sm:py-1 sm:text-[0.6rem]">
                                                {{ tu('Remove') }}
                                            </span>
                                        </span>
                                    </span>
                                </button>
                            </div>
                            <p class="mt-3 text-center text-[0.65rem] font-semibold uppercase tracking-[0.24em] text-stone-500">
                                {{ tu('Each sample is a 5 ml vial.') }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 rounded-[2rem] border border-white/10 bg-white/[0.06] p-6">
                        <div class="flex items-end justify-between gap-4">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-400">
                                    {{ tu('Flat set price') }}
                                </p>
                                <p class="mt-3 text-5xl font-light tracking-[-0.06em]">
                                    {{ formattedPrice }}
                                </p>
                            </div>
                            <p class="text-right text-sm leading-6 text-stone-400">
                                {{ t('Exactly five unique active perfumes.') }}
                            </p>
                        </div>

                        <button
                            type="button"
                            class="mt-6 inline-flex w-full items-center justify-center rounded-full bg-white px-7 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-stone-950 transition duration-300 hover:-translate-y-0.5 hover:bg-amber-50 disabled:cursor-not-allowed disabled:opacity-35"
                            :disabled="!isComplete"
                            @click="addBoxToCart"
                        >
                            {{ tu('Add Box to Cart') }}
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
                                {{ tu('Fragrance library') }}
                            </p>
                            <h2 class="mt-2 text-3xl font-light tracking-[-0.04em] text-stone-950">
                                {{ t('Search and add five scents.') }}
                            </h2>
                        </div>
                        <p class="rounded-full bg-stone-950 px-4 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-white">
                            {{ 5 - selectedSamples.length }} {{ tu('left') }}
                        </p>
                    </div>

                    <div class="relative mb-6">
                        <label class="relative block">
                            <span class="sr-only">{{ t('Quick sample fragrance search (e.g. Ganymede, Sauvage)...') }}</span>
                            <svg
                                class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-stone-400"
                                viewBox="0 0 24 24"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.25"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" />
                            </svg>
                            <input
                                v-model="searchQuery"
                                type="search"
                                autocomplete="off"
                                :placeholder="t('Quick sample fragrance search (e.g. Ganymede, Sauvage)...')"
                                class="w-full rounded-full border border-stone-950/10 bg-white/75 py-4 pl-12 pr-5 text-sm font-light text-stone-950 shadow-[0_18px_60px_rgba(31,27,22,0.08)] backdrop-blur-xl transition duration-300 placeholder:text-stone-400 focus:border-stone-950/25 focus:bg-white focus:outline-none"
                                @focus="handleSearchFocus"
                                @blur="handleSearchBlur"
                            >
                        </label>

                        <div
                            v-if="searchLoading && searchQuery.trim().length >= 2"
                            class="pointer-events-none absolute right-5 top-1/2 -translate-y-1/2 text-xs font-semibold uppercase tracking-[0.2em] text-stone-400"
                        >
                            {{ tu('Searching...') }}
                        </div>

                        <transition name="soft-fade">
                            <div
                                v-if="searchOpen && searchResults.length"
                                class="absolute left-0 right-0 top-[calc(100%+0.75rem)] z-30 overflow-hidden rounded-[1.75rem] border border-white/80 bg-white/95 shadow-[0_28px_90px_rgba(31,27,22,0.14)] backdrop-blur-2xl"
                            >
                                <ul class="max-h-80 overflow-y-auto py-2">
                                    <li v-for="product in searchResults" :key="product.id">
                                        <button
                                            type="button"
                                            class="flex w-full items-center gap-4 px-4 py-3 text-left transition duration-300 hover:bg-stone-50"
                                            @mousedown.prevent="selectSearchResult(product)"
                                        >
                                            <div class="h-14 w-11 shrink-0 overflow-hidden rounded-t-full rounded-b-[1rem] bg-stone-100">
                                                <img
                                                    v-if="product.image"
                                                    :src="product.image"
                                                    :alt="localize(product.title)"
                                                    class="h-full w-full object-cover"
                                                >
                                                <div v-else class="flex h-full items-center justify-center bg-gradient-to-br from-white via-amber-50 to-stone-200">
                                                    <div class="h-10 w-5 rounded-t-full rounded-b-[0.8rem] border border-stone-950/10 bg-white/70" />
                                                </div>
                                            </div>
                                            <div class="min-w-0 flex-1">
                                                <p v-if="product.brand" class="text-[0.65rem] font-semibold uppercase tracking-[0.24em] text-stone-400">
                                                    {{ upper(product.brand) }}
                                                </p>
                                                <p class="truncate text-lg font-light tracking-[-0.03em] text-stone-950">
                                                    {{ localize(product.title) }}
                                                </p>
                                                <div v-if="product.notes?.length" class="mt-2 flex flex-wrap gap-1.5">
                                                    <NoteBadge
                                                        v-for="note in product.notes"
                                                        :key="`${product.id}-${note.slug ?? note.name ?? note}`"
                                                        :note="note"
                                                        size="sm"
                                                    />
                                                </div>
                                            </div>
                                        </button>
                                    </li>
                                </ul>
                            </div>
                        </transition>

                        <p v-if="searchError" class="mt-3 text-sm text-stone-500">
                            {{ searchError }}
                        </p>
                        <p
                            v-else-if="searchQuery.trim().length >= 2 && !searchLoading && !searchResults.length && !searchOpen"
                            class="mt-3 text-sm text-stone-500"
                        >
                            {{ t('No fragrances found.') }}
                        </p>
                    </div>

                    <p class="max-w-2xl text-sm leading-7 text-stone-600">
                        {{ t('Browse the full Firdous fragrance library with live search by name or brand.') }}
                    </p>
                </section>
            </div>
        </section>
    </AppLayout>
</template>
