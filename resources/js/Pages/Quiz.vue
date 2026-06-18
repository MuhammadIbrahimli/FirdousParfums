<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';

const page = usePage();
const currentStepIndex = ref(0);
const selectedTagsByStep = ref({});
const results = ref([]);
const isLoading = ref(false);
const hasSubmitted = ref(false);
const errorMessage = ref('');

const translations = computed(() => page.props.i18n?.translations ?? {});
const currentLocale = computed(() => page.props.i18n?.locale ?? 'az');
const t = (key) => translations.value[key] ?? key;

const steps = [
    {
        eyebrow: '01 / Mood',
        question: 'What vibes do you prefer?',
        copy: 'Choose the emotional weather you want around you.',
        multiple: true,
        choices: [
            { label: 'Fresh', description: 'Clean air, citrus peel, cool linen.', tags: ['fresh', 'citrus', 'marine'] },
            { label: 'Sweet', description: 'Soft fruit, vanilla warmth, gentle gourmand notes.', tags: ['sweet', 'vanilla', 'fruity'] },
            { label: 'Woody', description: 'Cedar, vetiver, sandalwood, quiet depth.', tags: ['woody', 'cedar', 'vetiver'] },
            { label: 'Intense', description: 'Amber, smoke, spice, evening confidence.', tags: ['intense', 'amber', 'spicy'] },
        ],
    },
    {
        eyebrow: '02 / Texture',
        question: 'How should the scent sit on skin?',
        copy: 'This tunes projection and softness.',
        multiple: true,
        choices: [
            { label: 'Transparent', description: 'Airy and close, never heavy.', tags: ['fresh', 'musk'] },
            { label: 'Creamy', description: 'Polished, soft, gently enveloping.', tags: ['powdery', 'vanilla', 'iris'] },
            { label: 'Resinous', description: 'Warm amber trails with a slow burn.', tags: ['amber', 'resin', 'intense'] },
            { label: 'Green', description: 'Leaves, stems, herbs, morning garden.', tags: ['green', 'aromatic', 'fresh'] },
        ],
    },
    {
        eyebrow: '03 / Moment',
        question: 'Where will you wear it most?',
        copy: 'The final answer sends your tags to the recommendation engine.',
        multiple: true,
        choices: [
            { label: 'Everyday ritual', description: 'Polished enough for every morning.', tags: ['fresh', 'musk', 'citrus'] },
            { label: 'Date evening', description: 'Magnetic, warm, softly memorable.', tags: ['sweet', 'amber', 'intense'] },
            { label: 'Work signature', description: 'Elegant restraint and clean structure.', tags: ['woody', 'iris', 'aromatic'] },
            { label: 'Weekend escape', description: 'Playful fruit, flowers, salt air.', tags: ['fruity', 'floral', 'marine'] },
        ],
    },
];

const localize = (value) => {
    if (value === null || value === undefined) {
        return '';
    }

    if (typeof value === 'string') {
        return value;
    }

    return value[currentLocale.value] ?? value.az ?? Object.values(value)[0] ?? '';
};

const currentStep = computed(() => steps[currentStepIndex.value]);
const isLastStep = computed(() => currentStepIndex.value === steps.length - 1);
const progress = computed(() => `${((currentStepIndex.value + 1) / steps.length) * 100}%`);

const selectedTags = computed(() => {
    return Object.values(selectedTagsByStep.value)
        .flat()
        .map((tag) => String(tag).trim().toLowerCase())
        .filter(Boolean)
        .filter((tag, index, tags) => tags.indexOf(tag) === index);
});

const isChoiceSelected = (choice) => {
    const stepTags = selectedTagsByStep.value[currentStepIndex.value] ?? [];

    return choice.tags.every((tag) => stepTags.includes(tag));
};

const toggleChoice = (choice) => {
    const stepTags = selectedTagsByStep.value[currentStepIndex.value] ?? [];
    const selected = isChoiceSelected(choice);

    selectedTagsByStep.value = {
        ...selectedTagsByStep.value,
        [currentStepIndex.value]: selected
            ? stepTags.filter((tag) => !choice.tags.includes(tag))
            : [...new Set([...stepTags, ...choice.tags])],
    };
};

const canContinue = computed(() => (selectedTagsByStep.value[currentStepIndex.value] ?? []).length > 0);

const goBack = () => {
    if (currentStepIndex.value > 0) {
        currentStepIndex.value -= 1;
    }
};

const goNext = async () => {
    if (!canContinue.value) {
        return;
    }

    if (!isLastStep.value) {
        currentStepIndex.value += 1;
        return;
    }

    await submitQuiz();
};

