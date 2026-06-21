<script setup>
import { computed, ref } from 'vue';

const props = defineProps({
    min: {
        type: Number,
        required: true,
    },
    max: {
        type: Number,
        required: true,
    },
    modelMin: {
        type: Number,
        required: true,
    },
    modelMax: {
        type: Number,
        required: true,
    },
});

const emit = defineEmits(['update:modelMin', 'update:modelMax']);

const activeThumb = ref('max');

const span = computed(() => Math.max(props.max - props.min, 1));

const hasRange = computed(() => props.max > props.min);

const fillStyle = computed(() => {
    const left = ((props.modelMin - props.min) / span.value) * 100;
    const width = ((props.modelMax - props.modelMin) / span.value) * 100;

    return {
        left: `${left}%`,
        width: `${width}%`,
    };
});

const updateMin = (event) => {
    activeThumb.value = 'min';
    const next = Math.min(Number(event.target.value), props.modelMax);
    emit('update:modelMin', Math.max(props.min, next));
};

const updateMax = (event) => {
    activeThumb.value = 'max';
    const next = Math.max(Number(event.target.value), props.modelMin);
    emit('update:modelMax', Math.min(props.max, next));
};
</script>

<template>
    <div v-if="hasRange" class="price-range">
        <div class="price-range__track" aria-hidden="true" />
        <div class="price-range__fill" :style="fillStyle" aria-hidden="true" />

        <input
            type="range"
            class="price-range__input"
            :class="activeThumb === 'min' ? 'price-range__input--top' : ''"
            :min="min"
            :max="max"
            step="1"
            :value="modelMin"
            :aria-valuemin="min"
            :aria-valuemax="max"
            :aria-valuenow="modelMin"
            @input="updateMin"
        >
        <input
            type="range"
            class="price-range__input"
            :class="activeThumb === 'max' ? 'price-range__input--top' : ''"
            :min="min"
            :max="max"
            step="1"
            :value="modelMax"
            :aria-valuemin="min"
            :aria-valuemax="max"
            :aria-valuenow="modelMax"
            @input="updateMax"
        >

        <div class="mt-5 flex justify-between text-[0.65rem] font-semibold uppercase tracking-[0.2em] text-stone-400">
            <span>{{ min }} AZN</span>
            <span>{{ max }} AZN</span>
        </div>
    </div>
</template>

<style scoped>
.price-range {
    position: relative;
    padding-top: 0.25rem;
}

.price-range__track {
    position: absolute;
    top: 0.85rem;
    right: 0;
    left: 0;
    height: 0.25rem;
    border-radius: 9999px;
    background: rgb(231 229 228);
}

.price-range__fill {
    position: absolute;
    top: 0.85rem;
    height: 0.25rem;
    border-radius: 9999px;
    background: rgb(28 25 23);
}

.price-range__input {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 1.75rem;
    margin: 0;
    appearance: none;
    background: transparent;
    pointer-events: none;
}

.price-range__input--top {
    z-index: 3;
}

.price-range__input::-webkit-slider-runnable-track {
    height: 0.25rem;
    background: transparent;
}

.price-range__input::-moz-range-track {
    height: 0.25rem;
    background: transparent;
}

.price-range__input::-webkit-slider-thumb {
    appearance: none;
    width: 1.125rem;
    height: 1.125rem;
    margin-top: -0.4375rem;
    border: 2px solid rgb(28 25 23);
    border-radius: 9999px;
    background: #faf7f0;
    box-shadow: 0 4px 14px rgba(31, 27, 22, 0.18);
    pointer-events: auto;
    cursor: grab;
}

.price-range__input::-moz-range-thumb {
    width: 1.125rem;
    height: 1.125rem;
    border: 2px solid rgb(28 25 23);
    border-radius: 9999px;
    background: #faf7f0;
    box-shadow: 0 4px 14px rgba(31, 27, 22, 0.18);
    pointer-events: auto;
    cursor: grab;
}
</style>
