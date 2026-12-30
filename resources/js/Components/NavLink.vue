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
});

const classes = computed(() =>
    props.active
        ? 'inline-flex items-center px-1 pt-1 border-b-2 border-brand-green text-base font-semibold leading-5 text-brand-navy focus:outline-none focus:border-brand-teal transition duration-150 ease-in-out'
        : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-base font-semibold leading-5 text-brand-blue hover:text-brand-navy hover:border-brand-sky focus:outline-none focus:text-brand-navy focus:border-brand-sky transition duration-150 ease-in-out',
);
</script>

<template>
    <Link :href="href" :class="[classes, 'whitespace-nowrap']">
        <slot />
    </Link>
</template>
