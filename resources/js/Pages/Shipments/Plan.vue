<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmModal from '@/Components/ConfirmModal.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { ref } from 'vue';

const props = defineProps({
    planDate: { type: String, required: true },
    vehicles: { type: Array, required: true },
    canManage: { type: Boolean, required: true },
});

const expandedId = ref(null);
const noteDrafts = ref({});
const addingVehicle = ref(null);
const removingShipment = ref(null);
const clearingVehicle = ref(null);
const removeProcessing = ref(false);
const clearProcessing = ref(false);

const form = useForm({
    client_id: '',
    vehicle_id: '',
    weight_kg: '',
    notes: '',
});

const clientName = ref('');
const chosenClient = ref('');
const clientOptions = ref([]);
const clientOpen = ref(false);
let clientTimer = null;
let clientRequest = 0;

const kilos = (value) => {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    return new Intl.NumberFormat('tr-TR', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 3,
    }).format(Number(value));
};

const toggleDetails = (shipment) => {
    if (expandedId.value === shipment.id) {
        expandedId.value = null;

        return;
    }

    expandedId.value = shipment.id;
    noteDrafts.value[shipment.id] = shipment.notes || '';
};

const openAdd = (vehicle) => {
    addingVehicle.value = vehicle;
    form.reset();
    form.clearErrors();
    form.vehicle_id = vehicle.id;
    clientName.value = '';
    chosenClient.value = '';
    clientOptions.value = [];
    clientOpen.value = false;
};

const closeAdd = () => {
    if (form.processing) {
        return;
    }

    addingVehicle.value = null;
};

const scheduleClientSearch = (event) => {
    window.clearTimeout(clientTimer);

    const term = String(event?.target?.value ?? clientName.value).trim();

    if (clientName.value !== chosenClient.value) {
        form.client_id = '';
        chosenClient.value = '';
    }

    if (term === '') {
        clientOptions.value = [];
        clientOpen.value = false;

        return;
    }

    clientTimer = window.setTimeout(async () => {
        const requestId = ++clientRequest;
        const { data } = await axios.get(route('clients.search'), { params: { term } });

        if (requestId !== clientRequest) {
            return;
        }

        clientOptions.value = data;
        clientOpen.value = true;
    }, 200);
};

const pickClient = (client) => {
    chosenClient.value = client.name;
    clientName.value = client.name;
    form.client_id = client.id;
    clientOpen.value = false;
};

const hideClientResults = () => {
    window.setTimeout(() => {
        clientOpen.value = false;
    }, 150);
};

const submitAdd = () => {
    form.post(route('shipment-plan.store'), {
        preserveScroll: true,
        onSuccess: () => {
            addingVehicle.value = null;
        },
    });
};

const saveNotes = (shipment) => {
    router.patch(
        route('shipment-plan.update', shipment.id),
        { notes: noteDrafts.value[shipment.id] || '' },
        { preserveScroll: true },
    );
};

const confirmRemove = () => {
    if (!removingShipment.value) {
        return;
    }

    removeProcessing.value = true;

    router.post(route('shipment-plan.remove', removingShipment.value.id), {}, {
        preserveScroll: true,
        onFinish: () => {
            removeProcessing.value = false;
            removingShipment.value = null;
        },
    });
};

const confirmClear = () => {
    if (!clearingVehicle.value) {
        return;
    }

    clearProcessing.value = true;

    router.post(route('shipment-plan.clear', clearingVehicle.value.id), {}, {
        preserveScroll: true,
        onFinish: () => {
            clearProcessing.value = false;
            clearingVehicle.value = null;
        },
    });
};
</script>

