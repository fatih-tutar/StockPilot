<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import Modal from '@/Components/Modal.vue';
import ShipmentOrderCard from '@/Components/ShipmentOrderCard.vue';
import TextInput from '@/Components/TextInput.vue';
import ShipmentForm from '@/Pages/Shipments/Form.vue';
import { useShipmentOrders } from '@/composables/useShipmentOrders';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    columns: { type: Array, required: true },
    filters: { type: Object, required: true },
    canManage: { type: Boolean, required: true },
});

const search = ref(props.filters.search || '');
const loadingMoreInvoiced = ref(false);

const columnTone = {
    received: 'bg-sky-600 text-white',
    preparing: 'bg-amber-500 text-white',
    invoiced: 'bg-emerald-600 text-white',
};

const {
    createOpen,
    createOptions,
    createError,
    editingShipment,
    deletingShipment,
    deleteProcessing,
    openCreate,
    closeCreate,
    closeDelete,
    confirmDelete,
    runAction,
} = useShipmentOrders();

watch(search, () => {
    router.get(
        route('shipments.index'),
        { search: search.value || undefined },
        { preserveState: true, replace: true },
    );
});

const showMoreInvoiced = () => {
    if (loadingMoreInvoiced.value) {
        return;
    }

    router.get(
        route('shipments.index'),
        {
            search: search.value || undefined,
            invoiced_limit: (Number(props.filters.invoiced_limit) || 10) + 10,
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
            only: ['columns', 'filters'],
            onStart: () => {
                loadingMoreInvoiced.value = true;
            },
            onFinish: () => {
                loadingMoreInvoiced.value = false;
            },
        },
    );
};
</script>

<template>
    <Head title="Müşteri Siparişleri" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Müşteri Siparişleri
                </h2>
                <div class="flex flex-wrap items-center gap-2">
                    <Link
                        :href="route('shipments.archive')"
                        class="inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 transition hover:bg-gray-50"
                    >
                        Arşiv
                    </Link>
                    <button
                        v-if="canManage"
                        type="button"
                        class="inline-flex items-center rounded-md border border-transparent bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-gray-700"
                        @click="openCreate"
                    >
                        Yeni müşteri siparişi
                    </button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-[90rem] space-y-6 sm:px-6 lg:px-8">

                <div class="bg-white p-4 shadow-sm sm:rounded-lg">
                    <TextInput
                        v-model="search"
                        class="block w-full"
                        placeholder="Müşteri, ürün veya araç ara"
                    />
                </div>

                <div class="grid gap-4 lg:grid-cols-3">
                    <section
                        v-for="column in columns"
                        :key="column.status"
                        class="min-w-0 rounded-lg bg-gray-50 shadow-sm"
                    >
                        <header
                            class="relative rounded-t-lg px-4 py-3 text-center text-base font-semibold"
                            :class="columnTone[column.status] || 'bg-gray-700 text-white'"
                        >
                            {{ column.label }}
                            <a
                                v-if="column.status === 'invoiced'"
                                :href="route('shipments.invoiced-list')"
                                target="_blank"
                                rel="noopener noreferrer"
                                title="Ürün listesini yazdır"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-white/90 hover:text-white"
                            >
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="h-5 w-5" aria-hidden="true">
                                    <path d="M7 3.75A.75.75 0 0 1 7.75 3h8.5a.75.75 0 0 1 .75.75V7h1.25A2.75 2.75 0 0 1 21 9.75v5.5A2.75 2.75 0 0 1 18.25 18H17v2.25a.75.75 0 0 1-.75.75h-8.5a.75.75 0 0 1-.75-.75V18H5.75A2.75 2.75 0 0 1 3 15.25v-5.5A2.75 2.75 0 0 1 5.75 7H7V3.75Zm1.5 3.25h7V4.5h-7V7Zm0 8.5v4h7v-4h-7Zm8.5-4.25a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Z" />
                                </svg>
                                <span class="sr-only">Ürün listesini yazdır</span>
                            </a>
                        </header>

                        <div class="space-y-3 p-3">
                            <ShipmentOrderCard
                                v-for="shipment in column.shipments"
                                :key="shipment.id"
                                :shipment="shipment"
                                :can-manage="canManage"
                                @action="(key) => runAction(shipment, key)"
                            />

                            <div
                                v-if="column.shipments.length === 0"
                                class="rounded-md border border-dashed border-gray-300 bg-white px-3 py-8 text-center text-sm text-gray-500"
                            >
                                Sipariş yok.
                            </div>

                            <button
                                v-if="column.has_more"
                                type="button"
                                class="w-full rounded-md border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-indigo-600 transition hover:bg-indigo-50 disabled:cursor-wait disabled:opacity-60"
                                :disabled="loadingMoreInvoiced"
                                @click="showMoreInvoiced"
                            >
                                {{ loadingMoreInvoiced ? 'Yükleniyor…' : 'Devamını göster' }}
                            </button>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        <Modal :show="createOpen" max-width="3xl" @close="closeCreate">
            <ShipmentForm
                v-if="createOptions"
                :key="editingShipment?.id || 'new'"
                modal
                :shipment="editingShipment"
                :vehicles="createOptions.vehicles"
                :ship-type-options="createOptions.shipTypeOptions"
                :can-manage="canManage"
                @close="closeCreate"
            />
            <div v-else class="p-6 text-sm text-gray-500">
                {{ createError || 'Yükleniyor…' }}
            </div>
        </Modal>

        <ConfirmModal
            :show="deletingShipment !== null"
            title="Siparişi silmek istediğinize emin misiniz?"
            :message="deletingShipment
                ? `${deletingShipment.client?.name || 'Bu sipariş'} silinecek. Bu işlem geri alınamaz.`
                : ''"
            :processing="deleteProcessing"
            @close="closeDelete"
            @confirm="confirmDelete"
        />
    </AuthenticatedLayout>
</template>
