<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import FactoryOrderForm from '@/Pages/FactoryOrders/Form.vue';
import RowMenu from '@/Pages/Products/RowMenu.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { ref, watch } from 'vue';

const props = defineProps({
    orders: { type: Object, required: true },
    filters: { type: Object, required: true },
    totals: { type: Object, required: true },
    factories: { type: Array, required: true },
    statuses: { type: Array, required: true },
    destinations: { type: Array, required: true },
    canManage: { type: Boolean, required: true },
});

const search = ref(props.filters.search || '');
const factoryId = ref(props.filters.factory_id || '');
const status = ref(props.filters.status || '');
const printed = ref(props.filters.printed || '');
const receiveOrder = ref(null);
const confirmingReceive = ref(false);
const receiveForm = useForm({
    destination: 'piece',
    quantity: 1,
});

watch(
    () => props.filters,
    (filters) => {
        search.value = filters.search || '';
        factoryId.value = filters.factory_id || '';
        status.value = filters.status || '';
        printed.value = filters.printed || '';
    },
);

watch(
    [search, factoryId, status, printed],
    () => {
        const nextFactoryId = factoryId.value || '';
        const currentFactoryId = props.filters.factory_id || '';

        if (
            (search.value || '') === (props.filters.search || '')
            && String(nextFactoryId) === String(currentFactoryId)
            && (status.value || '') === (props.filters.status || '')
            && (printed.value || '') === (props.filters.printed || '')
        ) {
            return;
        }

        router.get(
            route('factory-orders.index'),
            {
                search: search.value || undefined,
                factory_id: factoryId.value || undefined,
                status: status.value || undefined,
                printed: printed.value || undefined,
            },
            { preserveState: true, replace: true },
        );
    },
    { deep: true },
);

const kilos = (value) => {
    if (value === null || value === undefined) {
        return '—';
    }

    return new Intl.NumberFormat('tr-TR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 3,
    }).format(Number(value));
};

const menuItemsFor = (order) => {
    const items = [{ name: 'edit', label: 'Düzenle' }];

    if (order.status === 'open') {
        items.push({ name: 'receive', label: 'Teslim al' });
    }

    return items;
};

const openReceive = (order) => {
    receiveOrder.value = order;
    receiveForm.clearErrors();
    receiveForm.destination = 'piece';
    receiveForm.quantity = order.quantity;
};

const closeReceive = () => {
    if (receiveForm.processing) {
        return;
    }

    confirmingReceive.value = false;
    receiveOrder.value = null;
    receiveForm.reset();
    receiveForm.clearErrors();
};

const receiveDestinationLabel = () => {
    const destination = props.destinations.find(
        (item) => item.value === receiveForm.destination,
    );

    return destination?.label || receiveForm.destination;
};

const askReceiveConfirm = () => {
    if (!receiveOrder.value) {
        return;
    }

    confirmingReceive.value = true;
};

const closeReceiveConfirm = () => {
    if (receiveForm.processing) {
        return;
    }

    confirmingReceive.value = false;
};

const receive = () => {
    if (!receiveOrder.value) {
        return;
    }

    receiveForm.transform((data) => ({
        destination: data.destination,
        quantity: Number(data.quantity),
    })).post(route('factory-orders.receive', receiveOrder.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            confirmingReceive.value = false;
            receiveOrder.value = null;
            receiveForm.reset();
            receiveForm.clearErrors();
        },
        onError: () => {
            confirmingReceive.value = false;
        },
    });
};

const selectAction = (order, name) => {
    if (name === 'edit') {
        openEditOrder(order.id);

        return;
    }

    if (name === 'receive') {
        openReceive(order);
    }
};

const createForm = useForm({
    factory_id: props.filters.factory_id || '',
});

watch(factoryId, (value) => {
    createForm.factory_id = value || '';
});

const printForm = () => {
    createForm.factory_id = factoryId.value;
    createForm.post(route('factory-order-forms.store'));
};

const formOpen = ref(false);
const formPayload = ref(null);
const formError = ref('');

