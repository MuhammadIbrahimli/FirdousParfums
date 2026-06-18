<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../Layouts/AppLayout.vue';

const props = defineProps({
    orderNumber: {
        type: String,
        default: '',
    },
});

const reassuranceMessage = encodeURIComponent(`Salam, my order number is ${props.orderNumber || 'pending'}. Could you confirm the delivery details?`);
const currentUrl = typeof window === 'undefined' ? '' : window.location.href;
const whatsappUrl = `https://wa.me/?text=${reassuranceMessage}`;
const telegramUrl = `https://t.me/share/url?url=${encodeURIComponent(currentUrl)}&text=${reassuranceMessage}`;
</script>

<template>
    <Head title="Order Confirmed" />

    <AppLayout>
        <section class="mx-auto max-w-5xl px-5 pb-24 pt-14 sm:px-8 lg:px-10">
            <div class="overflow-hidden rounded-[3rem] bg-stone-950 text-white shadow-[0_38px_130px_rgba(31,27,22,0.28)]">
                <div class="relative p-8 sm:p-12 lg:p-16">
                    <div class="absolute inset-x-10 top-0 h-40 rounded-full bg-amber-100/15 blur-3xl" />
                    <div class="relative">
                        <p class="text-xs font-semibold uppercase tracking-[0.36em] text-stone-400">
                            Order Received
                        </p>
                        <h1 class="mt-5 max-w-3xl text-5xl font-light tracking-[-0.07em] sm:text-7xl">
                            Your perfume enters production.
                        </h1>
                        <p class="mt-6 max-w-2xl text-lg font-light leading-8 text-stone-300">
                            We saved the selected scent configuration, delivery method, and capacity-confirmed slot.
                        </p>

                        <div class="mt-10 rounded-[2rem] border border-white/10 bg-white/[0.06] p-6">
                            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-400">
                                Order Number
                            </p>
                            <p class="mt-3 text-4xl font-light tracking-[-0.04em] text-white">
                                {{ orderNumber || 'Confirmation pending' }}
                            </p>
                        </div>

                        <div class="mt-8 grid gap-3 sm:grid-cols-2">
                            <a
                                :href="whatsappUrl"
                                class="inline-flex items-center justify-center rounded-full bg-white px-7 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-stone-950 transition duration-300 hover:-translate-y-0.5 hover:bg-amber-50"
                            >
                                WhatsApp
                            </a>
                            <a
                                :href="telegramUrl"
                                class="inline-flex items-center justify-center rounded-full border border-white/15 px-7 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-white transition duration-300 hover:-translate-y-0.5 hover:border-white"
                            >
                                Telegram
                            </a>
                        </div>

                        <Link href="/" class="mt-8 inline-flex text-xs font-semibold uppercase tracking-[0.24em] text-stone-400 transition duration-300 hover:text-white">
                            Back to Firdous Parfums
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    </AppLayout>
</template>