<template>
    <Head title="Sevkiyat Planı" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Sevkiyat Planı
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-[90rem] space-y-6 sm:px-6 lg:px-8">
                <p
                    v-if="vehicles.length === 0"
                    class="rounded-lg bg-white p-6 text-sm text-gray-500 shadow-sm"
                >
                    Nakliye aracı tanımlı değil.
                </p>

                <div v-else class="grid gap-4 lg:grid-cols-2 xl:grid-cols-3">
                    <section
                        v-for="(vehicle, index) in vehicles"
                        :key="vehicle.id"
                        class="overflow-hidden rounded-lg bg-white shadow-sm"
                    >
                        <div
                            class="flex flex-wrap items-start justify-between gap-3 px-4 py-3 text-white"
                            :class="index % 2 === 0 ? 'bg-sky-600' : 'bg-emerald-600'"
                        >
                            <div>
                                <h3 class="text-base font-semibold">{{ vehicle.name }} Sevkiyat Planı</h3>
                                <p class="text-xs text-white/80">{{ planDate }}</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-if="canManage"
                                    type="button"
                                    class="rounded-md bg-white/15 px-3 py-1.5 text-xs font-semibold uppercase tracking-widest hover:bg-white/25"
                                    @click="openAdd(vehicle)"
                                >
                                    Yeni kayıt ekle
                                </button>
                                <Link
                                    :href="route('shipment-plan.print', vehicle.id)"
                                    class="rounded-md bg-white/15 px-3 py-1.5 text-xs font-semibold uppercase tracking-widest hover:bg-white/25"
                                >
                                    Çıktı al
                                </Link>
                                <button
                                    v-if="canManage"
                                    type="button"
                                    class="rounded-md bg-white/15 px-3 py-1.5 text-xs font-semibold uppercase tracking-widest hover:bg-white/25"
                                    @click="clearingVehicle = vehicle"
                                >
                                    Toplu sil
                                </button>
                            </div>
                        </div>

                        <div class="space-y-3 p-4">
                            <p
                                v-if="vehicle.shipments.length === 0"
                                class="text-sm text-gray-500"
                            >
                                Bu araca atanmış sevkiyat bulunmuyor.
                            </p>

                            <article
                                v-for="shipment in vehicle.shipments"
                                :key="shipment.id"
                                class="rounded-md border border-gray-200 p-3"
                            >
                                <button
                                    type="button"
                                    class="block w-full truncate text-left text-sm font-semibold text-gray-900"
                                    @click="toggleDetails(shipment)"
                                >
                                    {{ shipment.client?.name || 'Firma yok' }}
                                </button>
                                <div class="mt-2 flex items-center justify-between gap-3">
                                    <p class="text-sm text-gray-600">Kilo: {{ kilos(shipment.weight_kg) }}</p>
                                    <button
                                        v-if="canManage"
                                        type="button"
                                        class="text-sm text-gray-600 hover:text-gray-900"
                                        @click="removingShipment = shipment"
                                    >
                                        Kaldır
                                    </button>
                                </div>
                                <div v-if="expandedId === shipment.id" class="mt-3 space-y-2 text-sm text-gray-600">
                                    <p>Tel: {{ shipment.client?.phone || '—' }}</p>
                                    <p>Adres: {{ shipment.client?.address || '—' }}</p>
                                    <form
                                        v-if="canManage"
                                        class="flex flex-col gap-2 sm:flex-row"
                                        @submit.prevent="saveNotes(shipment)"
                                    >
                                        <TextInput
                                            v-model="noteDrafts[shipment.id]"
                                            class="block w-full"
                                            placeholder="Sevkiyat açıklaması giriniz."
                                        />
                                        <PrimaryButton type="submit">Kaydet</PrimaryButton>
                                    </form>
                                    <p v-else-if="shipment.notes" class="whitespace-pre-line">{{ shipment.notes }}</p>
                                </div>
                            </article>
                        </div>
                    </section>
                </div>
            </div>
        </div>

        <Modal :show="addingVehicle !== null" max-width="md" @close="closeAdd">
            <form class="space-y-4 p-6" @submit.prevent="submitAdd">
                <h3 class="text-lg font-medium text-gray-900">Yeni sevkiyat kaydı</h3>
                <p v-if="addingVehicle" class="text-sm text-gray-500">{{ addingVehicle.name }}</p>

                <div>
                    <InputLabel for="plan_client_name" value="Firma" />
                    <div class="relative mt-1">
                        <TextInput
                            id="plan_client_name"
                            v-model="clientName"
                            class="block w-full"
                            placeholder="Firma Adı"
                            autocomplete="off"
                            @input="scheduleClientSearch"
                            @focus="scheduleClientSearch"
                            @blur="hideClientResults"
                        />
                        <ul
                            v-if="clientOpen"
                            class="absolute left-0 right-0 top-full z-20 mt-1 max-h-48 overflow-y-auto rounded-md border border-gray-200 bg-white shadow-lg"
                        >
                            <li
                                v-if="clientOptions.length === 0"
                                class="px-3 py-2 text-sm text-gray-500"
                            >
                                Eşleşen kayıt bulunamadı.
                            </li>
                            <li v-for="client in clientOptions" :key="client.id">
                                <button
                                    type="button"
                                    class="block w-full px-3 py-2 text-left text-sm text-gray-800 hover:bg-gray-100"
                                    @mousedown.prevent="pickClient(client)"
                                >
                                    {{ client.name }}
                                </button>
                            </li>
                        </ul>
                    </div>
                    <InputError class="mt-2" :message="form.errors.client_id" />
                </div>

                <div>
                    <InputLabel for="plan_weight_kg" value="Kilo" />
                    <TextInput
                        id="plan_weight_kg"
                        v-model="form.weight_kg"
                        class="mt-1 block w-full"
                        placeholder="Kilo"
                    />
                    <InputError class="mt-2" :message="form.errors.weight_kg" />
                </div>

                <div>
                    <InputLabel for="plan_notes" value="Açıklama" />
                    <textarea
                        id="plan_notes"
                        v-model="form.notes"
                        rows="2"
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        placeholder="Sevkiyat ile alakalı açıklama girebilirsiniz."
                    />
                    <InputError class="mt-2" :message="form.errors.notes" />
                </div>

                <InputError :message="form.errors.vehicle_id" />

                <div class="flex justify-end gap-3">
                    <SecondaryButton type="button" :disabled="form.processing" @click="closeAdd">
                        Vazgeç
                    </SecondaryButton>
                    <PrimaryButton type="submit" :disabled="form.processing">Kaydet</PrimaryButton>
                </div>
            </form>
        </Modal>

        <ConfirmModal
            :show="removingShipment !== null"
            title="Sevkiyat listesinden kaldırmak istediğinize emin misiniz?"
            confirm-label="Kaldır"
            :processing="removeProcessing"
            @close="removingShipment = null"
            @confirm="confirmRemove"
        />

        <ConfirmModal
            :show="clearingVehicle !== null"
            title="Bu araca ait sevkiyat planını toplu olarak silmek istediğinize emin misiniz?"
            confirm-label="Toplu sil"
            :processing="clearProcessing"
            @close="clearingVehicle = null"
            @confirm="confirmClear"
        />
    </AuthenticatedLayout>
</template>
