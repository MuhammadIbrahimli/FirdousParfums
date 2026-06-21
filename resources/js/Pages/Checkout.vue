<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onMounted, ref, watch } from 'vue';
import { useCart } from '../cart';
import AppLayout from '../Layouts/AppLayout.vue';
import { useI18n } from '../useI18n';

const cart = useCart();
const { t, localize, tu, upper } = useI18n();

const dateInputValue = (date) => date.toISOString().slice(0, 10);
const today = dateInputValue(new Date());
const defaultDate = (() => {
    const date = new Date();
    date.setDate(date.getDate() + 1);

    return dateInputValue(date);
})();

const deliveryMethods = computed(() => [
    { value: 'sumgayit_courier', label: tu('Sumgayit Courier'), detail: t('Private courier inside Sumgayit'), cost: 0 },
    { value: 'baku_metro_inside', label: tu('Baku Metro Inside'), detail: t('Meet inside the selected metro station'), cost: 3 },
    { value: 'baku_metro_outside', label: tu('Baku Metro Outside'), detail: t('Courier meets near the station exit'), cost: 4 },
    { value: 'national_post', label: tu('National Post'), detail: t('Postal shipment across Azerbaijan'), cost: 3 },
]);

const paymentMethods = computed(() => [
    { value: 'cash_on_delivery', label: tu('Cash on Delivery'), detail: t('Pay when the courier hands over the order.') },
    { value: 'card_transfer_on_delivery', label: tu('Pay by Card Online'), detail: t('Pay online with your card when placing the order.') },
]);

const metroStations = [
    'Icherisheher', 'Sahil', '28 May', 'Ganjlik', 'Nariman Narimanov', 'Ulduz', 'Koroglu', 'Qara Qarayev',
    'Neftchilar', 'Khalglar Dostlugu', 'Ahmadli', 'Hazi Aslanov', 'Nizami', 'Elmlar Akademiyasi',
    'Inshaatchilar', '20 Yanvar', 'Memar Ajami', 'Nasimi', 'Azadliq Prospekti', 'Darnagul', 'Avtovaghzal',
    '8 Noyabr', 'Khatai', 'Jafar Jabbarli', 'Bakmil',
];

const form = ref({
    customer_name: '',
    customer_phone: '+994 ',
    payment_method: 'cash_on_delivery',
    delivery_method: 'sumgayit_courier',
    metro_station: '',
    delivery_address_notes: '',
    delivery_date: defaultDate,
    delivery_slot: '',
});

const slots = ref([]);
const errors = ref({});
const orderError = ref('');
const slotError = ref('');
const slotLoading = ref(false);
const orderLoading = ref(false);
const deliveryCost = ref('0.00');
const stationQuery = ref('');
const stationOpen = ref(false);
let slotFetchId = 0;

const parseMoney = (amount) => Number.parseFloat(String(amount ?? '0').replace(',', '.')) || 0;
const formatMoney = (amount) => `${(Number(amount) || 0).toFixed(2)} AZN`;
const selectedDeliveryMethod = computed(() => deliveryMethods.value.find((method) => method.value === form.value.delivery_method) ?? deliveryMethods.value[0]);
const requiresMetro = computed(() => form.value.delivery_method === 'baku_metro_inside' || form.value.delivery_method === 'baku_metro_outside');
const requiresLandmark = computed(() => form.value.delivery_method === 'baku_metro_outside');
const showsAddressNotes = computed(() => requiresLandmark.value || form.value.delivery_method === 'national_post');
const itemsTotal = computed(() => cart.subtotal.value);
const deliveryTotal = computed(() => parseMoney(deliveryCost.value));
const grandTotal = computed(() => itemsTotal.value + deliveryTotal.value);

const firstError = (key) => Array.isArray(errors.value[key]) ? errors.value[key][0] : errors.value[key];
const hasError = (key) => Boolean(firstError(key));

const filteredMetroStations = computed(() => {
    const query = stationQuery.value.trim().toLowerCase();

    if (! query) {
        return metroStations;
    }

    return metroStations.filter((station) => station.toLowerCase().includes(query));
});

