<script setup>
import { router } from '@inertiajs/vue3';
import axios from 'axios';
import { onBeforeUnmount, ref, watch } from 'vue';
import { useI18n } from '../useI18n';
import NoteBadge from './NoteBadge.vue';

const props = defineProps({
    variant: {
        type: String,
        default: 'compact',
    },
    action: {
        type: String,
        default: 'navigate',
    },
    placeholder: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['select']);

const { t, localize, currentLocale, tu, upper } = useI18n();

const query = ref('');
const results = ref([]);
const isOpen = ref(false);
const isLoading = ref(false);
const searchError = ref('');
const rootRef = ref(null);

let debounceTimer = null;
let blurTimer = null;
let requestId = 0;

const resolvedPlaceholder = () => props.placeholder || t('Search fragrance (e.g. Sauvage, Baccarat)...');

const inputClasses = () => {
    if (props.variant === 'hero') {
        return 'w-full rounded-full border border-stone-950/10 bg-white/80 py-5 pl-14 pr-6 text-base font-light text-stone-950 shadow-[0_24px_80px_rgba(31,27,22,0.12)] backdrop-blur-xl transition duration-300 placeholder:text-stone-400 focus:border-stone-950/25 focus:bg-white focus:outline-none sm:text-lg';
    }

    return 'w-full rounded-full border border-stone-950/10 bg-white/75 py-4 pl-12 pr-5 text-sm font-light text-stone-950 shadow-[0_18px_60px_rgba(31,27,22,0.08)] backdrop-blur-xl transition duration-300 placeholder:text-stone-400 focus:border-stone-950/25 focus:bg-white focus:outline-none';
};

const iconClasses = () => (props.variant === 'hero' ? 'left-6 h-5 w-5' : 'left-4 h-4 w-4');

const clearSearch = () => {
    query.value = '';
    results.value = [];
    isOpen.value = false;
    searchError.value = '';
};

const closeDropdown = () => {
    isOpen.value = false;
};

const handleBlur = () => {
    blurTimer = window.setTimeout(() => {
        closeDropdown();
    }, 160);
};

const handleFocus = () => {
    if (blurTimer) {
        window.clearTimeout(blurTimer);
        blurTimer = null;
    }

    if (results.value.length > 0) {
        isOpen.value = true;
    }
};

const runSearch = async (value) => {
    const trimmed = value.trim();

    if (trimmed.length < 2) {
        results.value = [];
        isOpen.value = false;
        isLoading.value = false;
        searchError.value = '';

        return;
    }

    const currentRequest = ++requestId;
    isLoading.value = true;
    searchError.value = '';

    try {
        const response = await axios.get('/api/search', {
            params: {
                query: trimmed,
                locale: currentLocale.value,
            },
        });

        if (currentRequest !== requestId) {
            return;
        }

        results.value = response.data?.data ?? [];
        isOpen.value = results.value.length > 0;
    } catch {
        if (currentRequest !== requestId) {
            return;
        }

        results.value = [];
        isOpen.value = false;
        searchError.value = t('We could not load matches. Please try again.');
    } finally {
        if (currentRequest === requestId) {
            isLoading.value = false;
        }
    }
};

const handleSelect = (product) => {
    if (props.action === 'select') {
        emit('select', product);
        clearSearch();

        return;
    }

    router.visit(`/catalog/${product.slug}`);
    clearSearch();
};

watch(query, (value) => {
    if (debounceTimer) {
        window.clearTimeout(debounceTimer);
    }

    debounceTimer = window.setTimeout(() => {
        runSearch(value);
    }, 320);
});

onBeforeUnmount(() => {
    if (debounceTimer) {
        window.clearTimeout(debounceTimer);
    }

    if (blurTimer) {
        window.clearTimeout(blurTimer);
    }
});
</script>

<template>
    <div ref="rootRef" class="relative">
        <label class="relative block">
            <span class="sr-only">{{ resolvedPlaceholder() }}</span>
            <svg
                class="pointer-events-none absolute top-1/2 -translate-y-1/2 text-stone-400"
                :class="iconClasses()"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.5"
                aria-hidden="true"
            >
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15Z" />
            </svg>
            <input
                v-model="query"
                type="search"
                autocomplete="off"
                :placeholder="resolvedPlaceholder()"
                :class="inputClasses()"
                @focus="handleFocus"
                @blur="handleBlur"
            >
        </label>

        <div
            v-if="isLoading && query.trim().length >= 2"
            class="pointer-events-none absolute right-5 top-1/2 -translate-y-1/2 text-xs font-semibold uppercase tracking-[0.2em] text-stone-400"
        >
            {{ tu('Searching...') }}
        </div>

        <transition name="soft-fade">
            <div
                v-if="isOpen && results.length"
                class="absolute left-0 right-0 top-[calc(100%+0.75rem)] z-30 overflow-hidden rounded-[1.75rem] border border-white/80 bg-white/95 shadow-[0_28px_90px_rgba(31,27,22,0.14)] backdrop-blur-2xl"
            >
                <ul class="max-h-80 overflow-y-auto py-2">
                    <li v-for="product in results" :key="product.id">
                        <button
                            type="button"
                            class="flex w-full items-center gap-4 px-4 py-3 text-left transition duration-300 hover:bg-stone-50"
                            @mousedown.prevent="handleSelect(product)"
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
            v-else-if="query.trim().length >= 2 && !isLoading && !results.length && !isOpen"
            class="mt-3 text-sm text-stone-500"
        >
            {{ t('No fragrances found.') }}
        </p>
    </div>
</template>
