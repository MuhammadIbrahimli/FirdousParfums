<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';

const props = defineProps({
    products: {
        type: Array,
        default: () => [],
    },
});

const page = usePage();
const translations = computed(() => page.props.i18n?.translations ?? {});
const t = (key) => translations.value[key] ?? key;

const noteTypes = [
    { key: 'top', label: 'Top' },
    { key: 'heart', label: 'Heart' },
    { key: 'base', label: 'Base' },
];

const formatPrice = (price) => {
    if (!price) {
        return null;
    }

    return `${Number(price).toFixed(2)} AZN`;
};

const craftsmanshipItems = [
    {
        eyebrow: '01',
        title: 'No old stock',
        copy: 'Finished perfume is never stored on a shelf. Every bottle begins after the client chooses the scent, volume, and bottle.',
    },
    {
        eyebrow: '02',
        title: 'Fresh oil blend',
        copy: 'Perfume oils are measured and compounded after purchase, giving each order a clean, newly prepared character.',
    },
    {
        eyebrow: '03',
        title: 'Local delivery rhythm',
        copy: 'Sumgayit and Baku deliveries follow clear morning, evening, and weekend windows designed around made-to-order production.',
    },
];
</script>

<template>
    <Head title="Firdous Parfums" />

    <AppLayout>
        <section class="relative mx-auto max-w-7xl px-5 pb-20 pt-12 sm:px-8 lg:px-10 lg:pb-28">
            <div class="grid items-end gap-12 lg:grid-cols-[1.1fr_0.9fr]">
                <div>
                    <p class="mb-7 inline-flex rounded-full border border-stone-950/10 bg-white/60 px-5 py-2 text-xs font-semibold uppercase tracking-[0.28em] text-stone-600 shadow-sm backdrop-blur">
                        {{ t('Firdous Parfums') }}
                    </p>
                    <h1 class="max-w-5xl text-6xl font-light tracking-[-0.08em] text-stone-950 sm:text-7xl lg:text-8xl">
                        Firdous Parfums creates custom oil-based haute perfumery, made fresh in Azerbaijan.
                    </h1>
                    <p class="mt-8 max-w-2xl text-lg font-light leading-8 text-stone-600 sm:text-xl">
                        A luxury minimalist collection of intimate perfume formulas, blended by hand only after your order. Choose the composition, select the bottle, and receive a scent made for the exact moment you wear it.
                    </p>
                    <div class="mt-10 flex flex-col gap-4 sm:flex-row">
                        <Link
                            href="/quiz"
                            class="inline-flex items-center justify-center rounded-full bg-stone-950 px-8 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-white shadow-[0_24px_70px_rgba(31,27,22,0.24)] transition duration-300 hover:-translate-y-1 hover:bg-stone-800"
                        >
                            {{ t('Find Your Scent') }}
                        </Link>
                        <a
                            href="#catalog"
                            class="inline-flex items-center justify-center rounded-full border border-stone-950/15 bg-white/55 px-8 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-stone-800 backdrop-blur transition duration-300 hover:-translate-y-1 hover:border-stone-950/35 hover:bg-white"
                        >
                            {{ t('Catalog') }}
                        </a>
                    </div>
                </div>

                <div class="relative min-h-[32rem] overflow-hidden rounded-[2.5rem] border border-white/70 bg-white/45 p-6 shadow-[0_35px_100px_rgba(31,27,22,0.12)] backdrop-blur-2xl">
                    <div class="absolute inset-0 bg-[radial-gradient(circle_at_50%_16%,rgba(255,255,255,0.95),transparent_38%),linear-gradient(145deg,rgba(120,113,108,0.08),rgba(245,158,11,0.10))]" />
                    <div class="relative flex h-full min-h-[29rem] flex-col justify-between rounded-[2rem] border border-stone-950/10 bg-[#faf7f0]/55 p-8">
                        <div class="flex justify-between text-xs font-semibold uppercase tracking-[0.28em] text-stone-500">
                            <span>Firdous Parfums</span>
                            <span>AZN</span>
                        </div>
                        <div class="mx-auto flex h-72 w-40 items-end justify-center">
                            <div class="relative h-64 w-28 rounded-t-[4rem] rounded-b-[2rem] border border-stone-950/15 bg-gradient-to-b from-white/90 via-amber-50/80 to-stone-200/70 shadow-[inset_0_1px_24px_rgba(255,255,255,0.9),0_30px_80px_rgba(31,27,22,0.18)]">
                                <div class="absolute left-1/2 top-8 h-28 w-12 -translate-x-1/2 rounded-full bg-white/55 blur-xl" />
                                <div class="absolute left-1/2 top-[-3.2rem] h-14 w-12 -translate-x-1/2 rounded-t-2xl border border-stone-950/15 bg-stone-900" />
                                <div class="absolute left-1/2 top-24 h-px w-16 -translate-x-1/2 bg-stone-950/20" />
                            </div>
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-500">Made-to-order perfumery</p>
                            <p class="mt-3 text-3xl font-light leading-tight text-stone-950">
                                No stock perfume. Only fresh composition.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="catalog" class="mx-auto max-w-7xl px-5 py-20 sm:px-8 lg:px-10">
            <div class="mb-12 flex flex-col justify-between gap-6 md:flex-row md:items-end">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-500">
                        {{ t('Catalog') }}
                    </p>
                    <h2 class="mt-4 max-w-3xl text-4xl font-light tracking-[-0.04em] text-stone-950 sm:text-6xl">
                        Firdous Parfums catalog for quiet, personal signatures.
                    </h2>
                </div>
                <Link href="/discovery-set" class="text-sm font-semibold uppercase tracking-[0.24em] text-stone-600 transition duration-300 hover:text-stone-950">
                    {{ t('Discovery Set') }} ->
                </Link>
            </div>

            <div v-if="products.length" class="grid gap-5 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                <article
                    v-for="product in products"
                    :key="product.id"
                    class="group overflow-hidden rounded-[2rem] border border-white/70 bg-white/60 p-3 shadow-[0_22px_80px_rgba(31,27,22,0.08)] backdrop-blur-xl transition duration-500 hover:-translate-y-1 hover:bg-white/85 hover:shadow-[0_32px_100px_rgba(31,27,22,0.14)]"
                >
                    <div class="relative aspect-[4/5] overflow-hidden rounded-[1.5rem] bg-stone-100">
                        <img
                            v-if="product.image"
                            :src="product.image"
                            :alt="product.title"
                            class="h-full w-full object-cover transition duration-700 group-hover:scale-105"
                            loading="lazy"
                        >
                        <div v-else class="flex h-full items-center justify-center bg-gradient-to-br from-white via-amber-50 to-stone-200">
                            <div class="h-44 w-24 rounded-t-full rounded-b-[2rem] border border-stone-950/10 bg-white/55 shadow-inner" />
                        </div>
                        <div v-if="product.starting_price" class="absolute right-4 top-4 rounded-full bg-stone-950/90 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-white backdrop-blur">
                            From {{ formatPrice(product.starting_price) }}
                        </div>
                    </div>

                    <div class="p-5">
                        <h3 class="text-2xl font-light tracking-[-0.03em] text-stone-950">
                            {{ product.title }}
                        </h3>
                        <p class="mt-3 line-clamp-3 text-sm leading-6 text-stone-600">
                            {{ product.description }}
                        </p>

                        <div class="mt-5 space-y-2">
                            <div
                                v-for="type in noteTypes"
                                :key="type.key"
                                class="flex items-center gap-3"
                            >
                                <span class="w-14 text-[0.65rem] font-semibold uppercase tracking-[0.22em] text-stone-400">
                                    {{ type.label }}
                                </span>
                                <div class="flex flex-wrap gap-2">
                                    <span
                                        v-for="note in product.notes?.[type.key] ?? []"
                                        :key="`${type.key}-${note}`"
                                        class="rounded-full border border-stone-950/10 bg-stone-50 px-3 py-1 text-[0.7rem] font-medium text-stone-600"
                                    >
                                        {{ note }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <Link
                            :href="`/catalog/${product.slug}`"
                            class="mt-6 inline-flex w-full items-center justify-center rounded-full border border-stone-950/15 bg-stone-950 px-5 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-white transition duration-300 hover:bg-stone-800"
                        >
                            {{ t('Configure Scent') }}
                        </Link>
                    </div>
                </article>
            </div>

            <div v-else class="rounded-[2rem] border border-dashed border-stone-950/15 bg-white/45 p-10 text-center backdrop-blur">
                <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-500">Private Firdous catalog</p>
                <p class="mx-auto mt-4 max-w-2xl text-2xl font-light text-stone-800">
                    The public catalog appears here as soon as active perfume formulas are published in the Firdous Parfums admin.
                </p>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-5 pb-24 pt-10 sm:px-8 lg:px-10">
            <div class="rounded-[2.5rem] bg-stone-950 p-6 text-white shadow-[0_35px_100px_rgba(31,27,22,0.18)] sm:p-10">
                <div class="grid gap-12 lg:grid-cols-[0.9fr_1.1fr]">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-400">
                            Craftsmanship
                        </p>
                        <h2 class="mt-5 text-4xl font-light tracking-[-0.04em] sm:text-6xl">
                            Fresh perfume is the luxury.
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
