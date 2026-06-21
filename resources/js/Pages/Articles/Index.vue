<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import { useI18n } from '../../useI18n';

defineProps({
    articles: {
        type: Array,
        default: () => [],
    },
});

const { t, tu } = useI18n();
</script>

<template>
    <Head :title="t('Articles')" />

    <AppLayout>
        <section class="mx-auto max-w-6xl px-5 pb-24 pt-10 sm:px-8 lg:px-10">
            <div class="max-w-3xl">
                <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-500">
                    {{ tu('Journal') }}
                </p>
                <h1 class="mt-4 text-4xl font-light leading-[1.1] tracking-[-0.05em] text-stone-950 sm:text-6xl">
                    {{ t('The Firdous Journal') }}
                </h1>
                <p class="mt-5 text-lg font-light leading-8 text-stone-600">
                    {{ t('Reflections on craft, pure oils, and the quiet art of attar.') }}
                </p>
            </div>

            <div v-if="articles.length" class="mt-14 space-y-8">
                <article
                    v-for="article in articles"
                    :key="article.id"
                    class="grid gap-6 overflow-hidden rounded-[2.25rem] border border-white/70 bg-white/60 p-4 shadow-[0_22px_80px_rgba(31,27,22,0.08)] backdrop-blur-xl transition duration-500 hover:shadow-[0_32px_100px_rgba(31,27,22,0.14)] md:grid-cols-[0.9fr_1.1fr] md:p-5"
                >
                    <Link :href="article.url" class="block overflow-hidden rounded-[1.75rem] bg-stone-100">
                        <div class="aspect-[4/3] h-full w-full overflow-hidden">
                            <img
                                v-if="article.image"
                                :src="article.image"
                                :alt="article.title"
                                class="h-full w-full object-cover transition duration-700 hover:scale-105"
                                loading="lazy"
                            >
                            <div v-else class="flex h-full items-center justify-center bg-gradient-to-br from-white via-amber-50 to-stone-200">
                                <span class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-400">Firdous</span>
                            </div>
                        </div>
                    </Link>

                    <div class="flex flex-col justify-center px-2 py-3 md:px-4">
                        <p v-if="article.created_at" class="text-[0.65rem] font-semibold uppercase tracking-[0.26em] text-stone-400">
                            {{ article.created_at }}
                        </p>
                        <h2 class="mt-3 text-2xl font-light leading-snug tracking-[-0.03em] text-stone-950 sm:text-3xl">
                            {{ article.title }}
                        </h2>
                        <p class="mt-4 text-sm leading-7 text-stone-600">
                            {{ article.excerpt }}
                        </p>
                        <Link
                            :href="article.url"
                            class="mt-6 inline-flex w-fit items-center gap-2 rounded-full border border-stone-950/15 bg-white/60 px-6 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-stone-800 transition duration-300 hover:-translate-y-0.5 hover:border-stone-950/30 hover:bg-white"
                        >
                            {{ tu('Read More') }}
                            <span aria-hidden="true">-></span>
                        </Link>
                    </div>
                </article>
            </div>

            <div v-else class="mt-14 rounded-[2rem] border border-dashed border-stone-950/15 bg-white/45 p-12 text-center backdrop-blur">
                <p class="text-xl font-light text-stone-700">
                    {{ t('New journal entries will appear here soon.') }}
                </p>
            </div>
        </section>
    </AppLayout>
</template>
