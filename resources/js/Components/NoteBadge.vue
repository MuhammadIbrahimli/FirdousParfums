<script setup>
import { computed } from 'vue';
import { useI18n } from '../useI18n';
import { getNotePresentation, normalizeNote } from '../support/noteStyles';

const props = defineProps({
    note: {
        type: [String, Object],
        required: true,
    },
    size: {
        type: String,
        default: 'md',
        validator: (value) => ['sm', 'md'].includes(value),
    },
});

const { localize } = useI18n();

const normalized = computed(() => normalizeNote(props.note, localize));
const presentation = computed(() => getNotePresentation(props.note, localize));

const badgeStyle = computed(() => ({
    backgroundColor: presentation.value.bg,
    color: presentation.value.text,
    borderColor: presentation.value.border,
}));

const sizeClass = computed(() => (
    props.size === 'sm'
        ? 'note-badge--sm'
        : 'note-badge--md'
));
</script>

<template>
    <span
        v-if="normalized.label"
        class="note-badge"
        :class="sizeClass"
        :style="badgeStyle"
        :data-note-family="presentation.family"
        :data-note-slug="normalized.slug ?? undefined"
    >
        {{ normalized.label }}
    </span>
</template>
