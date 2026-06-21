<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../../Layouts/AppLayout.vue';
import { useI18n } from '../../useI18n';

defineProps({
    article: {
        type: Object,
        required: true,
    },
});

const { t, tu } = useI18n();
</script>

<template>
    <Head :title="article.title" />

    <AppLayout>
        <article class="mx-auto max-w-3xl px-5 pb-24 pt-10 sm:px-8">
            <Link href="/articles" class="inline-flex items-center gap-2 text-xs font-semibold uppercase tracking-[0.24em] text-stone-500 transition duration-300 hover:text-stone-950">
                <span aria-hidden="true"><-</span>
                {{ tu('Journal') }}
            </Link>

            <header class="mt-8">
                <p v-if="article.created_at" class="text-[0.65rem] font-semibold uppercase tracking-[0.28em] text-stone-400">
                    {{ article.created_at }}
                </p>
                <h1 class="mt-4 text-4xl font-light leading-[1.12] tracking-[-0.05em] text-stone-950 sm:text-5xl">
                    {{ article.title }}
                </h1>
            </header>

            <div v-if="article.image" class="mt-10 overflow-hidden rounded-[2rem] border border-white/70 bg-stone-100 shadow-[0_28px_90px_rgba(31,27,22,0.12)]">
                <img :src="article.image" :alt="article.title" class="h-full w-full object-cover">
            </div>

            <div class="article-body mt-10 text-lg font-light text-stone-700">
                {{ article.content }}
            </div>

            <div class="mt-14 border-t border-stone-950/10 pt-10">
                <Link
                    href="/catalog"
                    class="inline-flex items-center justify-center rounded-full bg-stone-950 px-8 py-4 text-xs font-semibold uppercase tracking-[0.24em] text-white transition duration-300 hover:-translate-y-0.5 hover:bg-stone-800"
                >
                    {{ tu('Explore the Catalog') }}
                </Link>
            </div>
        </article>
    </AppLayout>
</template>
