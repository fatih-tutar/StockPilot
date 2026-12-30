<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
    },
    indent: {
        type: Boolean,
        default: false,
    },
});

const classes = computed(() => {
    const padding = props.indent ? 'ps-8' : 'ps-3';

    return props.active
        ? `block w-full ${padding} pe-4 py-2.5 border-l-4 border-brand-green text-start text-lg font-semibold text-brand-navy bg-indigo-50 focus:outline-none focus:text-brand-navy focus:bg-indigo-100 focus:border-brand-teal transition duration-150 ease-in-out`
        : `block w-full ${padding} pe-4 py-2.5 border-l-4 border-transparent text-start text-lg font-semibold text-brand-blue hover:text-brand-navy hover:bg-brand-mist hover:border-brand-sky focus:outline-none focus:text-brand-navy focus:bg-brand-mist focus:border-brand-sky transition duration-150 ease-in-out`;
});
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>
