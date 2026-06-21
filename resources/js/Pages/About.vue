<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import { useI18n } from '../useI18n';

const { t, tu } = useI18n();

const pillars = computed(() => [
    {
        eyebrow: t('Craft'),
        title: t('Composed by hand'),
        copy: t('Each formula is measured drop by drop and blended only after your order, never rushed and never stockpiled.'),
    },
    {
        eyebrow: t('Devotion'),
        title: t('Patience as a value'),
        copy: t('We treat perfume as a slow craft. The wait is part of the gift — a scent prepared expressly for the person who will wear it.'),
    },
    {
        eyebrow: t('Purity'),
        title: t('Pure oils, nothing hidden'),
        copy: t('Concentrated oil-based compositions, free of unnecessary fillers, that unfold gently and stay close to the skin.'),
    },
]);
</script>

<template>
    <Head :title="t('About Us')" />

    <AppLayout>
        <section class="mx-auto max-w-4xl px-5 pb-16 pt-10 text-center sm:px-8">
            <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-500">
                {{ tu('About Firdous Parfums') }}
            </p>
            <h1 class="mt-6 text-4xl font-light leading-[1.1] tracking-[-0.05em] text-stone-950 sm:text-6xl">
                {{ t('A house built on craft, devotion, and purity.') }}
            </h1>
            <p class="mx-auto mt-8 max-w-2xl text-lg font-light leading-8 text-stone-600 sm:text-xl">
                {{ t('Firdous Parfums was born from a simple conviction: that a beautiful scent should be made with intention, from pure materials, for one person at a time.') }}
            </p>
        </section>

        <section class="mx-auto max-w-3xl px-5 pb-16 sm:px-8">
            <div class="space-y-7 text-lg font-light leading-8 text-stone-700">
                <p>{{ t('We do not keep finished perfume waiting on a shelf. When you choose a composition, a volume, and a bottle, only then do we begin — weighing the oils, letting them settle, and finishing each piece by hand.') }}</p>
                <p>{{ t('This is the older way of perfumery, closer to the tradition of attar than to industrial production. For centuries, pure oils have been quietly treasured — carried in small vessels, offered as gifts, and worn close to the body as a mark of refinement and care.') }}</p>
                <p>{{ t('In that tradition there is also a gentle reverence: the belief that cleanliness of body and spirit is beautiful, and that a pure, alcohol-free oil is a fitting and respectful adornment. We honor this heritage softly, without ceremony, simply by keeping our materials pure and our craft honest.') }}</p>
                <p>{{ t('All our fragrances are composed from Deluxe oils of the highest quality, produced at the MG International Fragrance Company factory. This is our foundation today — and if the need arises in the future, we may add other trusted manufacturers as well.') }}</p>
                <p>{{ t('Every Firdous bottle is meant to be intimate — a scent that belongs to your skin, your moment, and no one else.') }}</p>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-5 pb-20 sm:px-8 lg:px-10">
            <div class="grid gap-5 md:grid-cols-3">
                <div
                    v-for="pillar in pillars"
                    :key="pillar.eyebrow"
                    class="rounded-[2rem] border border-white/70 bg-white/60 p-8 shadow-[0_22px_80px_rgba(31,27,22,0.08)] backdrop-blur-xl"
                >
                    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-400">{{ pillar.eyebrow }}</p>
                    <h2 class="mt-6 text-2xl font-light tracking-[-0.02em] text-stone-950">{{ pillar.title }}</h2>
                    <p class="mt-4 text-sm leading-7 text-stone-600">{{ pillar.copy }}</p>
                </div>
            </div>
        </section>

        <section class="mx-auto max-w-7xl px-5 pb-24 sm:px-8 lg:px-10">
            <div class="rounded-[2.5rem] bg-stone-950 p-10 text-center text-white shadow-[0_35px_100px_rgba(31,27,22,0.18)] sm:p-16">
                <h2 class="mx-auto max-w-2xl text-3xl font-light tracking-[-0.04em] sm:text-5xl">
                    {{ t('Find the scent made for your moment.') }}
                </h2>
                <div class="mt-10 flex flex-col items-center justify-center gap-4 sm:flex-row">
                    <Link href="/catalog" class="inline-flex items-center justify-center rounded-full bg-white px-8 py-4 text-xs font-semibold uppercase tracking-[0.24em] text-stone-950 transition duration-300 hover:-translate-y-0.5 hover:bg-stone-100">
                        {{ tu('Catalog') }}
                    </Link>
                    <Link href="/quiz" class="inline-flex items-center justify-center rounded-full border border-white/25 px-8 py-4 text-xs font-semibold uppercase tracking-[0.24em] text-white transition duration-300 hover:-translate-y-0.5 hover:border-white/60">
                        {{ tu('Find Your Scent') }}
                    </Link>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
