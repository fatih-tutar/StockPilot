<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';

const page = usePage();
const visible = ref(false);
const message = ref('');
const tone = ref('success');
let hideTimer = null;

const clearTimer = () => {
    if (hideTimer !== null) {
        clearTimeout(hideTimer);
        hideTimer = null;
    }
};

const dismiss = () => {
    visible.value = false;
    clearTimer();
};

const showFlash = (event) => {
    const flash = event?.detail?.page?.props?.flash ?? page.props.flash;
    const error = flash?.error;
    const success = flash?.success;

    if (!error && !success) {
        return;
    }

    clearTimer();
    tone.value = error ? 'error' : 'success';
    message.value = error || success;
    visible.value = true;
    hideTimer = setTimeout(() => {
        visible.value = false;
        hideTimer = null;
    }, 4000);
};

let stopSuccessListener = () => {};

onMounted(() => {
    showFlash();
    stopSuccessListener = router.on('success', showFlash);
});

onUnmounted(() => {
    stopSuccessListener();
    clearTimer();
});
</script>

<template>
    <div class="pointer-events-none fixed end-4 top-24 z-[60] print:hidden">
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="translate-x-4 opacity-0"
            enter-to-class="translate-x-0 opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="translate-x-0 opacity-100"
            leave-to-class="translate-x-4 opacity-0"
        >
            <div
                v-if="visible"
                class="pointer-events-auto flex w-[min(28rem,calc(100vw-2rem))] items-start gap-3 rounded-md border px-5 py-4 text-lg shadow-lg"
                :class="tone === 'error'
                    ? 'border-red-200 bg-red-50 text-red-800'
                    : 'border-green-200 bg-green-50 text-green-800'"
                role="status"
            >
                <p class="min-w-0 flex-1 text-lg font-semibold leading-snug">{{ message }}</p>
                <button
                    type="button"
                    class="shrink-0 rounded p-0.5 opacity-70 hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    aria-label="Kapat"
                    @click="dismiss"
                >
                    <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M6.28 5.22a.75.75 0 0 0-1.06 1.06L8.94 10l-3.72 3.72a.75.75 0 1 0 1.06 1.06L10 11.06l3.72 3.72a.75.75 0 1 0 1.06-1.06L11.06 10l3.72-3.72a.75.75 0 0 0-1.06-1.06L10 8.94 6.28 5.22Z" />
                    </svg>
                </button>
            </div>
        </Transition>
    </div>
</template>
