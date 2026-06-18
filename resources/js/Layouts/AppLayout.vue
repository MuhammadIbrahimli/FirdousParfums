<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import CartSidebar from '../Components/CartSidebar.vue';
import { useCart } from '../cart';

const page = usePage();
const languageOpen = ref(false);
const cart = useCart();

const i18n = computed(() => page.props.i18n ?? {});
const translations = computed(() => i18n.value.translations ?? {});
const currentLocale = computed(() => i18n.value.locale ?? 'az');
const supportedLocales = computed(() => i18n.value.supportedLocales ?? ['az', 'ru', 'en']);
const cartCount = computed(() => cart.count.value || page.props.cart?.count || 0);

const t = (key) => translations.value[key] ?? key;

const navItems = computed(() => [
    { label: t('Catalog'), href: '/#catalog' },
    { label: t('Quiz'), href: '/quiz' },
    { label: t('Discovery Set'), href: '/discovery-set' },
]);

const switchLocale = (locale) => {
    if (locale === currentLocale.value) {
        languageOpen.value = false;
        return;
    }

    const url = new URL(window.location.href);
    url.searchParams.set('locale', locale);

    router.visit(`${url.pathname}${url.search}${url.hash}`, {
        preserveScroll: true,
        preserveState: false,
    });

    languageOpen.value = false;
};
</script>

<template>
    <div class="min-h-screen overflow-hidden text-stone-950">
        <div class="pointer-events-none fixed inset-0 -z-10">
            <div class="absolute left-1/2 top-0 h-[34rem] w-[34rem] -translate-x-1/2 rounded-full bg-white/70 blur-3xl" />
            <div class="absolute right-0 top-48 h-80 w-80 rounded-full bg-amber-100/45 blur-3xl" />
            <div class="absolute bottom-0 left-0 h-96 w-96 rounded-full bg-stone-200/50 blur-3xl" />
        </div>

        <header class="fixed inset-x-0 top-0 z-50 border-b border-white/50 bg-[#faf7f0]/70 shadow-[0_18px_70px_rgba(31,27,22,0.08)] backdrop-blur-2xl">
            <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8 lg:px-10">
                <Link href="/" class="group inline-flex items-center gap-3" aria-label="Firdous Parfums">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full border border-stone-950/10 bg-white/60 text-xs font-semibold tracking-[0.28em] text-stone-950 transition duration-300 group-hover:border-stone-950/30">
                        FP
                    </span>
                    <span class="hidden text-xs font-semibold uppercase tracking-[0.34em] text-stone-950 sm:block">
                        Firdous Parfums
                    </span>
                </Link>

                <nav class="hidden items-center gap-8 md:flex" aria-label="Primary navigation">
                    <a
                        v-for="item in navItems"
                        :key="item.label"
                        :href="item.href"
                        class="text-xs font-medium uppercase tracking-[0.28em] text-stone-600 transition duration-300 hover:text-stone-950"
                    >
                        {{ item.label }}
                    </a>
                </nav>

                <div class="flex items-center gap-3">
                    <div class="relative">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-full border border-stone-950/10 bg-white/55 px-4 py-2 text-xs font-semibold uppercase tracking-[0.22em] text-stone-700 shadow-sm transition duration-300 hover:border-stone-950/20 hover:bg-white"
                            :aria-expanded="languageOpen"
                            @click="languageOpen = !languageOpen"
                        >
                            <span class="sr-only">{{ t('Language') }}</span>
                            {{ currentLocale }}
                            <span class="text-[0.6rem] text-stone-400">v</span>
                        </button>

                        <transition name="soft-fade">
                            <div
                                v-if="languageOpen"
                                class="absolute right-0 mt-3 w-36 overflow-hidden rounded-3xl border border-white/70 bg-white/85 p-2 shadow-[0_24px_60px_rgba(31,27,22,0.14)] backdrop-blur-2xl"
                            >
                                <button
                                    v-for="locale in supportedLocales"
                                    :key="locale"
                                    type="button"
                                    class="block w-full rounded-2xl px-4 py-3 text-left text-xs font-semibold uppercase tracking-[0.24em] transition duration-300"
                                    :class="locale === currentLocale ? 'bg-stone-950 text-white' : 'text-stone-600 hover:bg-stone-100 hover:text-stone-950'"
                                    @click="switchLocale(locale)"
                                >
                                    {{ locale }}
                                </button>
                            </div>
                        </transition>
                    </div>

                    <button
                        type="button"
                        class="group relative inline-flex items-center gap-2 rounded-full bg-stone-950 px-4 py-2 text-xs font-semibold uppercase tracking-[0.2em] text-white shadow-[0_18px_45px_rgba(31,27,22,0.22)] transition duration-300 hover:-translate-y-0.5 hover:bg-stone-800"
                        @click="cart.open"
                    >
                        {{ t('Cart') }}
                        <span class="absolute -right-2 -top-2 flex h-6 min-w-6 items-center justify-center rounded-full border border-white bg-amber-100 px-1.5 text-[0.65rem] font-bold text-stone-950">
                            {{ cartCount }}
                        </span>
                    </button>
                </div>
            </div>
        </header>

        <transition name="page-fade" mode="out-in" appear>
            <main :key="$page.url" class="relative pt-24">
                <slot />
            </main>
        </transition>

        <footer class="border-t border-stone-950/10 bg-stone-950 text-stone-100">
            <div class="mx-auto grid max-w-7xl gap-10 px-5 py-16 sm:px-8 md:grid-cols-3 lg:px-10">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-400">
                        {{ t('Firdous Parfums') }}
                    </p>
                    <p class="mt-5 max-w-sm text-2xl font-light leading-tight text-white">
                        Luxury minimalist perfume, blended only after the order is placed.
                    </p>
                </div>

                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-[0.28em] text-stone-400">
                        Baku / Sumgayit
                    </h2>
                    <dl class="mt-5 space-y-3 text-sm text-stone-300">
                        <div class="flex justify-between gap-6 border-b border-white/10 pb-3">
                            <dt>Weekdays</dt>
                            <dd class="text-white">06:00-10:00 / after 19:30</dd>
                        </div>
                        <div class="flex justify-between gap-6 border-b border-white/10 pb-3">
                            <dt>Weekend</dt>
                            <dd class="text-white">09:00-22:00</dd>
                        </div>
                        <div class="flex justify-between gap-6">
                            <dt>Made fresh</dt>
                            <dd class="text-white">Upon purchase</dd>
                        </div>
                    </dl>
                </div>

                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-[0.28em] text-stone-400">
                        Contact
                    </h2>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="https://instagram.com" class="rounded-full border border-white/15 px-5 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-stone-200 transition duration-300 hover:border-white hover:text-white">
                            Instagram
                        </a>
                        <a href="https://wa.me/" class="rounded-full border border-white/15 px-5 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-stone-200 transition duration-300 hover:border-white hover:text-white">
                            WhatsApp
                        </a>
                        <a href="mailto:contact@firdousparfums.com" class="rounded-full border border-white/15 px-5 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-stone-200 transition duration-300 hover:border-white hover:text-white">
                            Email
                        </a>
                    </div>
                </div>
            </div>
        </footer>

        <CartSidebar />
    </div>
</template>
