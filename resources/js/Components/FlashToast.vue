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
    }, 4500);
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
    <div class="pointer-events-none fixed end-4 top-20 z-[60] print:hidden">
        <Transition
            enter-active-class="flash-toast-enter"
            leave-active-class="flash-toast-leave"
        >
            <div
                v-if="visible"
                class="pointer-events-auto flex w-[min(28rem,calc(100vw-2rem))] items-start gap-3 rounded-lg border-2 px-5 py-4 text-lg shadow-2xl ring-1 ring-black/10"
                :class="tone === 'error'
                    ? 'border-red-400 bg-red-50 text-red-900 shadow-red-900/25'
                    : 'border-emerald-400 bg-emerald-50 text-emerald-950 shadow-emerald-900/20'"
                role="status"
            >
                <span
                    class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full"
                    :class="tone === 'error' ? 'bg-red-600 text-white' : 'bg-emerald-600 text-white'"
                    aria-hidden="true"
                >
                    <svg v-if="tone === 'error'" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-4a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 6Zm0 8a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z" clip-rule="evenodd" />
                    </svg>
                    <svg v-else class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M16.704 5.29a1 1 0 0 1 .006 1.414l-7.25 7.333a1 1 0 0 1-1.435.006L3.29 10.94a1 1 0 1 1 1.42-1.406l3.99 4.03 6.54-6.617a1 1 0 0 1 1.464.343Z" clip-rule="evenodd" />
                    </svg>
                </span>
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

<style scoped>
.flash-toast-enter {
    animation: flash-toast-in 0.48s cubic-bezier(0.22, 1, 0.36, 1);
}

.flash-toast-leave {
    animation: flash-toast-out 0.22s ease-in;
}

@keyframes flash-toast-in {
    0% {
        opacity: 0;
        transform: translateX(120%) scale(0.92);
    }
    68% {
        opacity: 1;
        transform: translateX(-10px) scale(1.03);
    }
    100% {
        opacity: 1;
        transform: translateX(0) scale(1);
    }
}

@keyframes flash-toast-out {
    0% {
        opacity: 1;
        transform: translateX(0) scale(1);
    }
    100% {
        opacity: 0;
        transform: translateX(28px) scale(0.96);
    }
}

@media (prefers-reduced-motion: reduce) {
    .flash-toast-enter,
    .flash-toast-leave {
        animation: none;
    }
}
</style>
