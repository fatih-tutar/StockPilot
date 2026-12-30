<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import FactoryOrderCard from '@/Components/FactoryOrderCard.vue';
import ShipmentOrderCard from '@/Components/ShipmentOrderCard.vue';
import Actions from '@/Pages/Products/Actions.vue';
import Editor from '@/Pages/Products/Editor.vue';
import RowMenu from '@/Pages/Products/RowMenu.vue';
import StockForm from '@/Pages/Products/StockForm.vue';
import FactoryOrderForm from '@/Pages/FactoryOrders/Form.vue';
import ShipmentForm from '@/Pages/Shipments/Form.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useShipmentOrders } from '@/composables/useShipmentOrders';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, reactive, ref, watch } from 'vue';

const props = defineProps({
    lowStockProducts: { type: Array, default: () => [] },
    factories: { type: Array, default: () => [] },
    vehicles: { type: Array, default: () => [] },
    staff: { type: Array, default: () => [] },
    openQuotes: { type: Array, default: () => [] },
    shipmentTabs: { type: Array, default: () => [] },
    factoryOrderTabs: { type: Array, default: () => [] },
    factoryOrderDestinations: { type: Array, default: () => [] },
    recentMovements: { type: Array, default: () => [] },
    upcomingWorkTasks: { type: Array, default: () => [] },
    panelPageSize: { type: Number, default: 4 },
    can: { type: Object, required: true },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const columns = computed(() => page.props.auth?.user?.columns ?? {});

const openForm = ref(null);
const openedProduct = ref(null);
const editor = ref(null);
const activities = ref(null);
const detailLoading = ref(false);
let detailRequest = 0;

const openProduct = computed(() => {
    if (!openForm.value) {
        return null;
    }

    return props.lowStockProducts.find((item) => item.id === openForm.value.id) ?? openedProduct.value;
});

const closeAction = () => {
    openForm.value = null;
    openedProduct.value = null;
    editor.value = null;
    activities.value = null;
};

const selectAction = async (product, name) => {
    if (openForm.value?.id === product.id && openForm.value?.name === name) {
        closeAction();

        return;
    }

    openForm.value = { id: product.id, name };
    openedProduct.value = product;
    editor.value = null;
    activities.value = null;

    if (name !== 'edit' && name !== 'activity') {
        return;
    }

    const requestId = ++detailRequest;
    detailLoading.value = true;

    try {
        const { data } = await axios.get(route(name === 'edit' ? 'products.editor' : 'products.activities', product.id));

        if (requestId !== detailRequest || openForm.value?.id !== product.id || openForm.value?.name !== name) {
            return;
        }

        if (name === 'edit') {
            editor.value = data;
        } else {
            activities.value = data;
        }
    } finally {
        if (requestId === detailRequest) {
            detailLoading.value = false;
        }
    }
};

const columnTone = {
    received: 'bg-sky-600 text-white',
    preparing: 'bg-amber-500 text-white',
    invoiced: 'bg-emerald-600 text-white',
};

const factoryColumnTone = {
    open: 'bg-amber-500 text-white',
    received: 'bg-emerald-600 text-white',
};

const pageSize = computed(() => Math.max(1, Number(props.panelPageSize) || 4));

const visibleCounts = reactive({
    lowStock: pageSize.value,
    quotes: pageSize.value,
    tasks: pageSize.value,
    movements: pageSize.value,
    shipments: {},
    factoryOrders: {},
});

const syncShipmentCounts = () => {
    for (const tab of props.shipmentTabs) {
        if (visibleCounts.shipments[tab.status] === undefined) {
            visibleCounts.shipments[tab.status] = pageSize.value;
        }
    }
};

const syncFactoryOrderCounts = () => {
    for (const tab of props.factoryOrderTabs) {
        if (visibleCounts.factoryOrders[tab.status] === undefined) {
            visibleCounts.factoryOrders[tab.status] = pageSize.value;
        }
    }
};

syncShipmentCounts();
syncFactoryOrderCounts();

watch(
    () => props.shipmentTabs.map((tab) => tab.status).join(','),
    () => syncShipmentCounts(),
);

watch(
    () => props.factoryOrderTabs.map((tab) => tab.status).join(','),
    () => syncFactoryOrderCounts(),
);

watch(pageSize, (size) => {
    visibleCounts.lowStock = Math.max(visibleCounts.lowStock, size);
    visibleCounts.quotes = Math.max(visibleCounts.quotes, size);
    visibleCounts.tasks = Math.max(visibleCounts.tasks, size);
    visibleCounts.movements = Math.max(visibleCounts.movements, size);
    for (const status of Object.keys(visibleCounts.shipments)) {
        visibleCounts.shipments[status] = Math.max(visibleCounts.shipments[status], size);
    }
    for (const status of Object.keys(visibleCounts.factoryOrders)) {
        visibleCounts.factoryOrders[status] = Math.max(visibleCounts.factoryOrders[status], size);
    }
});

const shownShipments = (tab) => (tab.shipments || []).slice(0, visibleCounts.shipments[tab.status] || pageSize.value);
const canShowMoreShipments = (tab) => (visibleCounts.shipments[tab.status] || 0) < (tab.shipments?.length || 0);
const showMoreShipments = (status) => {
    visibleCounts.shipments[status] = (visibleCounts.shipments[status] || pageSize.value) + pageSize.value;
};

const shownFactoryOrders = (tab) => (tab.orders || []).slice(0, visibleCounts.factoryOrders[tab.status] || pageSize.value);
const canShowMoreFactoryOrders = (tab) => (visibleCounts.factoryOrders[tab.status] || 0) < (tab.orders?.length || 0);
const showMoreFactoryOrders = (status) => {
    visibleCounts.factoryOrders[status] = (visibleCounts.factoryOrders[status] || pageSize.value) + pageSize.value;
};

const factoryReceiveOrder = ref(null);
const confirmingFactoryReceive = ref(false);
const factoryReceiveForm = useForm({
    destination: 'piece',
    quantity: 1,
});
const factoryFormOpen = ref(false);
const factoryFormPayload = ref(null);
const factoryFormError = ref('');

const openFactoryReceive = (order) => {
    factoryReceiveOrder.value = order;
    factoryReceiveForm.clearErrors();
    factoryReceiveForm.destination = 'piece';
    factoryReceiveForm.quantity = order.quantity;
};

const closeFactoryReceive = () => {
    if (factoryReceiveForm.processing) {
        return;
    }

    confirmingFactoryReceive.value = false;
    factoryReceiveOrder.value = null;
    factoryReceiveForm.reset();
    factoryReceiveForm.clearErrors();
};

const factoryReceiveDestinationLabel = () => {
    const destination = props.factoryOrderDestinations.find(
        (item) => item.value === factoryReceiveForm.destination,
    );

    return destination?.label || factoryReceiveForm.destination;
};

const askFactoryReceiveConfirm = () => {
    if (!factoryReceiveOrder.value) {
        return;
    }

    confirmingFactoryReceive.value = true;
};

const closeFactoryReceiveConfirm = () => {
    if (factoryReceiveForm.processing) {
        return;
    }

    confirmingFactoryReceive.value = false;
};

const cloneFactoryOrderTabs = (tabs) => tabs.map((tab) => ({
    ...tab,
    orders: [...(tab.orders || [])],
}));

const localFactoryOrderTabs = ref(cloneFactoryOrderTabs(props.factoryOrderTabs));

watch(
    () => props.factoryOrderTabs,
    (tabs) => {
        localFactoryOrderTabs.value = cloneFactoryOrderTabs(tabs);
    },
    { deep: true },
);

const moveReceivedOrderToTop = (order) => {
    localFactoryOrderTabs.value = localFactoryOrderTabs.value.map((tab) => {
        if (tab.status === 'open') {
            return {
                ...tab,
                orders: tab.orders.filter((item) => item.id !== order.id),
            };
        }

        if (tab.status === 'received') {
            const remaining = tab.orders.filter((item) => item.id !== order.id);

            return {
                ...tab,
                orders: [
                    {
                        ...order,
                        status: 'received',
                        status_label: 'Teslim alındı',
                    },
                    ...remaining,
                ],
            };
        }

        return tab;
    });
};

const receiveFactoryOrder = () => {
    if (!factoryReceiveOrder.value) {
        return;
    }

    const receivedOrder = factoryReceiveOrder.value;

    factoryReceiveForm.transform((data) => ({
        destination: data.destination,
        quantity: Number(data.quantity),
    })).post(route('factory-orders.receive', receivedOrder.id), {
        preserveScroll: true,
        onSuccess: (page) => {
            if (page?.props?.flash?.error) {
                confirmingFactoryReceive.value = false;

                return;
            }

            moveReceivedOrderToTop(receivedOrder);
            confirmingFactoryReceive.value = false;
            factoryReceiveOrder.value = null;
            factoryReceiveForm.reset();
            factoryReceiveForm.clearErrors();
            router.reload({
                only: ['factoryOrderTabs', 'lowStockProducts', 'recentMovements'],
                preserveScroll: true,
            });
        },
        onError: () => {
            confirmingFactoryReceive.value = false;
        },
    });
};

const openFactoryOrderEdit = async (orderId) => {
    factoryFormPayload.value = null;
    factoryFormOpen.value = true;
    factoryFormError.value = '';

    try {
        const { data } = await axios.get(route('factory-orders.editor', orderId));
        factoryFormPayload.value = data;
    } catch {
        factoryFormError.value = 'Form yüklenemedi.';
    }
};

const closeFactoryOrderForm = () => {
    factoryFormOpen.value = false;
};

const selectFactoryOrderAction = (order, name) => {
    if (name === 'edit') {
        openFactoryOrderEdit(order.id);

        return;
    }

    if (name === 'receive') {
        openFactoryReceive(order);
    }
};

const shownLowStock = computed(() => props.lowStockProducts.slice(0, visibleCounts.lowStock));
const shownQuotes = computed(() => props.openQuotes.slice(0, visibleCounts.quotes));
const shownTasks = computed(() => props.upcomingWorkTasks.slice(0, visibleCounts.tasks));
const shownMovements = computed(() => props.recentMovements.slice(0, visibleCounts.movements));

const {
    createOpen,
    createOptions,
    createError,
    editingShipment,
    deletingShipment,
    deleteProcessing,
    closeCreate,
    closeDelete,
    confirmDelete,
    runAction,
} = useShipmentOrders();

const formatMoney = (amount, currency = 'TRY') =>
    new Intl.NumberFormat('tr-TR', {
        style: 'currency',
        currency,
        maximumFractionDigits: 2,
    }).format(amount ?? 0);

const movementTypeLabel = (type) => {
    const labels = {
        adjustment: 'Düzeltme',
        in: 'Giriş',
        out: 'Çıkış',
    };
    return labels[type] || type;
};
</script>

<template>
    <Head title="Panel" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Panel
                </h2>
                <p class="text-sm text-gray-600">
                    {{ user?.name }} · {{ user?.email }}
                </p>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-[90rem] space-y-6 sm:px-6 lg:px-8">

                <div class="grid gap-4 lg:grid-cols-6">
                    <section
                        v-if="can.shipments"
                        class="overflow-hidden bg-white shadow-sm sm:rounded-lg lg:col-span-6"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-3">
                            <h3 class="text-xl font-semibold leading-tight text-gray-900">Müşteri Siparişleri</h3>
                            <div class="flex items-center gap-3 text-sm">
                                <Link
                                    :href="route('shipments.archive')"
                                    class="text-indigo-600 hover:text-indigo-800"
                                >
                                    Arşiv
                                </Link>
                                <Link
                                    :href="route('shipments.index')"
                                    class="text-indigo-600 hover:text-indigo-800"
                                >
                                    Tümü
                                </Link>
                            </div>
                        </div>

                        <div class="grid gap-3 p-3 lg:grid-cols-3">
                            <div
                                v-for="tab in shipmentTabs"
                                :key="tab.status"
                                class="min-w-0 rounded-lg bg-gray-50 shadow-sm"
                            >
                                <header
                                    class="relative rounded-t-lg px-3 py-2.5 text-center text-base font-semibold"
                                    :class="columnTone[tab.status] || 'bg-gray-700 text-white'"
                                >
                                    {{ tab.label }}
                                    <span class="ms-1 opacity-80">({{ tab.shipments.length }})</span>
                                    <a
                                        v-if="tab.status === 'invoiced'"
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

                                <div class="space-y-2 p-2.5">
                                    <ShipmentOrderCard
                                        v-for="shipment in shownShipments(tab)"
                                        :key="shipment.id"
                                        :shipment="shipment"
                                        :can-manage="can.shipments_manage"
                                        @action="(key) => runAction(shipment, key)"
                                    />

                                    <div
                                        v-if="tab.shipments.length === 0"
                                        class="rounded-md border border-dashed border-gray-300 bg-white px-3 py-6 text-center text-sm text-gray-500"
                                    >
                                        Sipariş yok.
                                    </div>

                                    <button
                                        v-if="canShowMoreShipments(tab)"
                                        type="button"
                                        class="w-full rounded-md border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-indigo-600 transition hover:bg-indigo-50"
                                        @click="showMoreShipments(tab.status)"
                                    >
                                        Devamını göster
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section
                        v-if="can.stock"
                        class="min-w-0 overflow-hidden bg-white shadow-sm sm:rounded-lg"
                        :class="can.factory_orders ? 'lg:col-span-2' : 'lg:col-span-3'"
                    >
                        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                            <h3 class="text-xl font-semibold leading-tight text-gray-900">Stoğu Düşük Ürünler</h3>
                            <Link
                                :href="route('products.index', columns.piece ? { sort: 'quantity_piece_asc' } : {})"
                                class="text-sm text-indigo-600 hover:text-indigo-800"
                            >
                                Tümü
                            </Link>
                        </div>
                        <ul class="divide-y divide-gray-100 text-base">
                            <li
                                v-for="product in shownLowStock"
                                :key="product.id"
                                class="flex items-center gap-3 px-4 py-2.5"
                            >
                                <RowMenu
                                    :actions="product.actions || []"
                                    :can-stock="can.stock_manage"
                                    @select="selectAction(product, $event)"
                                />
                                <div class="min-w-0 flex-1">
                                    <Link
                                        :href="route('products.edit', product.id)"
                                        class="text-lg font-semibold leading-snug text-gray-900 hover:text-indigo-700"
                                    >
                                        {{ product.name }}
                                    </Link>
                                    <p class="text-sm text-gray-500">
                                        {{ product.category_name || 'Kategori yok' }}
                                        · eşik {{ product.low_stock_threshold }}
                                    </p>
                                </div>
                                <div v-if="columns.piece || columns.pallet" class="text-right">
                                    <p v-if="columns.piece" class="text-lg font-semibold text-amber-800">
                                        {{ product.quantity_piece }} adet
                                    </p>
                                    <p v-if="columns.pallet" class="text-sm text-gray-500">
                                        {{ product.quantity_pallet }} palet
                                    </p>
                                </div>
                            </li>
                            <li
                                v-if="lowStockProducts.length === 0"
                                class="px-4 py-4 text-center text-gray-500"
                            >
                                Düşük stoklu ürün yok.
                            </li>
                        </ul>
                        <div
                            v-if="visibleCounts.lowStock < lowStockProducts.length"
                            class="border-t border-gray-100 p-2"
                        >
                            <button
                                type="button"
                                class="w-full rounded-md px-3 py-2 text-sm font-medium text-indigo-600 transition hover:bg-indigo-50"
                                @click="visibleCounts.lowStock += pageSize"
                            >
                                Devamını göster
                            </button>
                        </div>
                    </section>

                    <section
                        v-if="can.factory_orders"
                        class="min-w-0 overflow-hidden bg-white shadow-sm sm:rounded-lg"
                        :class="can.stock ? 'lg:col-span-4' : 'lg:col-span-3'"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-4 py-3">
                            <h3 class="text-xl font-semibold leading-tight text-gray-900">Fabrika Siparişleri</h3>
                            <Link
                                :href="route('factory-orders.index')"
                                class="text-sm text-indigo-600 hover:text-indigo-800"
                            >
                                Tümü
                            </Link>
                        </div>

                        <div class="grid gap-3 p-3 lg:grid-cols-2">
                            <div
                                v-for="tab in localFactoryOrderTabs"
                                :key="tab.status"
                                class="min-w-0 rounded-lg bg-gray-50 shadow-sm"
                            >
                                <header
                                    class="rounded-t-lg px-3 py-2.5 text-center text-base font-semibold"
                                    :class="factoryColumnTone[tab.status] || 'bg-gray-700 text-white'"
                                >
                                    {{ tab.status === 'received' ? 'Teslim Alındı' : tab.label }}
                                    <span class="ms-1 opacity-80">({{ tab.orders.length }})</span>
                                </header>

                                <div class="space-y-2 p-2.5">
                                    <FactoryOrderCard
                                        v-for="order in shownFactoryOrders(tab)"
                                        :key="order.id"
                                        :order="order"
                                        :can-manage="can.factory_orders_manage"
                                        @select="selectFactoryOrderAction(order, $event)"
                                    />

                                    <div
                                        v-if="tab.orders.length === 0"
                                        class="rounded-md border border-dashed border-gray-300 bg-white px-3 py-6 text-center text-sm text-gray-500"
                                    >
                                        Sipariş yok.
                                    </div>

                                    <button
                                        v-if="canShowMoreFactoryOrders(tab)"
                                        type="button"
                                        class="w-full rounded-md border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-indigo-600 transition hover:bg-indigo-50"
                                        @click="showMoreFactoryOrders(tab.status)"
                                    >
                                        Devamını göster
                                    </button>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section
                        v-if="can.quotes"
                        class="overflow-hidden bg-white shadow-sm sm:rounded-lg lg:col-span-3"
                    >
                        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                            <h3 class="text-xl font-semibold leading-tight text-gray-900">Açık Teklifler</h3>
                            <Link
                                :href="route('quotes.index')"
                                class="text-sm text-indigo-600 hover:text-indigo-800"
                            >
                                Tümü
                            </Link>
                        </div>
                        <ul class="divide-y divide-gray-100 text-base">
                            <li
                                v-for="quote in shownQuotes"
                                :key="quote.id"
                                class="flex items-center justify-between gap-3 px-4 py-2.5"
                            >
                                <div class="min-w-0 flex-1">
                                    <Link
                                        :href="route('quotes.edit', quote.id)"
                                        class="text-lg font-semibold text-gray-900 hover:text-indigo-700"
                                    >
                                        {{ quote.number }}
                                    </Link>
                                    <p
                                        class="truncate text-sm text-gray-500"
                                        :title="quote.client_name || ''"
                                    >
                                        {{ quote.client_name || '—' }}
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        {{ quote.status_label }}
                                        · {{ quote.quote_date }}
                                    </p>
                                </div>
                                <p class="shrink-0 text-lg font-semibold text-gray-900">
                                    {{ formatMoney(quote.total, quote.currency) }}
                                </p>
                            </li>
                            <li
                                v-if="openQuotes.length === 0"
                                class="px-4 py-4 text-center text-gray-500"
                            >
                                Açık teklif yok.
                            </li>
                        </ul>
                        <div
                            v-if="visibleCounts.quotes < openQuotes.length"
                            class="border-t border-gray-100 p-2"
                        >
                            <button
                                type="button"
                                class="w-full rounded-md px-3 py-2 text-sm font-medium text-indigo-600 transition hover:bg-indigo-50"
                                @click="visibleCounts.quotes += pageSize"
                            >
                                Devamını göster
                            </button>
                        </div>
                    </section>

                    <section
                        v-if="can.work_tasks"
                        class="overflow-hidden bg-white shadow-sm sm:rounded-lg lg:col-span-3"
                    >
                        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                            <h3 class="text-xl font-semibold leading-tight text-gray-900">Önümüzdeki İşler</h3>
                            <Link
                                :href="route('work-tasks.index')"
                                class="text-sm text-indigo-600 hover:text-indigo-800"
                            >
                                Tümü
                            </Link>
                        </div>
                        <ul class="divide-y divide-gray-100 text-sm">
                            <li
                                v-for="task in shownTasks"
                                :key="task.id"
                                class="flex items-center justify-between gap-3 px-4 py-2"
                            >
                                <Link
                                    :href="route('work-tasks.index')"
                                    class="font-medium text-gray-900 hover:text-indigo-700"
                                >
                                    {{ task.title }}
                                </Link>
                                <p
                                    class="shrink-0 text-xs"
                                    :class="task.is_overdue ? 'font-medium text-red-700' : 'text-gray-500'"
                                >
                                    {{ task.due_on }}
                                </p>
                            </li>
                            <li
                                v-if="upcomingWorkTasks.length === 0"
                                class="px-4 py-4 text-center text-gray-500"
                            >
                                Önümüzdeki 30 günde açık iş yok.
                            </li>
                        </ul>
                        <div
                            v-if="visibleCounts.tasks < upcomingWorkTasks.length"
                            class="border-t border-gray-100 p-2"
                        >
                            <button
                                type="button"
                                class="w-full rounded-md px-3 py-2 text-sm font-medium text-indigo-600 transition hover:bg-indigo-50"
                                @click="visibleCounts.tasks += pageSize"
                            >
                                Devamını göster
                            </button>
                        </div>
                    </section>

                    <section
                        v-if="can.stock"
                        class="overflow-hidden bg-white shadow-sm sm:rounded-lg lg:col-span-3"
                    >
                        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                            <h3 class="text-xl font-semibold leading-tight text-gray-900">Son Stok Hareketleri</h3>
                            <Link
                                :href="route('products.index')"
                                class="text-sm text-indigo-600 hover:text-indigo-800"
                            >
                                Ürünler
                            </Link>
                        </div>
                        <ul class="divide-y divide-gray-100 text-base">
                            <li
                                v-for="movement in shownMovements"
                                :key="movement.id"
                                class="px-4 py-2.5"
                            >
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-lg font-semibold text-gray-900">
                                        {{ movement.product_name || 'Ürün' }}
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        {{ movementTypeLabel(movement.type) }}
                                    </p>
                                </div>
                                <p class="mt-1 text-sm text-gray-500">
                                    <span v-if="columns.piece">adet {{ movement.quantity_piece_delta }}</span>
                                    <span v-if="columns.piece && columns.pallet"> · </span>
                                    <span v-if="columns.pallet">palet {{ movement.quantity_pallet_delta }}</span>
                                    <span v-if="movement.user_name">
                                        · {{ movement.user_name }}
                                    </span>
                                </p>
                            </li>
                            <li
                                v-if="recentMovements.length === 0"
                                class="px-4 py-4 text-center text-gray-500"
                            >
                                Henüz stok hareketi yok.
                            </li>
                        </ul>
                        <div
                            v-if="visibleCounts.movements < recentMovements.length"
                            class="border-t border-gray-100 p-2"
                        >
                            <button
                                type="button"
                                class="w-full rounded-md px-3 py-2 text-sm font-medium text-indigo-600 transition hover:bg-indigo-50"
                                @click="visibleCounts.movements += pageSize"
                            >
                                Devamını göster
                            </button>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        <Modal :show="openForm !== null" max-width="2xl" @close="closeAction">
            <Actions
                v-if="openProduct && ['offer', 'order', 'ship'].includes(openForm.name)"
                :key="openProduct.id + openForm.name"
                :product="openProduct"
                :actions="openProduct.actions || []"
                :factories="factories"
                :vehicles="vehicles"
                :staff="staff"
                :buttons="false"
                :modal="true"
                :active="openForm.name"
                @close="closeAction"
            />
            <StockForm
                v-else-if="openForm.name === 'stock' && openProduct"
                :key="'stock-' + openProduct.id"
                :product="openProduct"
                @close="closeAction"
            />
            <Editor
                v-else-if="openForm.name === 'edit' && editor"
                :key="editor.product.id"
                :product="editor.product"
                :categories="editor.categories"
                :fields="editor.fields"
                :factories="editor.factories"
                :can-manage="editor.canManage"
                modal
                @close="closeAction"
            />
            <div
                v-else-if="openForm.name === 'activity' && activities"
                class="max-h-[80vh] overflow-y-auto p-6"
            >
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-xl font-semibold text-gray-900">Son hareketler</p>
                        <h2 class="mt-1 text-2xl font-semibold leading-snug text-gray-900">{{ openProduct?.name }}</h2>
                    </div>
                    <Link
                        v-if="openProduct"
                        :href="route('stock-activities.index', { product_id: openProduct.id })"
                        class="text-sm text-indigo-700 hover:text-indigo-900"
                    >
                        Tüm işlemler
                    </Link>
                </div>
                <ul class="mt-6 space-y-3 text-sm">
                    <li
                        v-for="activity in activities"
                        :key="activity.id"
                        class="rounded border border-gray-100 px-3 py-2"
                    >
                        <div class="font-medium text-gray-900">
                            {{ activity.place }}
                            · {{ activity.previous_quantity }} → {{ activity.new_quantity }}
                            · fark {{ activity.difference > 0 ? `+${activity.difference}` : activity.difference }}
                        </div>
                        <div class="text-xs text-gray-500">
                            {{ activity.recorded_at }}
                            <span v-if="activity.user">
                                · {{ activity.user.name }}
                            </span>
                        </div>
                        <div v-if="activity.note" class="text-xs text-gray-600">
                            {{ activity.note }}
                        </div>
                    </li>
                    <li v-if="activities.length === 0" class="text-gray-500">
                        Henüz hareket yok.
                    </li>
                </ul>
                <div class="mt-6 flex justify-end">
                    <SecondaryButton type="button" @click="closeAction">Kapat</SecondaryButton>
                </div>
            </div>
            <div v-else class="p-6 text-sm text-gray-500">
                {{ detailLoading ? 'Yükleniyor...' : 'Kayıt açılamadı.' }}
            </div>
        </Modal>

        <Modal :show="createOpen" max-width="3xl" @close="closeCreate">
            <ShipmentForm
                v-if="createOptions"
                :key="editingShipment?.id || 'new'"
                modal
                :shipment="editingShipment"
                :vehicles="createOptions.vehicles"
                :ship-type-options="createOptions.shipTypeOptions"
                :can-manage="can.shipments_manage"
                @close="closeCreate"
            />
            <div v-else class="p-6 text-sm text-gray-500">
                {{ createError || 'Yükleniyor…' }}
            </div>
        </Modal>

        <Modal :show="factoryReceiveOrder !== null && !confirmingFactoryReceive" max-width="lg" @close="closeFactoryReceive">
            <form
                v-if="factoryReceiveOrder"
                class="space-y-5 p-6"
                @submit.prevent="askFactoryReceiveConfirm"
            >
                <div>
                    <p class="text-xl font-semibold text-gray-900">Teslim al</p>
                    <h2 class="mt-1 text-2xl font-semibold leading-snug text-gray-900">
                        {{ factoryReceiveOrder.product_name }}
                    </h2>
                </div>

                <div>
                    <InputLabel for="dashboard_receive_destination" value="Stok yeri" />
                    <select
                        id="dashboard_receive_destination"
                        v-model="factoryReceiveForm.destination"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option
                            v-for="destination in factoryOrderDestinations"
                            :key="destination.value"
                            :value="destination.value"
                        >
                            {{ destination.label }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="factoryReceiveForm.errors.destination" />
                </div>

                <div>
                    <InputLabel for="dashboard_receive_quantity" value="Teslim alınan adet" />
                    <TextInput
                        id="dashboard_receive_quantity"
                        v-model="factoryReceiveForm.quantity"
                        type="number"
                        min="1"
                        class="mt-1 block w-full"
                    />
                    <InputError class="mt-2" :message="factoryReceiveForm.errors.quantity" />
                </div>

                <div class="flex justify-end gap-3">
                    <SecondaryButton type="button" @click="closeFactoryReceive">İptal</SecondaryButton>
                    <PrimaryButton :disabled="factoryReceiveForm.processing">Teslim al</PrimaryButton>
                </div>
            </form>
        </Modal>

        <Modal :show="factoryFormOpen" max-width="2xl" @close="closeFactoryOrderForm">
            <FactoryOrderForm
                v-if="factoryFormPayload"
                :key="factoryFormPayload.order?.id || 'new'"
                modal
                :order="factoryFormPayload.order"
                :factories="factoryFormPayload.factories"
                :users="factoryFormPayload.users"
                :products="factoryFormPayload.products"
                :filters="factoryFormPayload.filters"
                :selected-factory-id="factoryFormPayload.selectedFactoryId"
                @close="closeFactoryOrderForm"
            />
            <div v-else class="p-6 text-sm text-gray-500">
                {{ factoryFormError || 'Yükleniyor…' }}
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

        <ConfirmModal
            :show="confirmingFactoryReceive"
            title="Siparişi teslim almak istediğinize emin misiniz?"
            :message="factoryReceiveOrder
                ? `${factoryReceiveOrder.product_name || 'Bu sipariş'} · ${factoryReceiveForm.quantity} adet · ${factoryReceiveDestinationLabel()}`
                : ''"
            confirm-label="Teslim al"
            :danger="false"
            :processing="factoryReceiveForm.processing"
            @close="closeFactoryReceiveConfirm"
            @confirm="receiveFactoryOrder"
        />
    </AuthenticatedLayout>
</template>
