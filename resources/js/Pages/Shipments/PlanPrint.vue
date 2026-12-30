<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    planDate: { type: String, required: true },
    vehicle: { type: Object, required: true },
    shipments: { type: Array, required: true },
});

const kilos = (value) => {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    return new Intl.NumberFormat('tr-TR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 3,
    }).format(Number(value));
};

const printPage = () => {
    window.print();
};
</script>

<template>
    <Head :title="`${vehicle.name} Sevkiyat Planı`" />

    <AuthenticatedLayout>
        <div class="py-8 print:py-0">
            <div class="mx-auto max-w-3xl space-y-6 sm:px-6 lg:px-8 print:max-w-none print:px-0">
                <div class="flex items-center justify-between print:hidden">
                    <Link
                        :href="route('shipment-plan.index')"
                        class="text-sm text-gray-600 hover:text-gray-900"
                    >
                        Sevkiyat planına dön
                    </Link>
                    <button
                        type="button"
                        class="rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white"
                        @click="printPage"
                    >
                        Yazdır
                    </button>
                </div>

                <div class="bg-white p-8 text-sm shadow-sm sm:rounded-lg print:shadow-none">
                    <h1 class="text-lg font-bold text-gray-900">
                        {{ vehicle.name }} Sevkiyat Planı - {{ planDate }}
                    </h1>

                    <p v-if="shipments.length === 0" class="mt-6 text-gray-500">
                        Bu araca atanmış sevkiyat bulunmuyor.
                    </p>

                    <div
                        v-for="(shipment, index) in shipments"
                        :key="shipment.id"
                        class="mt-4 border-t border-gray-200 pt-4"
                    >
                        <p><span class="font-semibold">{{ index + 1 }}. Firma Adı :</span> {{ shipment.client?.name || '—' }}</p>
                        <p class="mt-1 ps-4"><span class="font-semibold">Firma Tel :</span> {{ shipment.client?.phone || '—' }}</p>
                        <p class="mt-1 ps-4"><span class="font-semibold">Firma Adres :</span> {{ shipment.client?.address || '—' }}</p>
                        <p class="mt-1 ps-4"><span class="font-semibold">Kilo :</span> {{ kilos(shipment.weight_kg) }}</p>
                        <p v-if="shipment.notes" class="mt-1 whitespace-pre-line ps-4">
                            <span class="font-semibold">Açıklama :</span> {{ shipment.notes }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
