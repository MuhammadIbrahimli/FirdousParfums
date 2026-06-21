<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import { useI18n } from '../../useI18n';

defineProps({
    categories: {
        type: Array,
        default: () => [],
    },
});

const { t, tu } = useI18n();
</script>

<template>
    <Head :title="t('Categories')" />

    <AppLayout>
        <section class="mx-auto max-w-7xl px-5 pb-24 pt-10 sm:px-8 lg:px-10">
            <div class="max-w-3xl">
                <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-500">
                    {{ tu('Explore') }}
                </p>
                <h1 class="mt-4 text-4xl font-light leading-[1.1] tracking-[-0.05em] text-stone-950 sm:text-6xl">
                    {{ t('Curated collections.') }}
                </h1>
                <p class="mt-5 text-lg font-light leading-8 text-stone-600">
                    {{ t('Step into our selected slates — from the most loved signatures to rare niche masterpieces.') }}
                </p>
            </div>

            <div v-if="categories.length" class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                <Link
                    v-for="category in categories"
                    :key="category.id"
                    :href="category.url"
                    class="group block overflow-hidden rounded-[2.25rem] border border-white/70 bg-white/60 shadow-[0_22px_80px_rgba(31,27,22,0.08)] backdrop-blur-xl transition duration-500 hover:-translate-y-1 hover:shadow-[0_32px_100px_rgba(31,27,22,0.16)]"
                >
                    <div class="relative aspect-[5/6] overflow-hidden bg-stone-100">
                        <img
                            v-if="category.image"
                            :src="category.image"
                            :alt="category.name"
                            class="h-full w-full object-cover transition duration-700 group-hover:scale-105"
                            loading="lazy"
                        >
                        <div v-else class="absolute inset-0 bg-[radial-gradient(circle_at_30%_25%,rgba(245,158,11,0.16),transparent_44%),linear-gradient(135deg,#2a241d,#161310)]" />
                        <div class="absolute inset-0 bg-gradient-to-t from-stone-950/70 via-stone-950/10 to-transparent" />
                        <div class="absolute bottom-0 left-0 right-0 p-7">
                            <p class="text-[0.65rem] font-semibold uppercase tracking-[0.26em] text-amber-100/80">
                                {{ t(':count fragrances', { count: category.products_count }) }}
                            </p>
                            <h2 class="mt-2 text-3xl font-light tracking-[-0.03em] text-white">
                                {{ category.name }}
                            </h2>
                        </div>
                    </div>
                </Link>
            </div>

            <div v-else class="mt-14 rounded-[2rem] border border-dashed border-stone-950/15 bg-white/45 p-12 text-center backdrop-blur">
                <p class="text-xl font-light text-stone-700">
                    {{ t('Collections will appear here once they are published.') }}
                </p>
            </div>
        </section>
    </AppLayout>
</template>
