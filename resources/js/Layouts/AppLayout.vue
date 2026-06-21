<script setup>
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import CartSidebar from '../Components/CartSidebar.vue';
import { useCart } from '../cart';
import { useI18n } from '../useI18n';

const page = usePage();
const logoSrc = computed(() => page.props.brand?.logo ?? '/images/logo.jpg');
const logoFailed = ref(false);
const languageOpen = ref(false);
const mobileMenuOpen = ref(false);
const cart = useCart();
const { t, currentLocale, tu, upper } = useI18n();

const supportedLocales = computed(() => page.props.i18n?.supportedLocales ?? ['az', 'ru', 'en']);
const cartCount = computed(() => cart.count.value || page.props.cart?.count || 0);
const contact = computed(() => page.props.contact ?? {});
const whatsappUrl = computed(() => `https://wa.me/${contact.value.whatsappNumber ?? '994559514715'}`);
const telegramUrl = computed(() => `https://t.me/${contact.value.telegramUsername ?? 'FirdausParfums_bot'}`);

const navItems = computed(() => [
    { label: tu('Home'), href: '/' },
    { label: tu('Catalog'), href: '/catalog' },
    { label: tu('About Us'), href: '/about' },
    { label: tu('Articles'), href: '/articles' },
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

const closeMobileMenu = () => {
    mobileMenuOpen.value = false;
};

const toggleMobileMenu = () => {
    mobileMenuOpen.value = !mobileMenuOpen.value;

    if (mobileMenuOpen.value) {
        languageOpen.value = false;
    }
};

const openCart = () => {
    closeMobileMenu();
    cart.open();
};

const onKeydown = (event) => {
    if (event.key === 'Escape' && mobileMenuOpen.value) {
        closeMobileMenu();
    }
};

watch(mobileMenuOpen, (open) => {
    document.body.style.overflow = open ? 'hidden' : '';
});

onMounted(() => window.addEventListener('keydown', onKeydown));

onBeforeUnmount(() => {
    document.body.style.overflow = '';
    window.removeEventListener('keydown', onKeydown);
});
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
                    <img
                        v-if="!logoFailed"
                        :src="logoSrc"
                        :alt="t('Firdous Parfums')"
                        class="h-9 w-auto max-w-[7rem] rounded-md object-contain transition duration-300 group-hover:opacity-90"
                        @error="logoFailed = true"
                    >
                    <span
                        v-else
                        class="flex h-9 w-9 items-center justify-center rounded-full border border-stone-950/10 bg-white/60 text-xs font-semibold tracking-[0.28em] text-stone-950 transition duration-300 group-hover:border-stone-950/30"
                    >
                        FP
                    </span>
                    <span class="hidden text-xs font-semibold uppercase tracking-[0.34em] text-stone-950 sm:block">
                        {{ tu('Firdous Parfums') }}
                    </span>
                </Link>

                <nav class="hidden items-center gap-8 md:flex" aria-label="Primary navigation">
                    <Link
                        v-for="item in navItems"
                        :key="item.label"
                        :href="item.href"
                        class="text-xs font-medium uppercase tracking-[0.28em] text-stone-600 transition duration-300 hover:text-stone-950"
                    >
                        {{ upper(item.label) }}
                    </Link>
                </nav>

                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-stone-950/10 bg-white/55 text-stone-700 shadow-sm transition duration-300 hover:border-stone-950/20 hover:bg-white md:hidden"
                        :aria-expanded="mobileMenuOpen"
                        :aria-label="t('Open menu')"
                        @click="toggleMobileMenu"
                    >
                        <span class="sr-only">{{ tu('Menu') }}</span>
                        <svg
                            v-if="!mobileMenuOpen"
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            class="h-5 w-5"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                        <svg
                            v-else
                            xmlns="http://www.w3.org/2000/svg"
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.5"
                            class="h-5 w-5"
                            aria-hidden="true"
                        >
                            <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                        </svg>
                    </button>

                    <div class="relative">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-full border border-stone-950/10 bg-white/55 px-4 py-2 text-xs font-semibold uppercase tracking-[0.22em] text-stone-700 shadow-sm transition duration-300 hover:border-stone-950/20 hover:bg-white"
                            :aria-expanded="languageOpen"
                            @click="languageOpen = !languageOpen"
                        >
                            <span class="sr-only">{{ tu('Language') }}</span>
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
                        @click="openCart"
                    >
                        {{ tu('Cart') }}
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
                        {{ tu('Firdous Parfums') }}
                    </p>
                    <p class="mt-5 max-w-sm text-2xl font-light leading-tight text-white">
                        {{ t('Luxury minimalist perfume, blended only after the order is placed.') }}
                    </p>
                </div>

                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-[0.28em] text-stone-400">
                        {{ tu('Baku / Sumgayit') }}
                    </h2>
                    <dl class="mt-5 space-y-3 text-sm text-stone-300">
                        <div class="flex justify-between gap-6 border-b border-white/10 pb-3">
                            <dt>{{ t('Weekdays') }}</dt>
                            <dd class="text-white">06:00-10:00 / after 19:30</dd>
                        </div>
                        <div class="flex justify-between gap-6 border-b border-white/10 pb-3">
                            <dt>{{ t('Weekend') }}</dt>
                            <dd class="text-white">09:00-22:00</dd>
                        </div>
                        <div class="flex justify-between gap-6">
                            <dt>{{ t('Made fresh') }}</dt>
                            <dd class="text-white">{{ t('Upon purchase') }}</dd>
                        </div>
                    </dl>
                </div>

                <div>
                    <h2 class="text-xs font-semibold uppercase tracking-[0.28em] text-stone-400">
                        {{ tu('Contact') }}
                    </h2>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="https://www.instagram.com/firdous.parfums?igsh=bHQya3QzeHRiaXVn" class="rounded-full border border-white/15 px-5 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-stone-200 transition duration-300 hover:border-white hover:text-white">
                            {{ tu('Instagram') }}
                        </a>
                        <a :href="whatsappUrl" class="rounded-full border border-white/15 px-5 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-stone-200 transition duration-300 hover:border-white hover:text-white">
                            {{ tu('WhatsApp') }}
                        </a>
                        <a :href="telegramUrl" class="rounded-full border border-white/15 px-5 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-stone-200 transition duration-300 hover:border-white hover:text-white">
                            {{ tu('Telegram') }}
                        </a>
                        <a href="mailto:contact@firdousparfums.com" class="rounded-full border border-white/15 px-5 py-3 text-xs font-semibold uppercase tracking-[0.22em] text-stone-200 transition duration-300 hover:border-white hover:text-white">
                            {{ tu('Email') }}
                        </a>
                    </div>
                </div>
            </div>
        </footer>

        <CartSidebar />

        <Teleport to="body">
            <transition name="nav-backdrop">
                <button
                    v-if="mobileMenuOpen"
                    type="button"
                    class="fixed inset-0 z-[70] cursor-default bg-stone-950/55 backdrop-blur-md md:hidden"
                    :aria-label="t('Close')"
                    @click="closeMobileMenu"
                />
            </transition>

            <transition name="nav-panel">
                <aside
                    v-if="mobileMenuOpen"
                    class="fixed inset-y-0 left-0 z-[75] flex w-full max-w-sm flex-col border-r border-white/30 bg-[#faf7f0]/95 shadow-[0_0_120px_rgba(31,27,22,0.28)] backdrop-blur-2xl md:hidden"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="t('Menu')"
                >
                    <header class="flex items-center justify-between gap-6 border-b border-stone-950/10 px-6 py-7">
                        <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-500">
                            {{ tu('Menu') }}
                        </p>
                        <button
                            type="button"
                            class="rounded-full border border-stone-950/10 bg-white/70 px-4 py-2 text-xs font-semibold uppercase tracking-[0.22em] text-stone-600 transition duration-300 hover:border-stone-950/25 hover:bg-white hover:text-stone-950"
                            @click="closeMobileMenu"
                        >
                            {{ tu('Close') }}
                        </button>
                    </header>

                    <nav class="flex-1 overflow-y-auto px-6 py-8" aria-label="Mobile navigation">
                        <ul class="space-y-2">
                            <li v-for="item in navItems" :key="item.label">
                                <Link
                                    :href="item.href"
                                    class="block rounded-2xl border border-transparent px-5 py-4 text-sm font-medium uppercase tracking-[0.28em] text-stone-700 transition duration-300 hover:border-stone-950/10 hover:bg-white/70 hover:text-stone-950"
                                    @click="closeMobileMenu"
                                >
                                    {{ upper(item.label) }}
                                </Link>
                            </li>
                        </ul>
                    </nav>
                </aside>
            </transition>
        </Teleport>
    </div>
</template>

<style scoped>
.nav-backdrop-enter-active,
.nav-backdrop-leave-active {
    transition: opacity 320ms ease;
}

.nav-backdrop-enter-from,
.nav-backdrop-leave-to {
    opacity: 0;
}

.nav-panel-enter-active,
.nav-panel-leave-active {
    transition: transform 320ms ease, opacity 320ms ease;
}

.nav-panel-enter-from,
.nav-panel-leave-to {
    transform: translateX(-100%);
    opacity: 0;
}
</style>
