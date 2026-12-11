<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { CalendarCog, LayoutGrid, Map, NotebookPen, Trophy } from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import LevelBadge from '@/components/learning/LevelBadge.vue';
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
import { index as achievements } from '@/routes/achievements';
import { show as onboarding } from '@/routes/onboarding';
import { index as retrospectives } from '@/routes/retrospectives';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    { title: 'Prehľad', href: dashboard(), icon: LayoutGrid },
    { title: 'Učebný plán', href: roadmap(), icon: Map },
    { title: 'Retrospektívy', href: retrospectives(), icon: NotebookPen },
    { title: 'Úspechy', href: achievements(), icon: Trophy },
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
            <LevelBadge />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
