<script setup>
import { computed, ref, watch } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import FlashToast from '@/Components/FlashToast.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import NavMenu from '@/Components/NavMenu.vue';
import QuickAccessIcon from '@/Components/QuickAccessIcon.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link, usePage } from '@inertiajs/vue3';

const showingNavigationDropdown = ref(false);
const page = usePage();
const quickAccess = computed(() => page.props.quickAccess || []);

watch(
    () => page.url,
    () => {
        showingNavigationDropdown.value = false;
    },
);

const menus = computed(() => {
    const permissions = page.props.auth?.user?.permissions || [];
    const allowed = (...names) => names.some((name) => permissions.includes(name));

    return [
        {
            label: 'Stok',
            items: [
                {
                    label: 'Ürünler',
                    href: route('products.index'),
                    active: route().current('products.*'),
                    visible: true,
                },
                {
                    label: 'İşlemler',
                    href: route('stock-activities.index'),
                    active: route().current('stock-activities.*'),
                    visible: allowed('stock.view', 'stock.manage'),
                },
                {
                    label: 'Sayım Raporu',
                    href: route('count-reports.index'),
                    active: route().current('count-reports.*'),
                    visible: allowed('count_reports.view'),
                },
                {
                    label: 'Kategoriler',
                    href: route('categories.index'),
                    active: route().current('categories.*'),
                    visible: allowed('stock.view', 'stock.manage'),
                },
                {
                    label: 'Kalıplar',
                    href: route('molds.index'),
                    active: route().current('molds.*'),
                    visible: allowed('molds.view', 'molds.manage'),
                },
                {
                    label: 'Fiyat Listesi',
                    href: route('catalog-items.index'),
                    active: route().current('catalog-items.*'),
                    visible: allowed('catalog.view', 'catalog.manage'),
                },
            ],
        },
        {
            label: 'Satış',
            items: [
                {
                    label: 'Teklifler',
                    href: route('quotes.index'),
                    active: route().current('quotes.*'),
                    visible: allowed('quotes.view', 'quotes.manage'),
                },
                {
                    label: 'Teklif Listesi',
                    href: route('offer-lists.index'),
                    active: route().current('offer-lists.*'),
                    visible: allowed('quotes.view', 'quotes.manage'),
                },
                {
                    label: 'Müşteriler',
                    href: route('clients.index'),
                    active: route().current('clients.*'),
                    visible: allowed('clients.view', 'clients.manage'),
                },
                {
                    label: 'Müşteri Siparişleri',
                    href: route('shipments.index'),
                    active: route().current('shipments.*'),
                    visible: allowed('shipments.view', 'shipments.manage'),
                },
                {
                    label: 'Özel Siparişler',
                    href: route('custom-orders.index'),
                    active: route().current('custom-orders.*'),
                    visible: allowed('custom_orders.view', 'custom_orders.manage'),
                },
                {
                    label: 'Ziyaretler',
                    href: route('customer-visits.index'),
                    active: route().current('customer-visits.*'),
                    visible: allowed('visits.view', 'visits.manage'),
                },
            ],
        },
        {
            label: 'Fabrika',
            items: [
                {
                    label: 'Fabrikalar',
                    href: route('factories.index'),
                    active: route().current('factories.*'),
                    visible: allowed('factories.view', 'factories.manage'),
                },
                {
                    label: 'Fabrika Siparişleri',
                    href: route('factory-orders.index'),
                    active: route().current('factory-orders.*') || route().current('factory-order-forms.*'),
                    visible: allowed('factory_orders.view', 'factory_orders.manage'),
                },
            ],
        },
        {
            label: 'Sevkiyat',
            items: [
                {
                    label: 'Sevkiyat Planı',
                    href: route('shipment-plan.index'),
                    active: route().current('shipment-plan.*'),
                    visible: allowed('shipments.view', 'shipments.manage'),
                },
                {
                    label: 'Araçlar',
                    href: route('vehicles.index'),
                    active: route().current('vehicles.*'),
                    visible: allowed('vehicles.view', 'vehicles.manage'),
                },
            ],
        },
        {
            label: 'Günlük',
            items: [
                {
                    label: 'Gelen Giden',
                    href: route('goods-flows.index'),
                    active: route().current('goods-flows.*'),
                    visible: allowed('goods_flows.view', 'goods_flows.manage'),
                },
            ],
        },
        {
            label: 'Ofis',
            items: [
                {
                    label: 'Personel',
                    href: route('staff.index'),
                    active: route().current('staff.*'),
                    visible: allowed('users.manage'),
                },
                {
                    label: 'İzinler',
                    href: route('leaves.index'),
                    active: route().current('leaves.*'),
                    visible: allowed('leaves.view', 'leaves.manage'),
                },
                {
                    label: 'Roller',
                    href: route('roles.index'),
                    active: route().current('roles.*'),
                    visible: allowed('users.manage'),
                },
                {
                    label: 'Organizasyon',
                    href: route('organization.index'),
                    active: route().current('organization.*'),
                    visible: allowed('organizations.view', 'organizations.manage'),
                },
                {
                    label: 'İşler',
                    href: route('work-tasks.index'),
                    active: route().current('work-tasks.*'),
                    visible: allowed('work_tasks.view', 'work_tasks.manage'),
                },
            ],
        },
    ]
        .map((menu) => ({
            ...menu,
            items: menu.items.filter((item) => item.visible),
        }))
        .filter((menu) => menu.items.length > 0);
});
</script>

