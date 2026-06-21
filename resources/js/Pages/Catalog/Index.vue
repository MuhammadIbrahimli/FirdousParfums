<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import ProductCard from '../../Components/ProductCard.vue';
import NoteBadge from '../../Components/NoteBadge.vue';
import PriceRangeSlider from '../../Components/PriceRangeSlider.vue';
import { lockBodyScroll, unlockBodyScroll } from '../../scrollLock';
import { useI18n } from '../../useI18n';

const props = defineProps({
    products: {
        type: Object,
        default: () => ({ data: [], current_page: 1, last_page: 1, prev_page_url: null, next_page_url: null, total: 0, per_page: 12 }),
    },
    categories: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({ brands: [], notes: [], priceBounds: { min: 0, max: 0 } }),
    },
    activeFilters: {
        type: Object,
        default: () => ({ category: null, categoryName: null, brand: null, notes: [], price_min: null, price_max: null, sort: 'latest' }),
    },
});

const { t, tu, localize } = useI18n();

const drawerOpen = ref(false);

const sortOptions = computed(() => [
    { value: 'popularity', label: t('Popularity') },
    { value: 'latest', label: t('Date Added') },
    { value: 'price_asc', label: t('Price: Low to High') },
    { value: 'price_desc', label: t('Price: High to Low') },
]);

const bounds = computed(() => props.filters.priceBounds ?? { min: 0, max: 0 });
const hasPriceRange = computed(() => bounds.value.max > bounds.value.min);

const form = reactive({
    category: props.activeFilters.category ?? null,
    brand: props.activeFilters.brand ?? null,
    notes: Array.isArray(props.activeFilters.notes) ? [...props.activeFilters.notes] : [],
    price_min: props.activeFilters.price_min ?? bounds.value.min,
    price_max: props.activeFilters.price_max ?? bounds.value.max,
    sort: props.activeFilters.sort ?? 'latest',
});

const syncFormFromActive = () => {
    form.category = props.activeFilters.category ?? null;
    form.brand = props.activeFilters.brand ?? null;
    form.notes = Array.isArray(props.activeFilters.notes) ? [...props.activeFilters.notes] : [];
    form.price_min = props.activeFilters.price_min ?? bounds.value.min;
    form.price_max = props.activeFilters.price_max ?? bounds.value.max;
    form.sort = props.activeFilters.sort ?? 'latest';
};

const hasCategory = computed(() => Boolean(props.activeFilters.category));
const items = computed(() => props.products?.data ?? []);

const activeFilterCount = computed(() => {
    let count = 0;
    if (form.brand) count += 1;
    count += form.notes.length;
    if (form.price_min > bounds.value.min) count += 1;
    if (form.price_max < bounds.value.max) count += 1;
    return count;
});

const buildParams = (overrides = {}) => {
    const merged = { ...form, ...overrides };
    const params = {};

    if (merged.category) params.category = merged.category;
    if (merged.brand) params.brand = merged.brand;
    if (merged.notes?.length) params.notes = merged.notes;
    if (merged.price_min != null && merged.price_min > bounds.value.min) params.price_min = merged.price_min;
    if (merged.price_max != null && merged.price_max < bounds.value.max) params.price_max = merged.price_max;
    if (merged.sort && merged.sort !== 'latest') params.sort = merged.sort;

    return params;
};

const apply = (overrides = {}, options = {}) => {
    router.get('/catalog', buildParams(overrides), {
        preserveScroll: true,
        preserveState: true,
        replace: true,
        ...options,
    });
};

const selectCategory = (slug) => {
    form.category = form.category === slug ? null : slug;
    apply();
};

const clearCategory = () => {
    form.category = null;
    apply();
};

const toggleNote = (slug) => {
    const index = form.notes.indexOf(slug);
    if (index === -1) {
        form.notes.push(slug);
    } else {
        form.notes.splice(index, 1);
    }
};

const selectBrand = (brand) => {
    form.brand = form.brand === brand ? null : brand;
};

const applyDrawer = () => {
    drawerOpen.value = false;
    apply();
};

const resetFilters = () => {
    form.brand = null;
    form.notes = [];
    form.price_min = bounds.value.min;
    form.price_max = bounds.value.max;
    apply();
    drawerOpen.value = false;
};

