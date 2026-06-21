<script setup>
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLayout from '../Layouts/AppLayout.vue';
import { useI18n } from '../useI18n';

const props = defineProps({
    orderNumber: {
        type: String,
        default: '',
    },
});

const { t, tu, upper } = useI18n();
const contact = computed(() => usePage().props.contact ?? {});

const reassuranceMessage = computed(() => encodeURIComponent(
    t('Salam, my order number is :order. Could you confirm the delivery details?', {
        order: props.orderNumber || 'pending',
    }),
));

const whatsappUrl = computed(() => `https://wa.me/${contact.value.whatsappNumber}?text=${reassuranceMessage.value}`);
const telegramUrl = computed(() => `https://t.me/${contact.value.telegramUsername}?text=${reassuranceMessage.value}`);
</script>

<template>
    <Head :title="t('Order Confirmed')" />

    <AppLayout>
        <section class="mx-auto max-w-5xl px-5 pb-24 pt-14 sm:px-8 lg:px-10">
            <div class="overflow-hidden rounded-[3rem] bg-stone-950 text-white shadow-[0_38px_130px_rgba(31,27,22,0.28)]">
                <div class="relative p-8 sm:p-12 lg:p-16">
                    <div class="absolute inset-x-10 top-0 h-40 rounded-full bg-amber-100/15 blur-3xl" />
                    <div class="relative">
                        <p class="text-xs font-semibold uppercase tracking-[0.36em] text-stone-400">
                            {{ tu('Order Received') }}
                        </p>
                        <h1 class="mt-5 max-w-3xl text-5xl font-light tracking-[-0.07em] sm:text-7xl">
                            {{ t('Your perfume enters production.') }}
                        </h1>
                        <p class="mt-6 max-w-2xl text-lg font-light leading-8 text-stone-300">
                            {{ t('We saved the selected scent configuration, delivery method, and capacity-confirmed slot.') }}
                        </p>

                        <div class="mt-10 rounded-[2rem] border border-white/10 bg-white/[0.06] p-6">
                            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-400">
                                {{ tu('Order Number') }}
                            </p>
                            <p class="mt-3 text-4xl font-light tracking-[-0.04em] text-white">
                                {{ orderNumber || t('Confirmation pending') }}
                            </p>
                        </div>

                        <div class="mt-8 grid gap-3 sm:grid-cols-2">
                            <a
                                :href="whatsappUrl"
                                class="inline-flex items-center justify-center rounded-full bg-white px-7 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-stone-950 transition duration-300 hover:-translate-y-0.5 hover:bg-amber-50"
                            >
                                {{ tu('WhatsApp') }}
                            </a>
                            <a
                                :href="telegramUrl"
                                class="inline-flex items-center justify-center rounded-full border border-white/15 px-7 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-white transition duration-300 hover:-translate-y-0.5 hover:border-white"
                            >
                                {{ tu('Telegram') }}
                            </a>
                        </div>

                        <Link href="/" class="mt-8 inline-flex text-xs font-semibold uppercase tracking-[0.24em] text-stone-400 transition duration-300 hover:text-white">
                            {{ tu('Back to Firdous Parfums') }}
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
