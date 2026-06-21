<script setup>
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import NoteBadge from './NoteBadge.vue';
import { useI18n } from '../useI18n';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
});

const { t, tu, upper, localize } = useI18n();

const noteTypes = computed(() => [
    { key: 'top', label: tu('Top') },
    { key: 'heart', label: tu('Heart') },
    { key: 'base', label: tu('Base') },
]);

const formatPrice = (price) => {
    if (!price) {
        return null;
    }

    return `${Number(price).toFixed(2)} AZN`;
};

const price10ml = computed(() => formatPrice(props.product.price_10ml));
</script>

<template>
    <Link
        :href="`/catalog/${product.slug}`"
        class="group flex h-full flex-col overflow-hidden rounded-[2rem] border border-white/70 bg-white/60 p-3 shadow-[0_22px_80px_rgba(31,27,22,0.08)] backdrop-blur-xl transition duration-500 hover:-translate-y-1 hover:bg-white/85 hover:shadow-[0_32px_100px_rgba(31,27,22,0.14)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-stone-950/30"
    >
        <div class="relative aspect-[4/5] overflow-hidden rounded-[1.5rem] bg-stone-100">
            <img
                v-if="product.image"
                :src="product.image"
                :alt="localize(product.title)"
                class="h-full w-full object-cover transition duration-700 group-hover:scale-105"
                loading="lazy"
            >
            <div v-else class="flex h-full items-center justify-center bg-gradient-to-br from-white via-amber-50 to-stone-200">
                <div class="h-44 w-24 rounded-t-full rounded-b-[2rem] border border-stone-950/10 bg-white/55 shadow-inner" />
            </div>
            <div v-if="price10ml" class="absolute right-4 top-4 rounded-full bg-stone-950/90 px-4 py-2 text-xs font-semibold uppercase tracking-[0.16em] text-white backdrop-blur">
                10 ml · {{ price10ml }}
            </div>
        </div>

        <div class="flex flex-1 flex-col p-5">
            <p v-if="product.brand" class="text-[0.65rem] font-semibold uppercase tracking-[0.26em] text-stone-400">
                {{ upper(product.brand) }}
            </p>
            <h3 class="mt-1 text-2xl font-light tracking-[-0.03em] text-stone-950">
                {{ localize(product.title) }}
            </h3>
            <p class="mt-3 line-clamp-2 text-sm leading-6 text-stone-600">
                {{ localize(product.description) }}
            </p>

            <div class="mt-5">
                <template v-for="(type, index) in noteTypes" :key="type.key">
                    <div v-if="index > 0" class="py-3" aria-hidden="true">
                        <span class="block h-px w-24 bg-gradient-to-r from-stone-950/30 via-stone-950/15 to-transparent" />
                    </div>
                    <div class="flex items-start gap-3">
                        <span class="w-14 shrink-0 pt-1 text-[0.65rem] font-semibold uppercase tracking-[0.22em] text-stone-400">
                            {{ type.label }}
                        </span>
                        <div class="flex flex-wrap gap-2">
                            <NoteBadge
                                v-for="note in product.notes?.[type.key] ?? []"
                                :key="`${type.key}-${note.slug ?? note.name ?? note}`"
                                :note="note"
                                size="sm"
                            />
                        </div>
                    </div>
                </template>
            </div>

            <span
                class="pointer-events-none mt-6 inline-flex w-full items-center justify-center rounded-full border border-stone-950/15 bg-stone-950 px-5 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-white transition duration-300 group-hover:bg-stone-800"
            >
                {{ tu('Configure Scent') }}
            </span>
        </div>
    </Link>
</template>