const openCreateOrder = async () => {
    formPayload.value = null;
    formOpen.value = true;
    formError.value = '';

    try {
        const { data } = await axios.get(route('factory-orders.form-data'));
        formPayload.value = data;
    } catch {
        formError.value = 'Form yüklenemedi.';
    }
};

const openEditOrder = async (orderId) => {
    formPayload.value = null;
    formOpen.value = true;
    formError.value = '';

    try {
        const { data } = await axios.get(route('factory-orders.editor', orderId));
        formPayload.value = data;
    } catch {
        formError.value = 'Form yüklenemedi.';
    }
};

const closeOrderForm = () => {
    formOpen.value = false;
};
</script>

<template>
    <Head title="Fabrika siparişleri" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Fabrika siparişleri
                </h2>
                <div class="flex items-center gap-3">
                    <Link
                        :href="route('factory-order-forms.index', { factory_id: factoryId || undefined })"
                        class="text-sm text-gray-600 hover:text-gray-900"
                    >
                        Form arşivi
                    </Link>
                    <button
                        v-if="canManage"
                        type="button"
                        class="inline-flex items-center rounded-md border border-transparent bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-gray-700"
                        @click="openCreateOrder"
                    >
                        Yeni fabrika siparişi
                    </button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">

                <div class="grid gap-4 bg-white p-4 shadow-sm sm:rounded-lg md:grid-cols-4">
                    <div>
                        <InputLabel for="factory" value="Fabrika" />
                        <select
                            id="factory"
                            v-model="factoryId"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Tümü</option>
                            <option
                                v-for="factory in factories"
                                :key="factory.id"
                                :value="factory.id"
                            >
                                {{ factory.name }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <InputLabel for="status" value="Durum" />
                        <select
                            id="status"
                            v-model="status"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Tümü</option>
                            <option
                                v-for="item in statuses"
                                :key="item.value"
                                :value="item.value"
                            >
                                {{ item.label }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <InputLabel for="printed" value="Form" />
                        <select
                            id="printed"
                            v-model="printed"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Tümü</option>
                            <option value="no">Forma girmemiş</option>
                            <option value="yes">Formda</option>
                        </select>
                    </div>
                    <div>
                        <InputLabel for="search" value="Ara" />
                        <TextInput
                            id="search"
                            v-model="search"
                            class="mt-1 block w-full"
                            placeholder="Ürün veya ilgili kişi"
                        />
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 text-sm text-gray-700">
                    <div>
                        Toplam {{ totals.pieces }} adet, {{ kilos(totals.kilos) }} kg
                    </div>
                    <button
                        v-if="canManage"
                        type="button"
                        class="rounded-md bg-white px-4 py-2 text-xs font-semibold uppercase tracking-widest text-gray-700 shadow-sm ring-1 ring-gray-300 hover:bg-gray-50 disabled:opacity-50"
                        :disabled="!factoryId || createForm.processing"
                        @click="printForm"
                    >
                        Forma girmeyenleri yazdır
                    </button>
                </div>

                <div class="overflow-x-auto bg-white shadow-sm sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50">
                            <tr>
                                <th v-if="canManage" class="w-10 px-2 py-3">
                                    <span class="sr-only">İşlemler</span>
                                </th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Ürün</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Fabrika</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-600">Adet</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Boy</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-600">Palet</th>
                                <th class="px-4 py-3 text-right font-medium text-gray-600">Kg</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Termin</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Hazırlayan</th>
                                <th class="px-4 py-3 text-left font-medium text-gray-600">Durum</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr v-for="order in orders.data" :key="order.id">
                                <td v-if="canManage" class="px-2 py-2">
                                    <RowMenu
                                        :items="menuItemsFor(order)"
                                        @select="selectAction(order, $event)"
                                    />
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900">{{ order.product_name }}</div>
                                    <div class="text-xs text-gray-500">
                                        {{ order.contact_name || '—' }}
                                        <span v-if="order.factory_order_form_id"> · Form {{ order.factory_order_form_id }}</span>
                                        <span v-else> · Forma girmedi</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-gray-700">{{ order.factory?.name || '—' }}</td>
                                <td class="px-4 py-3 text-right text-gray-700">{{ order.quantity }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ order.length || '—' }}</td>
                                <td class="px-4 py-3 text-right text-gray-700">{{ order.pallet_count }}</td>
                                <td class="px-4 py-3 text-right text-gray-700">{{ kilos(order.estimated_kg) }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ order.due_on || '—' }}</td>
                                <td class="px-4 py-3 text-gray-700">{{ order.prepared_by?.name || '—' }}</td>
                                <td class="px-4 py-3">
                                    <span
                                        class="rounded-full px-2 py-0.5 text-xs font-medium"
                                        :class="order.status === 'open' ? 'bg-amber-100 text-amber-800' : 'bg-green-100 text-green-800'"
                                    >
                                        {{ order.status_label }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="orders.data.length === 0">
                                <td :colspan="canManage ? 10 : 9" class="px-4 py-8 text-center text-gray-500">
                                    Fabrika siparişi bulunamadı.
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <div
                        v-if="orders.links?.length > 3"
                        class="flex flex-wrap gap-2 border-t border-gray-100 px-4 py-3"
                    >
                        <Link
                            v-for="link in orders.links"
                            :key="link.label"
                            :href="link.url || '#'"
                            class="rounded border px-3 py-1 text-xs"
                            :class="link.active ? 'border-gray-800 bg-gray-800 text-white' : 'border-gray-200 text-gray-700'"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="receiveOrder !== null && !confirmingReceive" max-width="lg" @close="closeReceive">
            <form
                v-if="receiveOrder"
                class="space-y-5 p-6"
                @submit.prevent="askReceiveConfirm"
            >
                <div>
                    <p class="text-xl font-semibold text-gray-900">Teslim al</p>
                    <h2 class="mt-1 text-2xl font-semibold leading-snug text-gray-900">
                        {{ receiveOrder.product_name }}
                    </h2>
                </div>

                <div>
                    <InputLabel for="receive_destination" value="Stok yeri" />
                    <select
                        id="receive_destination"
                        v-model="receiveForm.destination"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                    >
                        <option
                            v-for="destination in destinations"
                            :key="destination.value"
                            :value="destination.value"
                        >
                            {{ destination.label }}
                        </option>
                    </select>
                    <InputError class="mt-2" :message="receiveForm.errors.destination" />
                </div>

                <div>
                    <InputLabel for="receive_quantity" value="Teslim alınan adet" />
                    <TextInput
                        id="receive_quantity"
                        v-model="receiveForm.quantity"
                        type="number"
                        min="1"
                        class="mt-1 block w-full"
                    />
                    <InputError class="mt-2" :message="receiveForm.errors.quantity" />
                </div>

                <div class="flex justify-end gap-3">
                    <SecondaryButton type="button" @click="closeReceive">İptal</SecondaryButton>
                    <PrimaryButton :disabled="receiveForm.processing">Teslim al</PrimaryButton>
                </div>
            </form>
        </Modal>

        <Modal :show="formOpen" max-width="2xl" @close="closeOrderForm">
            <FactoryOrderForm
                v-if="formPayload"
                :key="formPayload.order?.id || 'new'"
                modal
                :order="formPayload.order"
                :factories="formPayload.factories"
                :users="formPayload.users"
                :products="formPayload.products"
                :filters="formPayload.filters"
                :selected-factory-id="formPayload.selectedFactoryId"
                @close="closeOrderForm"
            />
            <div v-else class="p-6 text-sm text-gray-500">
                {{ formError || 'Yükleniyor…' }}
            </div>
        </Modal>

        <ConfirmModal
            :show="confirmingReceive"
            title="Siparişi teslim almak istediğinize emin misiniz?"
            :message="receiveOrder
                ? `${receiveOrder.product_name || 'Bu sipariş'} · ${receiveForm.quantity} adet · ${receiveDestinationLabel()}`
                : ''"
            confirm-label="Teslim al"
            :danger="false"
            :processing="receiveForm.processing"
            @close="closeReceiveConfirm"
            @confirm="receive"
        />
    </AuthenticatedLayout>
</template>
