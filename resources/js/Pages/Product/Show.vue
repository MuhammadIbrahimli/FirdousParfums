<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { useCart } from '../../cart';
import NoteBadge from '../../Components/NoteBadge.vue';
import AppLayout from '../../Layouts/AppLayout.vue';
import { useI18n } from '../../useI18n';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
});

const cart = useCart();
const selectedDesignId = ref(props.product.bottle_designs?.[0]?.id ?? null);
const selectedVariantId = ref(null);
const selectedGalleryUrl = ref(null);
const displayedPrice = ref(0);
const cartNotice = ref('');
const waitlistRequestedVariantId = ref(null);

const { t, localize, tu, upper } = useI18n();

const designs = computed(() => props.product.bottle_designs ?? []);

const selectedDesign = computed(() => designs.value.find((design) => design.id === selectedDesignId.value) ?? designs.value[0] ?? null);

const variantsForDesign = computed(() => {
    return [...(selectedDesign.value?.variants ?? [])].sort((first, second) => first.volume_ml - second.volume_ml);
});

watch(
    variantsForDesign,
    (variants) => {
        if (variants.some((variant) => variant.id === selectedVariantId.value)) {
            return;
        }

        selectedVariantId.value = variants.find((variant) => variant.stock > 0)?.id ?? variants[0]?.id ?? null;
        waitlistRequestedVariantId.value = null;
    },
    { immediate: true },
);

const selectedVariant = computed(() => variantsForDesign.value.find((variant) => variant.id === selectedVariantId.value) ?? null);

const imageMatrix = computed(() => props.product.product_images ?? {});
const gallery = computed(() => props.product.gallery ?? []);

const designImage = computed(() => {
    const designId = selectedDesign.value?.id;

    return imageMatrix.value[designId] ?? props.product.default_image_url ?? gallery.value[0]?.url ?? null;
});

const selectedImage = computed(() => selectedGalleryUrl.value ?? designImage.value);

const selectDesign = (design) => {
    selectedDesignId.value = design.id;
    selectedGalleryUrl.value = null;
    cartNotice.value = '';
};

const selectGalleryPhoto = (photo) => {
    selectedGalleryUrl.value = photo.url;
};

const notes = computed(() => props.product.notes ?? { top: [], heart: [], base: [] });

const noteGroups = computed(() => [
    { key: 'top', label: tu('Top'), items: notes.value.top ?? [] },
    { key: 'heart', label: tu('Heart'), items: notes.value.heart ?? [] },
    { key: 'base', label: tu('Base'), items: notes.value.base ?? [] },
]);

const parseMoney = (amount) => Number.parseFloat(String(amount ?? '0').replace(',', '.')) || 0;

const livePrice = computed(() => {
    if (!selectedVariant.value) {
        return 0;
    }

    return Number(selectedVariant.value.volume_ml) * parseMoney(props.product.oil_price_per_ml);
});

watch(
    livePrice,
    (next, previous = displayedPrice.value) => {
        if (typeof window === 'undefined') {
            displayedPrice.value = next;
            return;
        }

        const start = Number(previous) || 0;
        const end = Number(next) || 0;
        const startedAt = window.performance.now();
        const duration = 520;

        const tick = (now) => {
            const progress = Math.min((now - startedAt) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);

            displayedPrice.value = start + ((end - start) * eased);

            if (progress < 1) {
                window.requestAnimationFrame(tick);
            }
        };

        window.requestAnimationFrame(tick);
    },
    { immediate: true },
);

const formattedPrice = computed(() => `${displayedPrice.value.toFixed(2)} AZN`);
const isSelectedVariantInStock = computed(() => (selectedVariant.value?.stock ?? 0) > 0);
const oilComponent = computed(() => {
    if (!selectedVariant.value) {
        return '0.00';
    }

    return (Number(selectedVariant.value.volume_ml) * parseMoney(props.product.oil_price_per_ml)).toFixed(2);
});

const addConfiguredPerfume = () => {
    if (!selectedVariant.value || !isSelectedVariantInStock.value) {
        return;
    }

    cart.addItem({
        type: 'perfume',
        product_id: props.product.id,
        product_slug: props.product.slug,
        product_title: props.product.title,
        bottle_design_id: selectedDesign.value.id,
        bottle_design_name: selectedDesign.value.name,
        bottle_variant_id: selectedVariant.value.id,
        volume_ml: selectedVariant.value.volume_ml,
        quantity: 1,
        displayed_unit_price: livePrice.value.toFixed(2),
        currency: 'AZN',
    });

    cartNotice.value = t('Added to cart');
};

const requestStock = () => {
    if (!selectedVariant.value) {
        return;
    }

    waitlistRequestedVariantId.value = selectedVariant.value.id;
};
</script>

