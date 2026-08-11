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

const heroSrc = '/images/hero.jpg';
const heroTitleLetters = 'Firdous'.split('');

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
        <section class="home-hero relative -mt-24 overflow-hidden">
            <div class="home-hero__frame relative h-[min(82vh,36rem)] sm:h-[min(80vh,38rem)] lg:h-[min(84vh,42rem)]">
                <img
                    :src="heroSrc"
                    alt=""
                    class="home-hero__image absolute inset-0 h-full w-full object-cover object-[center_58%] sm:object-[center_55%] lg:object-[center_52%]"
                    fetchpriority="high"
                >

                <div class="absolute inset-0 bg-gradient-to-b from-stone-950/55 via-stone-950/10 to-stone-950/70" />
                <div class="absolute inset-0 bg-[radial-gradient(ellipse_80%_70%_at_50%_45%,transparent_0%,rgba(31,27,22,0.55)_100%)]" />
                <div class="absolute inset-0 bg-[linear-gradient(135deg,rgba(180,140,80,0.12)_0%,transparent_42%,rgba(255,250,242,0.08)_100%)]" />
                <div class="home-hero__grain pointer-events-none absolute inset-0 opacity-[0.18]" aria-hidden="true" />

                <div class="absolute inset-0 flex flex-col items-center justify-center px-6 pb-8 pt-14 text-center sm:px-10 sm:pb-10">
                    <div class="home-hero__content max-w-5xl">
                        <p class="home-hero__eyebrow text-[0.65rem] font-medium uppercase tracking-[0.55em] text-amber-100/75 sm:text-xs sm:tracking-[0.62em]">
                            {{ tu('Premium perfumery') }}
                        </p>

                        <p class="home-hero__title mt-5 font-light leading-[0.92] tracking-[-0.045em] text-white sm:mt-6" aria-label="Firdous">
                            <span
                                v-for="(letter, index) in heroTitleLetters"
                                :key="`${letter}-${index}`"
                                class="home-hero__letter inline-block"
                                :style="{ animationDelay: `${0.32 + index * 0.07}s` }"
                            >{{ letter }}</span>
                        </p>

                        <div class="home-hero__divider mx-auto mt-6 flex items-center justify-center gap-4 sm:mt-7">
                            <span class="home-hero__divider-line h-px w-10 bg-gradient-to-r from-transparent via-amber-200/55 to-amber-100/80 sm:w-16" />
                            <span class="home-hero__divider-dot h-1 w-1 rounded-full bg-amber-100/70 ring-4 ring-amber-100/10" />
                            <span class="home-hero__divider-line h-px w-10 bg-gradient-to-l from-transparent via-amber-200/55 to-amber-100/80 sm:w-16" />
                        </div>

                        <p class="home-hero__subtitle mt-6 font-light italic tracking-[0.48em] text-amber-50/90 sm:mt-7 sm:tracking-[0.58em]">
                            parfums
                        </p>
                    </div>
                </div>

                <div class="home-hero__fade pointer-events-none absolute inset-x-0 bottom-0" aria-hidden="true" />
            </div>
        </section>

        <section class="relative mx-auto max-w-7xl px-5 pb-20 pt-6 sm:px-8 lg:px-10 lg:pb-28 lg:pt-8">
            <div class="space-y-8">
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

<style scoped>
.home-hero__image {
    animation: home-hero-ken-burns 24s ease-in-out infinite alternate;
    will-change: transform;
}

.home-hero__grain {
    background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 256 256' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='4' stitchTiles='stitch'/%3E%3C/filter%3E%3Crect width='100%25' height='100%25' filter='url(%23n)'/%3E%3C/svg%3E");
    mix-blend-mode: soft-light;
}

.home-hero__fade {
    height: clamp(7rem, 22vh, 11rem);
    background: linear-gradient(
        to top,
        #faf7f0 0%,
        rgba(250, 247, 240, 0.97) 14%,
        rgba(250, 247, 240, 0.88) 28%,
        rgba(250, 247, 240, 0.68) 44%,
        rgba(250, 247, 240, 0.42) 60%,
        rgba(250, 247, 240, 0.18) 78%,
        transparent 100%
    );
}

.home-hero__content {
    animation: home-hero-content-float 9s ease-in-out 2s infinite;
}

.home-hero__eyebrow {
    animation: home-hero-reveal 1.35s cubic-bezier(0.22, 1, 0.36, 1) both 0.1s;
}

.home-hero__title {
    font-size: clamp(4.25rem, 15vw, 9.5rem);
    text-shadow:
        0 0 90px rgba(255, 232, 190, 0.18),
        0 2px 4px rgba(31, 27, 22, 0.15),
        0 16px 48px rgba(0, 0, 0, 0.42);
}

.home-hero__letter {
    animation: home-hero-letter 1.1s cubic-bezier(0.22, 1, 0.36, 1) both;
}

.home-hero__divider-line {
    transform-origin: center;
    animation: home-hero-divider-grow 1.2s cubic-bezier(0.22, 1, 0.36, 1) both 0.82s;
}

.home-hero__divider-dot {
    animation: home-hero-dot 1.1s cubic-bezier(0.22, 1, 0.36, 1) both 0.95s;
}

.home-hero__subtitle {
    font-size: clamp(1.25rem, 4.2vw, 2.25rem);
    text-shadow:
        0 0 40px rgba(255, 236, 200, 0.12),
        0 6px 28px rgba(0, 0, 0, 0.38);
    animation: home-hero-subtitle 1.45s cubic-bezier(0.22, 1, 0.36, 1) both 1.05s,
        home-hero-subtitle-float 7s ease-in-out 2.6s infinite;
}

@keyframes home-hero-ken-burns {
    from {
        transform: scale(1.03);
    }

    to {
        transform: scale(1.1);
    }
}

@keyframes home-hero-reveal {
    from {
        opacity: 0;
        transform: translateY(18px);
        filter: blur(8px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
        filter: blur(0);
    }
}

@keyframes home-hero-letter {
    from {
        opacity: 0;
        transform: translateY(28px) scale(0.94);
        filter: blur(6px);
    }

    to {
        opacity: 1;
        transform: translateY(0) scale(1);
        filter: blur(0);
    }
}

@keyframes home-hero-divider-grow {
    from {
        opacity: 0;
        transform: scaleX(0.2);
    }

    to {
        opacity: 1;
        transform: scaleX(1);
    }
}

@keyframes home-hero-dot {
    from {
        opacity: 0;
        transform: scale(0);
    }

    to {
        opacity: 1;
        transform: scale(1);
    }
}

@keyframes home-hero-subtitle {
    from {
        opacity: 0;
        transform: translateY(16px);
        filter: blur(4px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
        filter: blur(0);
    }
}

@keyframes home-hero-content-float {
    0%,
    100% {
        transform: translateY(0);
    }

    50% {
        transform: translateY(-5px);
    }
}

@keyframes home-hero-subtitle-float {
    0%,
    100% {
        transform: translateY(0);
        opacity: 0.9;
    }

    50% {
        transform: translateY(-3px);
        opacity: 1;
    }
}

@media (prefers-reduced-motion: reduce) {
    .home-hero__image,
    .home-hero__content,
    .home-hero__eyebrow,
    .home-hero__letter,
    .home-hero__divider-line,
    .home-hero__divider-dot,
    .home-hero__subtitle {
        animation: none;
    }
}
</style>
