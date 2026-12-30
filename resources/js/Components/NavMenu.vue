<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    label: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
        default: false,
    },
    items: {
        type: Array,
        required: true,
    },
});

const open = ref(false);
const root = ref(null);

const buttonClass = computed(() =>
    props.active
        ? 'inline-flex h-full items-center gap-1 whitespace-nowrap border-b-2 border-brand-green px-1 pt-1 text-base font-semibold text-brand-navy focus:outline-none'
        : 'inline-flex h-full items-center gap-1 whitespace-nowrap border-b-2 border-transparent px-1 pt-1 text-base font-semibold text-brand-blue hover:border-brand-sky hover:text-brand-navy focus:outline-none',
);

const close = () => {
    open.value = false;
};

const closeOnEscape = (event) => {
    if (open.value && event.key === 'Escape') {
        close();
    }
};

const closeOnOutsideClick = (event) => {
    if (open.value && root.value && !root.value.contains(event.target)) {
        close();
    }
};

onMounted(() => {
    document.addEventListener('keydown', closeOnEscape);
    document.addEventListener('click', closeOnOutsideClick);
});

onUnmounted(() => {
    document.removeEventListener('keydown', closeOnEscape);
    document.removeEventListener('click', closeOnOutsideClick);
});
</script>

<template>
    <div ref="root" class="relative flex h-full items-stretch">
        <button type="button" :class="buttonClass" @click="open = !open">
            {{ label }}
            <svg
                class="h-5 w-5"
                xmlns="http://www.w3.org/2000/svg"
                viewBox="0 0 20 20"
                fill="currentColor"
            >
                <path
                    fill-rule="evenodd"
                    d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                    clip-rule="evenodd"
                />
            </svg>
        </button>

        <div
            v-show="open"
            class="absolute start-0 top-full z-50 w-56 rounded-md bg-white py-1 shadow-lg ring-1 ring-black ring-opacity-5"
        >
            <Link
                v-for="item in items"
                :key="item.href"
                :href="item.href"
                class="block px-4 py-2.5 text-base leading-5 transition duration-150 ease-in-out hover:bg-brand-mist focus:bg-brand-mist focus:outline-none"
                :class="item.active ? 'bg-indigo-50 font-semibold text-brand-navy' : 'text-brand-blue'"
                @click="close"
            >
                {{ item.label }}
            </Link>
        </div>
    </div>
</template>