<template>
    <Head :title="localize(product.title)" />

    <AppLayout>
        <section class="mx-auto grid max-w-7xl gap-10 px-5 pb-24 pt-10 sm:px-8 lg:grid-cols-[1.02fr_0.98fr] lg:px-10">
            <aside class="lg:sticky lg:top-28 lg:self-start">
                <div class="relative overflow-hidden rounded-[2.75rem] border border-white/70 bg-white/45 p-4 shadow-[0_34px_110px_rgba(31,27,22,0.14)] backdrop-blur-2xl sm:p-6">
                    <div class="absolute inset-0 bg-[radial-gradient(circle_at_48%_8%,rgba(255,255,255,0.9),transparent_34%),linear-gradient(145deg,rgba(214,211,209,0.28),rgba(251,191,36,0.12))]" />
                    <div class="relative aspect-[4/5] overflow-hidden rounded-[2.25rem] bg-[#f4eee3]">
                        <transition name="product-image-fade" mode="out-in">
                            <img
                                v-if="selectedImage"
                                :key="selectedImage"
                                :src="selectedImage"
                                :alt="`${localize(product.title)} ${localize(selectedDesign?.name)}`"
                                class="h-full w-full object-cover"
                            >
                            <div v-else :key="`bottle-${selectedDesignId}`" class="flex h-full items-center justify-center">
                                <div class="relative h-80 w-36 rounded-t-[5rem] rounded-b-[2.4rem] border border-stone-950/10 bg-gradient-to-b from-white via-amber-50 to-stone-200 shadow-[inset_0_1px_24px_rgba(255,255,255,0.9),0_36px_80px_rgba(31,27,22,0.16)]">
                                    <div class="absolute left-1/2 top-10 h-36 w-16 -translate-x-1/2 rounded-full bg-white/55 blur-xl" />
                                    <div class="absolute left-1/2 top-[-4rem] h-20 w-14 -translate-x-1/2 rounded-t-3xl border border-stone-950/15 bg-stone-900" />
                                </div>
                            </div>
                        </transition>

                        <div class="absolute left-6 top-6 rounded-full border border-white/70 bg-white/70 px-4 py-2 text-xs font-semibold uppercase tracking-[0.24em] text-stone-600 backdrop-blur">
                            {{ upper(localize(selectedDesign?.name) || tu('Firdous Parfums')) }}
                        </div>
                    </div>

                    <div
                        v-if="gallery.length > 1"
                        class="relative mt-4 grid grid-cols-5 gap-2 sm:gap-3"
                    >
                        <button
                            v-for="photo in gallery"
                            :key="photo.id"
                            type="button"
                            class="group relative aspect-square overflow-hidden rounded-2xl border transition duration-300"
                            :class="selectedImage === photo.url ? 'border-stone-950 ring-2 ring-stone-950/20' : 'border-stone-950/10 hover:border-stone-950/30'"
                            @click="selectGalleryPhoto(photo)"
                        >
                            <img
                                v-if="photo.url"
                                :src="photo.url"
                                :alt="localize(product.title)"
                                class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                            >
                        </button>
                    </div>
                </div>
            </aside>

            <article class="rounded-[2.75rem] border border-white/70 bg-white/58 p-6 shadow-[0_30px_90px_rgba(31,27,22,0.1)] backdrop-blur-2xl sm:p-9">
                <Link href="/#catalog" class="text-xs font-semibold uppercase tracking-[0.28em] text-stone-500 transition duration-300 hover:text-stone-950">
                    <- {{ tu('Catalog') }}
                </Link>

                <div class="mt-10">
                    <p class="text-xs font-semibold uppercase tracking-[0.34em] text-amber-700/70">
                        {{ tu('Made-to-order oil parfum') }}
                    </p>
                    <h1 class="mt-4 text-5xl font-light tracking-[-0.07em] text-stone-950 sm:text-7xl">
                        {{ localize(product.title) }}
                    </h1>
                    <p class="mt-6 text-lg font-light leading-8 text-stone-600">
                        {{ localize(product.description) }}
                    </p>
                </div>

                <section class="mt-10 rounded-[2rem] border border-stone-950/10 bg-[#faf7f0]/75 p-5">
                    <div class="mb-5 flex items-center justify-between gap-4">
                        <h2 class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-500">
                            {{ tu('Perfume pyramid') }}
                        </h2>
                        <span class="h-px flex-1 bg-stone-950/10" />
                    </div>

                    <div class="grid gap-4">
                        <div
                            v-for="group in noteGroups"
                            :key="group.key"
                            class="grid gap-3 rounded-[1.5rem] border border-white/70 bg-white/60 p-4 sm:grid-cols-[5rem_1fr]"
                        >
                            <p class="text-xs font-semibold uppercase tracking-[0.26em] text-stone-400">
                                {{ group.label }}
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <NoteBadge
                                    v-for="note in group.items"
                                    :key="`${group.key}-${note.id ?? note.slug ?? note.name ?? note}`"
                                    :note="note"
                                />
                            </div>
                        </div>
                    </div>
                </section>

                <section class="mt-9">
                    <div class="flex items-end justify-between gap-6">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-500">
                                {{ tu('Bottle design') }}
                            </p>
                            <h2 class="mt-2 text-2xl font-light tracking-[-0.04em] text-stone-950">
                                {{ t('Choose the silhouette.') }}
                            </h2>
                        </div>
                    </div>

                    <div class="mt-5 grid gap-3 sm:grid-cols-2">
                        <button
                            v-for="design in designs"
                            :key="design.id"
                            type="button"
                            class="group rounded-[1.6rem] border p-4 text-left transition duration-300 hover:-translate-y-0.5"
                            :class="selectedDesignId === design.id ? 'border-stone-950 bg-stone-950 text-white shadow-[0_22px_60px_rgba(31,27,22,0.24)]' : 'border-stone-950/10 bg-white/70 text-stone-800 hover:border-stone-950/25 hover:bg-white'"
                            @click="selectDesign(design)"
                        >
                            <div class="flex items-center gap-4">
                                <div class="flex h-16 w-12 items-end justify-center rounded-2xl border border-current/15 bg-current/5">
                                    <span class="mb-3 h-8 w-5 rounded-t-full rounded-b-lg bg-current/25" />
                                </div>
                                <div>
                                    <p class="text-sm font-semibold uppercase tracking-[0.2em]">
                                        {{ upper(localize(design.name)) }}
                                    </p>
                                    <p class="mt-2 line-clamp-2 text-sm leading-5 opacity-70">
                                        {{ localize(design.description) || `${design.variants?.length ?? 0} ${t('volumes')}` }}
                                    </p>
                                </div>
                            </div>
                        </button>
                    </div>
                </section>

                <section class="mt-9">
                    <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-500">
                        {{ tu('Volume') }}
                    </p>

                    <div class="mt-5 grid gap-3 sm:grid-cols-3">
                        <label
                            v-for="variant in variantsForDesign"
                            :key="variant.id"
                            class="relative cursor-pointer overflow-hidden rounded-[1.45rem] border p-4 transition duration-300"
                            :class="[
                                selectedVariantId === variant.id ? 'border-stone-950 bg-white shadow-[0_18px_48px_rgba(31,27,22,0.12)]' : 'border-stone-950/10 bg-white/50 hover:border-stone-950/25',
                                variant.stock === 0 ? 'opacity-55' : 'hover:-translate-y-0.5',
                            ]"
                        >
                            <input
                                v-model="selectedVariantId"
                                class="sr-only"
                                type="radio"
                                name="volume"
                                :value="variant.id"
                            >
                            <span class="block text-3xl font-light tracking-[-0.05em] text-stone-950">
                                {{ variant.volume_ml }} ml
                            </span>
                            <span class="mt-3 block text-xs font-semibold uppercase tracking-[0.22em]" :class="variant.stock > 0 ? 'text-emerald-700' : 'text-stone-500'">
                                {{ variant.stock > 0 ? `${variant.stock} ${tu('in stock')}` : tu('Out of stock') }}
                            </span>
                        </label>
                    </div>
                </section>

                <section class="mt-10 rounded-[2rem] bg-stone-950 p-6 text-white shadow-[0_26px_80px_rgba(31,27,22,0.2)]">
                    <div class="flex flex-col justify-between gap-6 sm:flex-row sm:items-end">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-400">
                                {{ tu('Live price') }}
                            </p>
                            <p class="mt-3 text-5xl font-light tracking-[-0.06em]">
                                {{ formattedPrice }}
                            </p>
                            <p class="mt-3 text-sm text-stone-400">
                                {{ selectedVariant?.volume_ml ?? 0 }} ml x {{ product.oil_price_per_ml }} AZN
                            </p>
                        </div>
                        <dl class="grid min-w-52 gap-2 text-sm">
                            <div class="flex justify-between gap-5">
                                <dt class="text-stone-400">{{ t('Oil') }}</dt>
                                <dd>{{ oilComponent }} AZN</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="mt-6">
                        <button
                            v-if="isSelectedVariantInStock"
                            type="button"
                            class="inline-flex w-full items-center justify-center rounded-full bg-white px-7 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-stone-950 transition duration-300 hover:-translate-y-0.5 hover:bg-amber-50"
                            @click="addConfiguredPerfume"
                        >
                            {{ tu('Add to Cart') }}
                        </button>
                        <button
                            v-else
                            type="button"
                            class="inline-flex w-full items-center justify-center rounded-full border border-white/20 px-7 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-white transition duration-300 hover:-translate-y-0.5 hover:border-white"
                            @click="requestStock"
                        >
                            {{ waitlistRequestedVariantId === selectedVariant?.id ? tu('Request received') : tu('Notify Me / Request Stock') }}
                        </button>
                    </div>

                    <transition name="soft-fade">
                        <p v-if="cartNotice" class="mt-4 rounded-full bg-white/10 px-4 py-3 text-center text-sm text-stone-200">
                            {{ cartNotice }}
                        </p>
                    </transition>
                </section>
            </article>
        </section>
    </AppLayout>
</template>

<style scoped>
.product-image-fade-enter-active,
.product-image-fade-leave-active {
    transition: opacity 420ms ease, transform 420ms ease, filter 420ms ease;
}

.product-image-fade-enter-from,
.product-image-fade-leave-to {
    opacity: 0;
    filter: blur(12px);
    transform: scale(1.015);
}
</style>
