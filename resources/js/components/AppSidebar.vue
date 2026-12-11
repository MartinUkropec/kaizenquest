<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarCog, LayoutGrid, Map } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard, roadmap } from '@/routes';
import { show as onboarding } from '@/routes/onboarding';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    { title: 'Prehľad', href: dashboard(), icon: LayoutGrid },
    { title: 'Učebný plán', href: roadmap(), icon: Map },
    { title: 'Kapacita a harmonogram', href: onboarding(), icon: CalendarCog },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
