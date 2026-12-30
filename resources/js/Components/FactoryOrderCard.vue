<script setup>
import { ref } from 'vue';

defineProps({
    order: { type: Object, required: true },
});

const expanded = ref(false);
</script>

<template>
    <article class="flex flex-col rounded-md border border-gray-200 bg-white shadow-sm">
        <button
            type="button"
            class="min-w-0 rounded px-3 py-2.5 text-left hover:bg-gray-50 focus:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-1"
            :class="expanded ? 'border-b border-gray-100' : ''"
            :aria-expanded="expanded"
            :aria-label="expanded ? 'Sipariş detayını gizle' : 'Sipariş detayını göster'"
            @click="expanded = !expanded"
        >
            <span class="flex items-start gap-1.5">
                <svg
                    class="mt-0.5 h-4 w-4 shrink-0 text-gray-400 transition-transform"
                    :class="expanded ? 'rotate-90' : ''"
                    viewBox="0 0 20 20"
                    fill="currentColor"
                    aria-hidden="true"
                >
                    <path
                        fill-rule="evenodd"
                        d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z"
                        clip-rule="evenodd"
                    />
                </svg>
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-gray-900">
                        {{ order.factory_name || 'Fabrika yok' }}
                    </span>
                    <span class="mt-0.5 block truncate text-xs text-gray-500">
                        {{ order.product_name || 'Ürün yok' }}
                    </span>
                </span>
            </span>
        </button>

        <div
            v-if="expanded"
            class="space-y-0.5 px-3 py-2.5 text-xs text-gray-500"
        >
            <p>{{ order.quantity }} adet</p>
            <p v-if="order.length">Boy: {{ order.length }}</p>
            <p v-if="order.pallet_count">Palet: {{ order.pallet_count }}</p>
            <p v-if="order.due_on">Termin: {{ order.due_on }}</p>
            <p v-if="order.contact_name">İlgili: {{ order.contact_name }}</p>
            <p v-if="order.prepared_by">Hazırlayan: {{ order.prepared_by }}</p>
        </div>
    </article>
</template>
