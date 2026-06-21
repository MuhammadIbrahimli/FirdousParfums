<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import NoteBadge from '../Components/NoteBadge.vue';
import ProductCard from '../Components/ProductCard.vue';
import { useI18n } from '../useI18n';

const props = defineProps({
    categoryRows: {
        type: Array,
        default: () => [],
    },
    articles: {
        type: Array,
        default: () => [],
    },
});

const { t, localize, currentLocale, tu, upper } = useI18n();

const searchQuery = ref('');
const searchResults = ref([]);
const searchOpen = ref(false);
const searchLoading = ref(false);
const searchError = ref('');

let searchDebounceTimer = null;
let searchBlurTimer = null;
let searchRequestId = 0;

const hasRows = computed(() => props.categoryRows.length > 0);

const craftsmanshipItems = computed(() => [
    {
        eyebrow: '01',
        title: t('No old stock'),
        copy: t('Finished perfume is never stored on a shelf. Every bottle begins after the client chooses the scent, volume, and bottle.'),
    },
    {
        eyebrow: '02',
        title: t('Fresh oil blend'),
        copy: t('Perfume oils are measured and compounded after purchase, giving each order a clean, newly prepared character.'),
    },
    {
        eyebrow: '03',
        title: t('Local delivery rhythm'),
        copy: t('Sumgayit and Baku deliveries follow clear morning, evening, and weekend windows designed around made-to-order production.'),
    },
]);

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
    router.visit(`/catalog/${product.slug}`);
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
    <Head :title="t('Firdous Parfums')" />

    <AppLayout>
        <section class="relative mx-auto max-w-7xl px-5 pb-20 pt-12 sm:px-8 lg:px-10 lg:pb-28">
            <div class="space-y-8">
                <p class="inline-flex rounded-full border border-stone-950/10 bg-white/60 px-5 py-2 text-xs font-semibold uppercase tracking-[0.28em] text-stone-600 shadow-sm backdrop-blur">
                    {{ tu('Firdous Parfums') }}
                </p>

                <h1 class="text-[2rem] font-light leading-[1.12] tracking-[-0.06em] text-stone-950 sm:text-4xl lg:text-[2.75rem] lg:leading-[1.1] xl:text-5xl">
                    {{ t('Firdous Parfums creates custom oil-based haute perfumery, made fresh in Azerbaijan.') }}
                </h1>

                <div>
                    <p class="max-w-4xl text-lg font-light leading-8 text-stone-600 sm:text-xl lg:max-w-none">
                        {{ t('A luxury minimalist collection of intimate perfume formulas, blended by hand only after your order. Choose the composition, select the bottle, and receive a scent made for the exact moment you wear it.') }}
                    </p>

                    <div class="relative mt-10">
                        <label class="relative block">
                            <span class="sr-only">{{ t('Enter your favorite perfume name...') }}</span>
                            <svg
                                class="pointer-events-none absolute left-6 top-1/2 h-5 w-5 -translate-y-1/2 text-stone-400"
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
                                :placeholder="t('Enter your favorite perfume name...')"
                                class="w-full rounded-full border border-stone-950/10 bg-white/80 py-5 pl-14 pr-6 text-base font-light text-stone-950 shadow-[0_24px_80px_rgba(31,27,22,0.12)] backdrop-blur-xl transition duration-300 placeholder:text-stone-400 focus:border-stone-950/25 focus:bg-white focus:outline-none sm:text-lg"
                                @focus="handleSearchFocus"
                                @blur="handleSearchBlur"
                            >
                        </label>

                        <div
                            v-if="searchLoading && searchQuery.trim().length >= 2"
                            class="pointer-events-none absolute right-6 top-1/2 -translate-y-1/2 text-xs font-semibold uppercase tracking-[0.2em] text-stone-400"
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
                                            <div class="h-14 w-11 shrink-0 overflow-hidden rounded-t-full rounded-b-[1rem] border border-stone-950/5 bg-stone-100">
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

                        <p v-if="searchError" class="mt-3 text-sm font-light text-stone-500">
                            {{ searchError }}
                        </p>
                        <p
                            v-else-if="searchQuery.trim().length >= 2 && !searchLoading && !searchResults.length && !searchOpen"
                            class="mt-3 text-sm font-light text-stone-500"
                        >
                            {{ t('No fragrances found.') }}
                        </p>
                    </div>

                    <div class="mt-8 flex flex-col gap-4 sm:flex-row">
                        <Link
                            href="/quiz"
                            class="inline-flex items-center justify-center rounded-full bg-stone-950 px-8 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-white shadow-[0_24px_70px_rgba(31,27,22,0.24)] transition duration-300 hover:-translate-y-1 hover:bg-stone-800"
                        >
                            {{ tu('Find Your Scent') }}
                        </Link>
                        <Link
                            href="/catalog"
                            class="inline-flex items-center justify-center rounded-full border border-stone-950/15 bg-white/55 px-8 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-stone-800 backdrop-blur transition duration-300 hover:-translate-y-1 hover:border-stone-950/35 hover:bg-white"
                        >
                            {{ tu('Catalog') }}
                        </Link>
                    </div>
                </div>
            </div>
        </section>

        <section v-if="hasRows" id="catalog" class="space-y-20 py-10">
            <div v-for="row in categoryRows" :key="row.id" class="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
                <div class="flex items-end justify-between gap-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-500">
                            {{ tu('Collection') }}
                        </p>
                        <h2 class="mt-3 text-3xl font-light tracking-[-0.04em] text-stone-950 sm:text-5xl">
                            {{ row.name }}
                        </h2>
                    </div>
                    <Link
                        :href="row.view_all_url"
                        class="inline-flex shrink-0 items-center gap-2 rounded-full border border-stone-950/15 bg-white/55 px-5 py-2.5 text-xs font-semibold uppercase tracking-[0.22em] text-stone-700 backdrop-blur transition duration-300 hover:-translate-y-0.5 hover:border-stone-950/30 hover:bg-white"
                    >
                        {{ tu('View All') }}
                        <span aria-hidden="true">-></span>
                    </Link>
                </div>

                <div class="no-scrollbar mt-8 flex snap-x snap-mandatory gap-5 overflow-x-auto scroll-pl-5 pb-4">
                    <div
                        v-for="product in row.products"
                        :key="product.id"
                        class="w-[18rem] shrink-0 snap-start sm:w-[20rem]"
                    >
                        <ProductCard :product="product" />
                    </div>
                </div>
            </div>
        </section>

        <section v-else id="catalog" class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:px-10">
            <div class="rounded-[2rem] border border-dashed border-stone-950/15 bg-white/45 p-10 text-center backdrop-blur">
                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-500">{{ tu('Private Firdous catalog') }}</p>
                <p class="mx-auto mt-4 max-w-2xl text-2xl font-light text-stone-800">
                    {{ t('The public catalog appears here as soon as active perfume formulas are published in the Firdous Parfums admin.') }}
                </p>
                <Link href="/catalog" class="mt-8 inline-flex items-center justify-center rounded-full bg-stone-950 px-8 py-4 text-xs font-semibold uppercase tracking-[0.24em] text-white transition duration-300 hover:bg-stone-800">
                    {{ tu('Catalog') }}
                </Link>
            </div>
        </section>

        <section v-if="articles.length" class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:px-10">
            <div class="mb-12 flex flex-col justify-between gap-6 md:flex-row md:items-end">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-500">
                        {{ tu('Journal') }}
                    </p>
                    <h2 class="mt-4 max-w-3xl text-4xl font-light tracking-[-0.04em] text-stone-950 sm:text-5xl">
                        {{ t('Notes on craft, oils, and the art of attar.') }}
                    </h2>
                </div>
                <Link href="/articles" class="text-sm font-semibold uppercase tracking-[0.24em] text-stone-600 transition duration-300 hover:text-stone-950">
                    {{ tu('All Articles') }} ->
                </Link>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                <Link
                    v-for="article in articles"
                    :key="article.id"
                    :href="article.url"
                    class="group overflow-hidden rounded-[2rem] border border-white/70 bg-white/60 shadow-[0_22px_80px_rgba(31,27,22,0.08)] backdrop-blur-xl transition duration-500 hover:-translate-y-1 hover:bg-white/85 hover:shadow-[0_32px_100px_rgba(31,27,22,0.14)]"
                >
                    <div class="aspect-[4/3] overflow-hidden bg-stone-100">
                        <img
                            v-if="article.image"
                            :src="article.image"
                            :alt="article.title"
                            class="h-full w-full object-cover transition duration-700 group-hover:scale-105"
                            loading="lazy"
                        >
                        <div v-else class="flex h-full items-center justify-center bg-gradient-to-br from-white via-amber-50 to-stone-200">
                            <span class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-400">Firdous</span>
                        </div>
                    </div>
                    <div class="p-6">
                        <h3 class="text-xl font-light leading-snug tracking-[-0.02em] text-stone-950">
                            {{ article.title }}
                        </h3>
                    </div>
                </Link>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-5 pb-24 pt-10 sm:px-8 lg:px-10">
            <div class="rounded-[2.5rem] bg-stone-950 p-6 text-white shadow-[0_35px_100px_rgba(31,27,22,0.18)] sm:p-10">
                <div class="grid gap-12 lg:grid-cols-[0.9fr_1.1fr]">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-400">
                            {{ tu('Craftsmanship') }}
                        </p>
                        <h2 class="mt-5 text-4xl font-light tracking-[-0.04em] sm:text-6xl">
                            {{ t('Fresh perfume is the luxury.') }}
                        </h2>
                    </div>

                    <div class="grid gap-4 md:grid-cols-3">
                        <div
                            v-for="item in craftsmanshipItems"
                            :key="item.eyebrow"
                            class="rounded-[1.75rem] border border-white/10 bg-white/[0.06] p-6"
                        >
                            <p class="text-xs font-semibold uppercase tracking-[0.28em] text-amber-100">
                                {{ item.eyebrow }}
                            </p>
                            <h3 class="mt-8 text-2xl font-light">
                                {{ item.title }}
                            </h3>
                            <p class="mt-4 text-sm leading-6 text-stone-300">
                                {{ item.copy }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