const onSortChange = (event) => {
    form.sort = event.target.value;
    apply();
};

const pageUrl = (url) => url;

watch(drawerOpen, (open) => {
    if (open) {
        syncFormFromActive();
        lockBodyScroll();
    } else {
        unlockBodyScroll();
    }
});

watch(bounds, (next) => {
    if (props.activeFilters.price_min == null) {
        form.price_min = next.min;
    }

    if (props.activeFilters.price_max == null) {
        form.price_max = next.max;
    }
});

watch(() => props.activeFilters, () => {
    if (!drawerOpen.value) {
        syncFormFromActive();
    }
}, { deep: true });

onBeforeUnmount(() => {
    if (drawerOpen.value) {
        unlockBodyScroll();
    }
});
</script>

<template>
    <Head :title="t('Catalog')" />

    <AppLayout>
        <section
            v-if="!hasCategory"
            key="full"
            class="relative isolate mx-auto mt-2 max-w-7xl overflow-hidden rounded-[2.5rem] px-5 py-16 sm:px-10 sm:py-20 lg:py-28"
        >
            <div class="pointer-events-none absolute inset-0 rounded-[2.5rem] bg-[radial-gradient(circle_at_20%_20%,rgba(245,158,11,0.18),transparent_42%),radial-gradient(circle_at_80%_70%,rgba(120,113,108,0.28),transparent_46%),linear-gradient(135deg,#2a241d,#161310_70%)]" aria-hidden="true" />
            <div class="pointer-events-none absolute inset-0 rounded-[2.5rem] bg-[radial-gradient(ellipse_at_70%_40%,rgba(68,64,60,0.45),transparent_55%),radial-gradient(ellipse_at_20%_80%,rgba(28,25,23,0.6),transparent_50%)] opacity-80" aria-hidden="true" />

            <div class="relative z-10 max-w-3xl">
                    <p class="text-xs font-semibold uppercase tracking-[0.34em] text-amber-100/80">
                        {{ tu('The Firdous Catalog') }}
                    </p>
                    <h1 class="mt-5 text-4xl font-light leading-[1.08] tracking-[-0.05em] text-white sm:text-6xl">
                        {{ t('Raw notes, patiently composed.') }}
                    </h1>
                    <p class="mt-5 max-w-xl text-base font-light leading-7 text-stone-200/90 sm:text-lg">
                        {{ t('Patchouli, cinnamon, amber and oud — explore the full library and filter to the exact character you wear.') }}
                    </p>
            </div>

            <div class="relative z-10 mt-10 flex flex-wrap gap-3">
                <button
                    v-for="category in categories"
                    :key="category.id"
                    type="button"
                    class="rounded-full border border-white/25 bg-white/10 px-6 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-white backdrop-blur-md transition duration-300 hover:-translate-y-0.5 hover:border-white/60 hover:bg-white/20"
                    @click="selectCategory(category.slug)"
                >
                    {{ category.name }}
                </button>
            </div>
        </section>

        <section
            v-else
            key="compact"
            class="relative isolate mx-auto mt-2 max-w-7xl overflow-hidden rounded-[2rem] px-6 py-8 sm:px-10"
        >
            <div class="pointer-events-none absolute inset-0 rounded-[2rem] bg-[linear-gradient(135deg,#2a241d,#161310_75%)]" aria-hidden="true" />
            <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p class="text-[0.65rem] font-semibold uppercase tracking-[0.32em] text-amber-100/70">
                            {{ tu('Category') }}
                        </p>
                        <h1 class="mt-2 text-3xl font-light tracking-[-0.04em] text-white sm:text-4xl">
                            {{ activeFilters.categoryName }}
                        </h1>
                    </div>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 px-5 py-2.5 text-xs font-semibold uppercase tracking-[0.22em] text-white backdrop-blur transition duration-300 hover:border-white/60 hover:bg-white/20"
                        @click="clearCategory"
                    >
                        {{ tu('All Fragrances') }}
                    </button>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-5 py-12 sm:px-8 lg:px-10">
            <div class="flex flex-col gap-4 border-b border-stone-950/10 pb-6 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-full border border-stone-950/15 bg-white/60 px-6 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-stone-800 backdrop-blur transition duration-300 hover:-translate-y-0.5 hover:border-stone-950/30 hover:bg-white"
                        @click="drawerOpen = true"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M6 12h12M10 18h4" />
                        </svg>
                        {{ tu('Filters') }}
                        <span v-if="activeFilterCount" class="ml-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-stone-950 px-1.5 text-[0.6rem] font-bold text-white">
                            {{ activeFilterCount }}
                        </span>
                    </button>
                    <p class="hidden text-xs font-light uppercase tracking-[0.2em] text-stone-500 sm:block">
                        {{ t(':count fragrances', { count: products.total ?? items.length }) }}
                    </p>
                </div>

                <label class="inline-flex items-center gap-3">
                    <span class="text-[0.65rem] font-semibold uppercase tracking-[0.24em] text-stone-500">{{ tu('Sort By') }}</span>
                    <span class="relative">
                        <select
                            :value="form.sort"
                            class="appearance-none rounded-full border border-stone-950/15 bg-white/70 py-3 pl-5 pr-11 text-xs font-semibold uppercase tracking-[0.18em] text-stone-800 backdrop-blur transition duration-300 hover:border-stone-950/30 focus:border-stone-950/40 focus:outline-none"
                            @change="onSortChange"
                        >
                            <option v-for="option in sortOptions" :key="option.value" :value="option.value">
                                {{ option.label }}
                            </option>
                        </select>
                        <span class="pointer-events-none absolute right-4 top-1/2 -translate-y-1/2 text-[0.6rem] text-stone-400">v</span>
                    </span>
                </label>
            </div>

            <div v-if="items.length" class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <ProductCard v-for="product in items" :key="product.id" :product="product" />
            </div>

            <div v-else class="mt-10 rounded-[2rem] border border-dashed border-stone-950/15 bg-white/45 p-12 text-center backdrop-blur">
                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-500">{{ tu('No fragrances found.') }}</p>
                <p class="mx-auto mt-4 max-w-md text-xl font-light text-stone-800">
                    {{ t('Try adjusting or clearing your filters to see more of the library.') }}
                </p>
                <button type="button" class="mt-6 inline-flex rounded-full bg-stone-950 px-7 py-3 text-xs font-semibold uppercase tracking-[0.24em] text-white transition duration-300 hover:bg-stone-800" @click="resetFilters">
                    {{ tu('Clear filters') }}
                </button>
            </div>

            <div
                v-if="products.last_page > 1"
                class="mt-12 flex flex-col items-center gap-5 border-t border-stone-950/10 pt-10 sm:flex-row sm:justify-between"
            >
                <p class="text-sm font-light tracking-[0.04em] text-stone-500">
                    {{ t('Page :current of :last', { current: products.current_page, last: products.last_page }) }}
                </p>
                <div class="flex items-center gap-3">
                    <Link
                        v-if="products.prev_page_url"
                        :href="pageUrl(products.prev_page_url)"
                        preserve-scroll
                        class="inline-flex items-center justify-center rounded-full border border-stone-950/15 bg-white/60 px-6 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-stone-800 backdrop-blur transition duration-300 hover:border-stone-950/30 hover:bg-white"
                    >
                        {{ tu('Previous page') }}
                    </Link>
                    <Link
                        v-if="products.next_page_url"
                        :href="pageUrl(products.next_page_url)"
                        preserve-scroll
                        class="inline-flex items-center justify-center rounded-full border border-stone-950/15 bg-stone-950 px-6 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-white transition duration-300 hover:bg-stone-800"
                    >
                        {{ tu('Next page') }}
                    </Link>
                </div>
            </div>
        </section>

        <!-- Filters drawer -->
        <transition name="soft-fade">
            <div v-if="drawerOpen" class="fixed inset-0 z-[60]" @keydown.esc="drawerOpen = false">
                <button
                    type="button"
                    class="absolute inset-0 min-h-[100dvh] cursor-default bg-stone-950/30 backdrop-blur-sm touch-none"
                    :aria-label="t('Close')"
                    @click="drawerOpen = false"
                    @touchmove.prevent
                    @wheel.prevent
                />

                <aside class="absolute right-0 top-0 flex h-[100dvh] max-h-[100dvh] w-full max-w-md flex-col overflow-hidden border-l border-white/60 bg-[#faf7f0] shadow-[0_0_120px_rgba(31,27,22,0.25)]">
                    <div class="flex shrink-0 items-center justify-between border-b border-stone-950/10 px-7 py-6">
                        <h2 class="text-lg font-light tracking-[-0.02em] text-stone-950">{{ t('Filters') }}</h2>
                        <button type="button" class="rounded-full border border-stone-950/15 p-2 text-stone-600 transition hover:border-stone-950/30 hover:text-stone-950" @click="drawerOpen = false">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18" /></svg>
                        </button>
                    </div>

                    <div class="min-h-0 flex-1 space-y-9 overflow-y-auto overscroll-contain px-7 py-7">
                        <!-- Categories -->
                        <div v-if="categories.length">
                            <h3 class="text-[0.65rem] font-semibold uppercase tracking-[0.26em] text-stone-500">{{ tu('Categories') }}</h3>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <button
                                    v-for="category in categories"
                                    :key="category.id"
                                    type="button"
                                    class="rounded-full border px-4 py-2 text-xs font-medium tracking-[0.04em] transition duration-300"
                                    :class="form.category === category.slug ? 'border-stone-950 bg-stone-950 text-white' : 'border-stone-950/15 bg-white/60 text-stone-700 hover:border-stone-950/30'"
                                    @click="form.category = form.category === category.slug ? null : category.slug"
                                >
                                    {{ category.name }}
                                </button>
                            </div>
                        </div>

                        <!-- Price -->
                        <div v-if="hasPriceRange">
                            <h3 class="text-[0.65rem] font-semibold uppercase tracking-[0.26em] text-stone-500">{{ t('Price per 10 ml') }}</h3>
                            <div class="mt-4">
                                <PriceRangeSlider
                                    :min="bounds.min"
                                    :max="bounds.max"
                                    :model-min="form.price_min"
                                    :model-max="form.price_max"
                                    @update:model-min="form.price_min = $event"
                                    @update:model-max="form.price_max = $event"
                                />
                            </div>
                        </div>

                        <!-- Brands -->
                        <div v-if="filters.brands.length">
                            <h3 class="text-[0.65rem] font-semibold uppercase tracking-[0.26em] text-stone-500">{{ tu('Brand') }}</h3>
                            <div class="mt-4 max-h-44 space-y-1 overflow-y-auto pr-1">
                                <label
                                    v-for="brand in filters.brands"
                                    :key="brand"
                                    class="flex cursor-pointer items-center gap-3 rounded-xl px-2 py-2 text-sm font-light text-stone-700 transition hover:bg-white/70"
                                >
                                    <input type="radio" :checked="form.brand === brand" class="h-4 w-4 accent-stone-950" @change="selectBrand(brand)">
                                    {{ brand }}
                                </label>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div v-if="filters.notes.length">
                            <h3 class="text-[0.65rem] font-semibold uppercase tracking-[0.26em] text-stone-500">{{ tu('Notes') }}</h3>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <button
                                    v-for="note in filters.notes"
                                    :key="note.slug"
                                    type="button"
                                    @click="toggleNote(note.slug)"
                                >
                                    <NoteBadge
                                        :note="note"
                                        size="sm"
                                        :class="form.notes.includes(note.slug) ? 'ring-2 ring-stone-950 ring-offset-1' : 'opacity-70'"
                                    />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-3 border-t border-stone-950/10 bg-[#faf7f0] px-7 py-6 pb-[max(1.5rem,env(safe-area-inset-bottom))]">
                        <button type="button" class="flex-1 rounded-full border border-stone-950/15 bg-white/60 px-5 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-stone-800 transition hover:border-stone-950/30" @click="resetFilters">
                            {{ tu('Clear') }}
                        </button>
                        <button type="button" class="flex-1 rounded-full bg-stone-950 px-5 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-white transition hover:bg-stone-800" @click="applyDrawer">
                            {{ tu('Apply') }}
                        </button>
                    </div>
                </aside>
            </div>
        </transition>
    </AppLayout>
</template>