const itemTitle = (item) => item.type === 'discovery_set' ? t('Discovery Set (5 Samples)') : localize(item.product_title);
const itemSubtitle = (item) => item.type === 'discovery_set'
    ? (item.selected_product_titles ?? []).map(localize).join(', ')
    : `${localize(item.bottle_design_name)} / ${item.volume_ml} ml`;

const selectedSlot = computed(() => slots.value.find((slot) => slot.slot === form.value.delivery_slot) ?? null);

const maskPhone = () => {
    const digits = form.value.customer_phone.replace(/\D/g, '');
    const localDigits = (digits.startsWith('994') ? digits.slice(3) : digits).slice(0, 9);
    const groups = [
        localDigits.slice(0, 2),
        localDigits.slice(2, 5),
        localDigits.slice(5, 7),
        localDigits.slice(7, 9),
    ].filter(Boolean);

    form.value.customer_phone = `+994 ${groups.join(' ')}`.trimEnd();
};

const selectStation = (station) => {
    stationQuery.value = station;
    form.value.metro_station = station;
    stationOpen.value = false;
    delete errors.value.metro_station;
};

const onStationInput = () => {
    stationOpen.value = true;
    form.value.metro_station = metroStations.includes(stationQuery.value) ? stationQuery.value : '';
};

const closeStationDropdown = () => {
    window.setTimeout(() => {
        stationOpen.value = false;
    }, 140);
};

const fetchSlots = async () => {
    if (! form.value.delivery_method || ! form.value.delivery_date) {
        slots.value = [];
        return;
    }

    const fetchId = ++slotFetchId;
    slotLoading.value = true;
    slotError.value = '';
    deliveryCost.value = selectedDeliveryMethod.value.cost.toFixed(2);

    try {
        const response = await axios.get('/api/checkout/slots', {
            params: {
                delivery_method: form.value.delivery_method,
                delivery_date: form.value.delivery_date,
            },
        });

        if (fetchId !== slotFetchId) {
            return;
        }

        slots.value = response.data.data.slots ?? [];
        deliveryCost.value = response.data.data.delivery_cost ?? deliveryCost.value;

        if (! slots.value.some((slot) => slot.slot === form.value.delivery_slot && slot.available)) {
            form.value.delivery_slot = '';
        }

        if (slots.value.length === 1 && slots.value[0].available && slots.value[0].slots_applicable === false) {
            form.value.delivery_slot = slots.value[0].slot;
        }
    } catch (error) {
        if (fetchId === slotFetchId) {
            slots.value = [];
            slotError.value = error.response?.data?.message ?? t('Could not load delivery slots.');
        }
    } finally {
        if (fetchId === slotFetchId) {
            slotLoading.value = false;
        }
    }
};

watch(
    () => [form.value.delivery_method, form.value.delivery_date],
    () => {
        if (typeof window === 'undefined') {
            return;
        }

        delete errors.value.delivery_slot;

        if (! requiresMetro.value) {
            form.value.metro_station = '';
            stationQuery.value = '';
        }

        if (! showsAddressNotes.value) {
            form.value.delivery_address_notes = '';
        }

        fetchSlots();
    },
);

onMounted(fetchSlots);

const validateForm = () => {
    const nextErrors = {};

    if (! cart.items.value.length) {
        nextErrors.items = t('Add at least one perfume or discovery set before checkout.');
    }

    if (! form.value.customer_name.trim()) {
        nextErrors.customer_name = t('Name is required.');
    }

    if (form.value.customer_phone.replace(/\D/g, '').length < 12) {
        nextErrors.customer_phone = t('Enter a complete Azerbaijan phone number.');
    }

    if (requiresMetro.value && ! form.value.metro_station) {
        nextErrors.metro_station = t('Choose a Baku metro station.');
    }

    if (requiresLandmark.value && ! form.value.delivery_address_notes.trim()) {
        nextErrors.delivery_address_notes = t('Add a landmark near the station exit.');
    }

    if (! form.value.delivery_date) {
        nextErrors.delivery_date = t('Choose a delivery date.');
    }

    if (! form.value.delivery_slot) {
        nextErrors.delivery_slot = t('Choose an available delivery slot.');
    }

    errors.value = nextErrors;

    return Object.keys(nextErrors).length === 0;
};

