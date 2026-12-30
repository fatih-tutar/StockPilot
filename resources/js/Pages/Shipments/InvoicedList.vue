<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    groups: { type: Array, required: true },
    reportDate: { type: String, required: true },
});

const printPage = () => window.print();

const quantity = (value) => {
    const number = Number(value ?? 0);

    return Number.isInteger(number) ? String(number) : number.toLocaleString('tr-TR');
};
</script>

<template>
    <Head title="Stok Sayım Listesi" />

    <div class="min-h-screen bg-white text-[13px] leading-snug text-gray-900">
        <div class="mx-auto max-w-[820px] px-6 py-7 print:px-0 print:py-4">
            <div class="mb-4 text-right print:hidden">
                <button
                    type="button"
                    class="rounded-md bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white"
                    @click="printPage"
                >
                    Yazdır
                </button>
            </div>

            <header class="mb-7 border-b-2 border-gray-900 pb-4 text-center">
                <h1 class="text-[22px] font-bold uppercase tracking-widest">Stok Sayım Listesi</h1>
                <p class="mt-1.5 text-xs tracking-wide text-gray-600">{{ reportDate }}</p>
            </header>

            <p v-if="groups.length === 0" class="py-12 text-center text-gray-500">
                Faturası kesilen siparişte ürün bulunmamaktadır.
            </p>

            <section
                v-for="group in groups"
                :key="group.name"
                class="mb-7 break-inside-avoid"
            >
                <div class="mb-3 bg-gray-900 px-3 py-2 text-[15px] font-bold uppercase tracking-wide text-white print:bg-gray-900 print:text-white">
                    {{ group.name }}
                </div>

                <div
                    v-for="sub in group.subs"
                    :key="`${group.name}-${sub.name}`"
                    class="mb-4"
                >
                    <div class="border-l-[3px] border-gray-900 bg-gray-100 px-3 py-1.5 text-[13px] font-semibold print:bg-gray-100">
                        {{ sub.name }}
                    </div>

                    <table class="w-full table-fixed border-collapse">
                        <thead>
                            <tr class="bg-gray-50 text-[11px] font-semibold uppercase tracking-wide text-gray-600">
                                <th class="border-b border-gray-400 px-2.5 py-1.5 text-left">Ürün</th>
                                <th class="w-[92px] border-b border-gray-400 px-2.5 py-1.5 text-center">Alkop Depo</th>
                                <th class="w-[92px] border-b border-gray-400 px-2.5 py-1.5 text-center">Palet</th>
                                <th class="w-[88px] border-b border-gray-400 px-2.5 py-1.5 text-center">Raf</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="product in sub.products"
                                :key="product.name"
                                class="odd:bg-white even:bg-gray-100"
                            >
                                <td class="border-b border-gray-300 px-2.5 py-1.5 font-medium">{{ product.name }}</td>
                                <td class="border-b border-gray-300 px-2.5 py-1.5 text-center">{{ quantity(product.warehouse) }}</td>
                                <td class="border-b border-gray-300 px-2.5 py-1.5 text-center">{{ quantity(product.pallet) }}</td>
                                <td class="border-b border-gray-300 px-2.5 py-1.5 text-center">
                                    <span v-if="product.shelf">{{ product.shelf }}</span>
                                    <span v-else class="text-gray-400">—</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>
</template>