const submitQuiz = async () => {
    isLoading.value = true;
    hasSubmitted.value = true;
    errorMessage.value = '';

    try {
        const response = await axios.post('/api/quiz', {
            tags: selectedTags.value,
        });

        results.value = response.data?.data ?? [];
    } catch {
        errorMessage.value = 'We could not load matches. Please try again.';
        results.value = [];
    } finally {
        isLoading.value = false;
    }
};

const resetQuiz = () => {
    currentStepIndex.value = 0;
    selectedTagsByStep.value = {};
    results.value = [];
    isLoading.value = false;
    hasSubmitted.value = false;
    errorMessage.value = '';
};

const startingPrice = (product) => {
    const prices = (product.bottle_variants ?? [])
        .map((variant) => Number.parseFloat(variant.pricing?.unit_price ?? '0'))
        .filter((price) => price > 0)
        .sort((first, second) => first - second);

    return prices.length ? `${prices[0].toFixed(2)} AZN` : null;
};
</script>

<template>
    <Head title="Find Your Perfect Scent" />

    <AppLayout>
        <section class="mx-auto max-w-7xl px-5 pb-24 pt-10 sm:px-8 lg:px-10">
            <div class="grid gap-8 lg:grid-cols-[0.82fr_1.18fr]">
                <aside class="rounded-[2.75rem] bg-stone-950 p-7 text-white shadow-[0_34px_110px_rgba(31,27,22,0.22)] sm:p-10 lg:sticky lg:top-28 lg:self-start">
                    <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-400">
                        Find Your Perfect Scent
                    </p>
                    <h1 class="mt-5 text-5xl font-light tracking-[-0.07em] sm:text-6xl">
                        A quiet quiz for a precise perfume match.
                    </h1>
                    <p class="mt-6 text-base leading-7 text-stone-300">
                        Select mood, texture, and moment. The final step asks the API for products whose tags overlap your answers.
                    </p>

                    <div class="mt-10 rounded-full bg-white/10 p-1">
                        <div class="h-2 rounded-full bg-amber-100 transition-all duration-500" :style="{ width: progress }" />
                    </div>

                    <div class="mt-8 flex flex-wrap gap-2">
                        <span
                            v-for="tag in selectedTags"
                            :key="tag"
                            class="rounded-full border border-white/15 px-3 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-stone-200"
                        >
                            {{ tag }}
                        </span>
                    </div>
                </aside>

                <div class="rounded-[2.75rem] border border-white/70 bg-white/58 p-5 shadow-[0_30px_90px_rgba(31,27,22,0.1)] backdrop-blur-2xl sm:p-8">
                    <transition name="page-fade" mode="out-in">
                        <section v-if="!hasSubmitted || isLoading" :key="currentStepIndex">
                            <div class="rounded-[2.25rem] border border-stone-950/10 bg-[#faf7f0]/75 p-6 sm:p-8">
                                <p class="text-xs font-semibold uppercase tracking-[0.32em] text-stone-500">
                                    {{ currentStep.eyebrow }}
                                </p>
                                <h2 class="mt-4 text-4xl font-light tracking-[-0.05em] text-stone-950 sm:text-5xl">
                                    {{ currentStep.question }}
                                </h2>
                                <p class="mt-4 max-w-2xl text-base leading-7 text-stone-600">
                                    {{ currentStep.copy }}
                                </p>

                                <div class="mt-8 grid gap-4 md:grid-cols-2">
                                    <button
                                        v-for="choice in currentStep.choices"
                                        :key="choice.label"
                                        type="button"
                                        class="group rounded-[1.75rem] border p-5 text-left transition duration-300 hover:-translate-y-0.5"
                                        :class="isChoiceSelected(choice) ? 'border-stone-950 bg-stone-950 text-white shadow-[0_22px_60px_rgba(31,27,22,0.22)]' : 'border-stone-950/10 bg-white/70 text-stone-800 hover:border-stone-950/25 hover:bg-white'"
                                        @click="toggleChoice(choice)"
                                    >
                                        <div class="flex items-start justify-between gap-5">
                                            <div>
                                                <p class="text-xl font-light tracking-[-0.03em]">
                                                    {{ choice.label }}
                                                </p>
                                                <p class="mt-3 text-sm leading-6 opacity-70">
                                                    {{ choice.description }}
                                                </p>
                                            </div>
                                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-current/20 text-xs">
                                                {{ isChoiceSelected(choice) ? 'OK' : '+' }}
                                            </span>
                                        </div>
                                    </button>
                                </div>

                                <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                                    <button
                                        type="button"
                                        class="rounded-full border border-stone-950/15 px-6 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-stone-600 transition duration-300 hover:border-stone-950/35 hover:text-stone-950 disabled:cursor-not-allowed disabled:opacity-35"
                                        :disabled="currentStepIndex === 0"
                                        @click="goBack"
                                    >
                                        Back
                                    </button>
                                    <button
                                        type="button"
                                        class="rounded-full bg-stone-950 px-8 py-4 text-xs font-semibold uppercase tracking-[0.24em] text-white shadow-[0_18px_45px_rgba(31,27,22,0.18)] transition duration-300 hover:-translate-y-0.5 hover:bg-stone-800 disabled:cursor-not-allowed disabled:opacity-40"
                                        :disabled="!canContinue || isLoading"
                                        @click="goNext"
                                    >
                                        {{ isLastStep ? 'Reveal Matches' : 'Next Question' }}
                                    </button>
                                </div>
                            </div>

                            <div v-if="isLoading" class="mt-6 grid gap-4 md:grid-cols-3">
                                <div
                                    v-for="index in 3"
                                    :key="index"
                                    class="h-64 animate-pulse rounded-[2rem] border border-white/70 bg-white/60 p-4"
                                >
                                    <div class="h-28 rounded-[1.4rem] bg-stone-200/80" />
                                    <div class="mt-5 h-4 w-3/4 rounded-full bg-stone-200" />
                                    <div class="mt-3 h-3 w-1/2 rounded-full bg-stone-200" />
                                </div>
                            </div>
                        </section>

                        <section v-else key="results">
                            <div class="flex flex-col justify-between gap-5 rounded-[2.25rem] bg-stone-950 p-7 text-white sm:flex-row sm:items-end">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-[0.32em] text-stone-400">
                                        Matches for You
                                    </p>
                                    <h2 class="mt-4 text-4xl font-light tracking-[-0.05em] sm:text-5xl">
                                        {{ results.length ? 'Ranked by your scent tags.' : 'No matches yet.' }}
                                    </h2>
                                </div>
                                <button
                                    type="button"
                                    class="rounded-full border border-white/15 px-6 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-stone-200 transition duration-300 hover:border-white hover:text-white"
                                    @click="resetQuiz"
                                >
                                    Retake
                                </button>
                            </div>

                            <p v-if="errorMessage" class="mt-5 rounded-[1.5rem] border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                                {{ errorMessage }}
                            </p>

                            <div v-if="results.length" class="mt-6 grid gap-5 md:grid-cols-2 xl:grid-cols-3">
                                <article
                                    v-for="product in results"
                                    :key="product.id"
                                    class="group overflow-hidden rounded-[2rem] border border-white/70 bg-white/70 p-3 shadow-[0_22px_80px_rgba(31,27,22,0.08)] transition duration-500 hover:-translate-y-1 hover:bg-white"
                                >
                                    <div class="relative aspect-[4/5] overflow-hidden rounded-[1.5rem] bg-stone-100">
                                        <img
                                            v-if="product.default_image_url"
                                            :src="product.default_image_url"
                                            :alt="localize(product.title)"
                                            class="h-full w-full object-cover transition duration-700 group-hover:scale-105"
                                            loading="lazy"
                                        >
                                        <div v-else class="flex h-full items-center justify-center bg-gradient-to-br from-white via-amber-50 to-stone-200">
                                            <div class="h-40 w-24 rounded-t-full rounded-b-[2rem] border border-stone-950/10 bg-white/55 shadow-inner" />
                                        </div>
                                        <div class="absolute left-4 top-4 rounded-full bg-stone-950/90 px-4 py-2 text-xs font-semibold uppercase tracking-[0.18em] text-white">
                                            {{ product.match_count }} matches
                                        </div>
                                    </div>

                                    <div class="p-5">
                                        <h3 class="text-2xl font-light tracking-[-0.03em] text-stone-950">
                                            {{ localize(product.title) }}
                                        </h3>
                                        <div class="mt-4 flex flex-wrap gap-2">
                                            <span
                                                v-for="tag in product.matching_tags"
                                                :key="`${product.id}-${tag}`"
                                                class="rounded-full bg-stone-100 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.16em] text-stone-600"
                                            >
                                                {{ tag }}
                                            </span>
                                        </div>
                                        <div class="mt-5 flex items-center justify-between gap-4">
                                            <p class="text-sm font-semibold text-stone-600">
                                                {{ startingPrice(product) ? `From ${startingPrice(product)}` : 'Configure for price' }}
                                            </p>
                                            <Link
                                                :href="`/catalog/${product.slug}`"
                                                class="text-xs font-semibold uppercase tracking-[0.2em] text-stone-950"
                                            >
                                                Configure ->
                                            </Link>
                                        </div>
                                    </div>
                                </article>
                            </div>

                            <div v-else-if="!errorMessage" class="mt-6 rounded-[2rem] border border-dashed border-stone-950/15 bg-white/55 p-10 text-center">
                                <p class="text-2xl font-light text-stone-800">
                                    Try one more combination with broader fresh, woody, or amber tags.
                                </p>
                            </div>
                        </section>
                    </transition>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