<template>
    <div>
        <FlashToast />
        <div class="min-h-screen bg-brand-mist print:min-h-0">
            <nav class="border-b-2 border-brand-sky bg-white print:hidden">
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-20 items-stretch justify-between gap-4">
                        <div class="flex min-w-0 flex-1 items-stretch gap-6">
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('dashboard')">
                                    <ApplicationLogo class="block h-11 w-11" />
                                </Link>
                            </div>

                            <div class="hidden min-w-0 flex-1 items-stretch gap-x-5 overflow-visible xl:flex">
                                <NavLink
                                    :href="route('dashboard')"
                                    :active="route().current('dashboard')"
                                >
                                    Panel
                                </NavLink>
                                <NavMenu
                                    v-for="menu in menus"
                                    :key="menu.label"
                                    :label="menu.label"
                                    :active="menu.items.some((item) => item.active)"
                                    :items="menu.items"
                                />
                            </div>
                        </div>

                        <div class="hidden shrink-0 items-center gap-1 xl:ms-2 xl:flex">
                            <div
                                v-if="quickAccess.length > 0"
                                class="me-2 flex items-center gap-1 border-r border-gray-200 pe-3"
                            >
                                <Link
                                    v-for="item in quickAccess"
                                    :key="item.key"
                                    :href="item.href"
                                    :title="item.label"
                                    class="inline-flex max-w-[6.25rem] flex-col items-center gap-0.5 rounded-md px-1.5 py-1 text-[11px] font-medium leading-tight text-brand-blue transition hover:bg-brand-mist hover:text-brand-navy"
                                    :class="item.active ? 'bg-indigo-50 text-brand-navy' : ''"
                                >
                                    <QuickAccessIcon :name="item.key" />
                                    <span class="w-full truncate text-center">{{ item.label }}</span>
                                </Link>
                            </div>

                            <div class="relative">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <span class="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                class="inline-flex items-center whitespace-nowrap rounded-md border border-transparent bg-white px-3 py-2 text-base font-semibold leading-4 text-brand-blue transition duration-150 ease-in-out hover:text-brand-navy focus:outline-none"
                                            >
                                                {{ $page.props.auth.user.name }}
                                                <svg
                                                    class="-me-0.5 ms-2 h-4 w-4"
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
                                        </span>
                                    </template>

                                    <template #content>
                                        <DropdownLink :href="route('profile.edit')">
                                            Profil
                                        </DropdownLink>
                                        <DropdownLink
                                            :href="route('logout')"
                                            method="post"
                                            as="button"
                                        >
                                            Çıkış
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                        <div class="-me-2 flex items-center xl:hidden">
                            <button
                                class="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:bg-gray-100 focus:text-gray-500 focus:outline-none"
                                @click="showingNavigationDropdown = !showingNavigationDropdown"
                            >
                                <svg
                                    class="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        :class="{
                                            hidden: showingNavigationDropdown,
                                            'inline-flex': !showingNavigationDropdown,
                                        }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        :class="{
                                            hidden: !showingNavigationDropdown,
                                            'inline-flex': showingNavigationDropdown,
                                        }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    :class="{
                        block: showingNavigationDropdown,
                        hidden: !showingNavigationDropdown,
                    }"
                    class="xl:hidden"
                >
                    <div class="space-y-1 pb-3 pt-2">
                        <ResponsiveNavLink
                            :href="route('dashboard')"
                            :active="route().current('dashboard')"
                        >
                            Panel
                        </ResponsiveNavLink>
                        <template v-for="menu in menus" :key="menu.label">
                            <div class="px-4 pb-1 pt-4 text-sm font-semibold uppercase tracking-wide text-brand-teal">
                                {{ menu.label }}
                            </div>
                            <ResponsiveNavLink
                                v-for="item in menu.items"
                                :key="item.href"
                                :href="item.href"
                                :active="item.active"
                                indent
                            >
                                {{ item.label }}
                            </ResponsiveNavLink>
                        </template>
                    </div>

                    <div class="border-t border-gray-200 pb-1 pt-4">
                        <div class="px-4">
                            <div class="text-base font-medium text-brand-navy">
                                {{ $page.props.auth.user.name }}
                            </div>
                            <div class="text-sm font-medium text-gray-500">
                                {{ $page.props.auth.user.email }}
                            </div>
                        </div>

                        <div class="mt-3 space-y-1">
                            <ResponsiveNavLink :href="route('profile.edit')">
                                Profil
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                :href="route('logout')"
                                method="post"
                                as="button"
                            >
                                Çıkış
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            <header v-if="$slots.header" class="border-b border-brand-sky/20 bg-white shadow print:hidden">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <main :class="quickAccess.length > 0 ? 'pb-20 xl:pb-0' : ''">
                <slot />
            </main>

            <nav
                v-if="quickAccess.length > 0"
                class="fixed inset-x-0 bottom-0 z-40 border-t border-gray-200 bg-white print:hidden xl:hidden"
            >
                <div class="mx-auto flex max-w-7xl items-stretch justify-around px-1">
                    <Link
                        v-for="item in quickAccess"
                        :key="item.key"
                        :href="item.href"
                        class="flex min-w-0 flex-1 flex-col items-center gap-1 px-1 py-2 text-[11px] font-medium"
                        :class="item.active ? 'text-brand-blue' : 'text-brand-teal'"
                    >
                        <QuickAccessIcon :name="item.key" />
                        <span class="w-full truncate text-center">{{ item.label }}</span>
                    </Link>
                </div>
            </nav>
        </div>
    </div>
</template>