const submitOrder = async () => {
    orderError.value = '';

    if (! validateForm()) {
        return;
    }

    orderLoading.value = true;

    try {
        const response = await axios.post('/api/checkout', {
            customer_name: form.value.customer_name,
            customer_phone: form.value.customer_phone,
            delivery_method: form.value.delivery_method,
            metro_station: form.value.metro_station || null,
            delivery_address_notes: form.value.delivery_address_notes || null,
            delivery_date: form.value.delivery_date,
            delivery_slot: form.value.delivery_slot,
            payment_method: form.value.payment_method,
            items: cart.checkoutItems.value,
        });

        const orderNumber = response.data.data.order_number;

        cart.clear();
        router.visit(`/checkout/success?order_number=${encodeURIComponent(orderNumber)}`);
    } catch (error) {
        if (error.response?.status === 422) {
            errors.value = error.response.data.errors ?? {};

            if (errors.value.delivery_slot) {
                fetchSlots();
            }
        } else {
            orderError.value = error.response?.data?.message ?? t('Checkout could not be completed. Please try again.');
        }
    } finally {
        orderLoading.value = false;
    }
};
</script>

<template>
    <Head :title="t('1-Click Checkout')" />

    <AppLayout>
        <section class="mx-auto max-w-7xl px-5 pb-24 pt-10 sm:px-8 lg:px-10">
            <div class="mb-10 flex flex-col justify-between gap-6 md:flex-row md:items-end">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-500">
                        {{ tu('1-Click Checkout') }}
                    </p>
                    <h1 class="mt-4 max-w-4xl text-5xl font-light tracking-[-0.07em] text-stone-950 sm:text-7xl">
                        {{ t('Finish in one quiet step.') }}
                    </h1>
                    <p class="mt-6 max-w-2xl text-lg font-light leading-8 text-stone-600">
                        {{ t('Delivery capacity is checked live and confirmed again before the order is created.') }}
                    </p>
                </div>
                <button type="button" class="text-sm font-semibold uppercase tracking-[0.24em] text-stone-600 transition duration-300 hover:text-stone-950" @click="cart.open">
                    {{ tu('Review Cart') }}
                </button>
            </div>

            <div class="grid gap-8 lg:grid-cols-[1.08fr_0.92fr]">
                <form class="space-y-6" novalidate @submit.prevent="submitOrder">
                    <section class="rounded-[2.5rem] border border-white/70 bg-white/62 p-6 shadow-[0_28px_90px_rgba(31,27,22,0.09)] backdrop-blur-2xl sm:p-8">
                        <div class="mb-6">
                            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-500">
                                {{ tu('Customer Information') }}
                            </p>
                            <h2 class="mt-2 text-3xl font-light tracking-[-0.04em] text-stone-950">
                                {{ t('Who receives the order?') }}
                            </h2>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2">
                            <label class="block">
                                <span class="text-xs font-semibold uppercase tracking-[0.22em] text-stone-500">{{ tu('Name') }}</span>
                                <input
                                    v-model="form.customer_name"
                                    type="text"
                                    autocomplete="name"
                                    class="mt-3 w-full rounded-[1.35rem] border bg-white/78 px-5 py-4 text-stone-950 outline-none transition duration-300 focus:border-stone-950"
                                    :class="hasError('customer_name') ? 'border-rose-300 ring-4 ring-rose-100' : 'border-stone-950/10'"
                                >
                                <span v-if="hasError('customer_name')" class="mt-2 block text-sm text-rose-600">{{ firstError('customer_name') }}</span>
                            </label>

                            <label class="block">
                                <span class="text-xs font-semibold uppercase tracking-[0.22em] text-stone-500">{{ tu('Phone') }}</span>
                                <input
                                    v-model="form.customer_phone"
                                    type="tel"
                                    autocomplete="tel"
                                    class="mt-3 w-full rounded-[1.35rem] border bg-white/78 px-5 py-4 text-stone-950 outline-none transition duration-300 focus:border-stone-950"
                                    :class="hasError('customer_phone') ? 'border-rose-300 ring-4 ring-rose-100' : 'border-stone-950/10'"
                                    @input="maskPhone"
                                >
                                <span v-if="hasError('customer_phone')" class="mt-2 block text-sm text-rose-600">{{ firstError('customer_phone') }}</span>
                            </label>
                        </div>
                    </section>

                    <section class="rounded-[2.5rem] border border-white/70 bg-white/62 p-6 shadow-[0_28px_90px_rgba(31,27,22,0.09)] backdrop-blur-2xl sm:p-8">
                        <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-500">
                            {{ tu('Payment Method') }}
                        </p>
                        <div class="mt-5 grid gap-3 md:grid-cols-2">
                            <label
                                v-for="method in paymentMethods"
                                :key="method.value"
                                class="cursor-pointer rounded-[1.65rem] border p-5 transition duration-300 hover:-translate-y-0.5"
                                :class="form.payment_method === method.value ? 'border-stone-950 bg-stone-950 text-white shadow-[0_20px_55px_rgba(31,27,22,0.22)]' : 'border-stone-950/10 bg-white/70 text-stone-800 hover:border-stone-950/25'"
                            >
                                <input v-model="form.payment_method" class="sr-only" type="radio" name="payment_method" :value="method.value">
                                <span class="block text-lg font-light tracking-[-0.02em]">{{ method.label }}</span>
                                <span class="mt-3 block text-sm leading-6 opacity-70">{{ method.detail }}</span>
                            </label>
                        </div>
                    </section>

                    <section class="rounded-[2.5rem] border border-white/70 bg-white/62 p-6 shadow-[0_28px_90px_rgba(31,27,22,0.09)] backdrop-blur-2xl sm:p-8">
                        <div class="mb-6">
                            <p class="text-xs font-semibold uppercase tracking-[0.3em] text-stone-500">
                                {{ tu('Delivery Method') }}
                            </p>
                            <h2 class="mt-2 text-3xl font-light tracking-[-0.04em] text-stone-950">
                                {{ t('Choose the fastest route.') }}
                            </h2>
                        </div>

                        <div class="grid gap-3 md:grid-cols-2">
                            <button
                                v-for="method in deliveryMethods"
                                :key="method.value"
                                type="button"
                                class="rounded-[1.65rem] border p-5 text-left transition duration-300 hover:-translate-y-0.5"
                                :class="form.delivery_method === method.value ? 'border-stone-950 bg-stone-950 text-white shadow-[0_20px_55px_rgba(31,27,22,0.22)]' : 'border-stone-950/10 bg-white/70 text-stone-800 hover:border-stone-950/25'"
                                @click="form.delivery_method = method.value"
                            >
                                <span class="flex items-start justify-between gap-4">
                                    <span>
                                        <span class="block text-lg font-light tracking-[-0.02em]">{{ method.label }}</span>
                                        <span class="mt-3 block text-sm leading-6 opacity-70">{{ method.detail }}</span>
                                    </span>
                                    <span class="rounded-full bg-white/15 px-3 py-1.5 text-xs font-semibold uppercase tracking-[0.16em]">
                                        {{ method.cost.toFixed(0) }} AZN
                                    </span>
                                </span>
                            </button>
                        </div>

                        <div v-if="requiresMetro" class="mt-6">
                            <label class="relative block">
                                <span class="text-xs font-semibold uppercase tracking-[0.22em] text-stone-500">{{ tu('Baku Metro Station') }}</span>
                                <input
                                    v-model="stationQuery"
                                    type="text"
                                    class="mt-3 w-full rounded-[1.35rem] border bg-white/78 px-5 py-4 text-stone-950 outline-none transition duration-300 focus:border-stone-950"
                                    :class="hasError('metro_station') ? 'border-rose-300 ring-4 ring-rose-100' : 'border-stone-950/10'"
                                    :placeholder="t('Search station...')"
                                    @focus="stationOpen = true"
                                    @input="onStationInput"
                                    @blur="closeStationDropdown"
                                >
                                <div v-if="stationOpen" class="absolute z-20 mt-2 max-h-64 w-full overflow-y-auto rounded-[1.4rem] border border-stone-950/10 bg-white p-2 shadow-[0_24px_70px_rgba(31,27,22,0.14)]">
                                    <button
                                        v-for="station in filteredMetroStations"
                                        :key="station"
                                        type="button"
                                        class="block w-full rounded-[1rem] px-4 py-3 text-left text-sm text-stone-700 transition duration-300 hover:bg-stone-950 hover:text-white"
                                        @mousedown.prevent="selectStation(station)"
                                    >
                                        {{ station }}
                                    </button>
                                </div>
                            </label>
                            <span v-if="hasError('metro_station')" class="mt-2 block text-sm text-rose-600">{{ firstError('metro_station') }}</span>
                        </div>

                        <label v-if="showsAddressNotes" class="mt-6 block">
                            <span class="text-xs font-semibold uppercase tracking-[0.22em] text-stone-500">
                                {{ requiresLandmark ? tu('Landmark near station exit') : tu('Postal address notes') }}
                            </span>
                            <textarea
                                v-model="form.delivery_address_notes"
                                rows="4"
                                class="mt-3 w-full resize-none rounded-[1.35rem] border bg-white/78 px-5 py-4 text-stone-950 outline-none transition duration-300 focus:border-stone-950"
                                :class="hasError('delivery_address_notes') ? 'border-rose-300 ring-4 ring-rose-100' : 'border-stone-950/10'"
                                :placeholder="requiresLandmark ? t('Near SOS, next to Mall, beside the north exit...') : t('City, street, building, postal details...')"
                            />
                            <span v-if="hasError('delivery_address_notes')" class="mt-2 block text-sm text-rose-600">{{ firstError('delivery_address_notes') }}</span>
                        </label>

                        <div class="mt-6 grid gap-5 md:grid-cols-[16rem_1fr]">
                            <label class="block">
                                <span class="text-xs font-semibold uppercase tracking-[0.22em] text-stone-500">{{ tu('Delivery Date') }}</span>
                                <input
                                    v-model="form.delivery_date"
                                    type="date"
                                    :min="today"
                                    class="mt-3 w-full rounded-[1.35rem] border bg-white/78 px-5 py-4 text-stone-950 outline-none transition duration-300 focus:border-stone-950"
                                    :class="hasError('delivery_date') ? 'border-rose-300 ring-4 ring-rose-100' : 'border-stone-950/10'"
                                >
                                <span v-if="hasError('delivery_date')" class="mt-2 block text-sm text-rose-600">{{ firstError('delivery_date') }}</span>
                            </label>

                            <div>
                                <span class="text-xs font-semibold uppercase tracking-[0.22em] text-stone-500">{{ tu('Available Time Slots') }}</span>
                                <div class="mt-3 min-h-16 rounded-[1.35rem] border border-stone-950/10 bg-white/50 p-3">
                                    <p v-if="slotLoading" class="px-2 py-3 text-sm text-stone-500">
                                        {{ t('Checking Firdous Parfums capacity...') }}
                                    </p>
                                    <p v-else-if="slotError" class="px-2 py-3 text-sm text-rose-600">
                                        {{ slotError }}
                                    </p>
                                    <div v-else class="flex flex-wrap gap-2">
                                        <button
                                            v-for="slot in slots"
                                            :key="slot.slot"
                                            type="button"
                                            class="rounded-full border px-4 py-3 text-sm font-semibold transition duration-300"
                                            :disabled="!slot.available"
                                            :class="[
                                                form.delivery_slot === slot.slot ? 'border-stone-950 bg-stone-950 text-white shadow-[0_14px_36px_rgba(31,27,22,0.18)]' : 'border-stone-950/10 bg-white text-stone-700 hover:border-stone-950/25',
                                                slot.available ? 'hover:-translate-y-0.5' : 'cursor-not-allowed bg-stone-100 text-stone-400 opacity-65',
                                            ]"
                                            @click="slot.available && (form.delivery_slot = slot.slot)"
                                        >
                                            {{ slot.label }}
                                            <span v-if="!slot.available" class="ml-2 text-[0.65rem] uppercase tracking-[0.18em]">
                                                {{ tu('Fully Booked') }}
                                            </span>
                                        </button>
                                    </div>
                                </div>
                                <span v-if="hasError('delivery_slot')" class="mt-2 block text-sm text-rose-600">{{ firstError('delivery_slot') }}</span>
                                <p v-if="selectedSlot?.capacity" class="mt-2 text-xs text-stone-500">
                                    {{ selectedSlot.orders_count }}/{{ selectedSlot.capacity }} {{ t('orders reserved for this slot.') }}
                                </p>
                            </div>
                        </div>
                    </section>
                </form>

                <aside class="lg:sticky lg:top-28 lg:self-start">
                    <div class="overflow-hidden rounded-[2.5rem] bg-stone-950 text-white shadow-[0_34px_110px_rgba(31,27,22,0.22)]">
                        <div class="border-b border-white/10 p-6 sm:p-8">
                            <p class="text-xs font-semibold uppercase tracking-[0.34em] text-stone-400">
                                {{ tu('Order Summary') }}
                            </p>
                            <h2 class="mt-3 text-4xl font-light tracking-[-0.06em]">
                                {{ formatMoney(grandTotal) }}
                            </h2>
                            <p class="mt-3 text-sm leading-6 text-stone-400">
                                {{ selectedDeliveryMethod.label }} / {{ deliveryCost }} AZN
                            </p>
                        </div>

                        <div class="max-h-[28rem] overflow-y-auto p-6 sm:p-8">
                            <div v-if="cart.items.value.length" class="space-y-4">
                                <article v-for="item in cart.items.value" :key="item.cart_id" class="rounded-[1.6rem] border border-white/10 bg-white/[0.06] p-4">
                                    <div class="flex justify-between gap-4">
                                        <div>
                                            <h3 class="text-lg font-light">{{ itemTitle(item) }}</h3>
                                            <p class="mt-2 line-clamp-2 text-sm text-stone-400">{{ itemSubtitle(item) }}</p>
                                            <p class="mt-3 text-xs font-semibold uppercase tracking-[0.2em] text-stone-500">{{ tu('Qty') }} {{ Number(item.quantity) || 1 }}</p>
                                        </div>
                                        <p class="text-right text-lg font-light">
                                            {{ formatMoney((item.type === 'discovery_set' ? parseMoney(item.flat_price) : parseMoney(item.displayed_unit_price)) * (Number(item.quantity) || 1)) }}
                                        </p>
                                    </div>
                                </article>
                            </div>
                            <div v-else class="rounded-[1.6rem] border border-dashed border-white/15 p-6 text-center text-stone-400">
                                {{ t('Cart is empty.') }}
                            </div>
                            <span v-if="hasError('items')" class="mt-3 block text-sm text-rose-300">{{ firstError('items') }}</span>
                        </div>

                        <div class="border-t border-white/10 p-6 sm:p-8">
                            <dl class="space-y-3 text-sm">
                                <div class="flex justify-between gap-5">
                                    <dt class="text-stone-400">{{ t('Items total') }}</dt>
                                    <dd>{{ formatMoney(itemsTotal) }}</dd>
                                </div>
                                <div class="flex justify-between gap-5">
                                    <dt class="text-stone-400">{{ t('Delivery fee') }}</dt>
                                    <dd>{{ formatMoney(deliveryTotal) }}</dd>
                                </div>
                                <div class="flex justify-between gap-5 border-t border-white/10 pt-4 text-lg">
                                    <dt>{{ t('Grand total') }}</dt>
                                    <dd>{{ formatMoney(grandTotal) }}</dd>
                                </div>
                            </dl>

                            <button
                                type="button"
                                class="mt-6 inline-flex w-full items-center justify-center rounded-full bg-white px-7 py-4 text-sm font-semibold uppercase tracking-[0.24em] text-stone-950 transition duration-300 hover:-translate-y-0.5 hover:bg-amber-50 disabled:cursor-not-allowed disabled:opacity-50"
                                :disabled="orderLoading"
                                @click="submitOrder"
                            >
                                <span v-if="orderLoading" class="mr-3 h-4 w-4 animate-spin rounded-full border-2 border-stone-950/25 border-t-stone-950" />
                                {{ orderLoading ? tu('Placing Order') : tu('Place Order') }}
                            </button>

                            <p v-if="orderError" class="mt-4 rounded-[1.2rem] bg-rose-500/10 px-4 py-3 text-sm text-rose-100">
                                {{ orderError }}
                            </p>

                            <Link href="/" class="mt-5 inline-flex w-full items-center justify-center text-xs font-semibold uppercase tracking-[0.22em] text-stone-400 transition duration-300 hover:text-white">
                                {{ tu('Continue Shopping') }}
                            </Link>
                        </div>
                    </div>
                </aside>
            </div>
        </section>
    </AppLayout>
</template>
