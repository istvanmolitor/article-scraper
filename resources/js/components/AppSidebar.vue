<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    BookOpen,
    FolderGit2,
    Globe,
    LayoutGrid,
    Link2,
    Newspaper,
    ScanFace,
    Users,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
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
import { dashboard } from '@/routes';
import { index as articlesIndex } from '@/routes/articles';
import { index as domainsIndex } from '@/routes/domains';
import { index as facesIndex } from '@/routes/faces';
import { index as linksIndex } from '@/routes/links';
import { index as peopleIndex } from '@/routes/people';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Irányítópult',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Domainek',
        href: domainsIndex(),
        icon: Globe,
    },
    {
        title: 'Linkek',
        href: linksIndex(),
        icon: Link2,
    },
    {
        title: 'Cikkek',
        href: articlesIndex(),
        icon: Newspaper,
    },
    {
        title: 'Személyek',
        href: peopleIndex(),
        icon: Users,
    },
    {
        title: 'Arcok',
        href: facesIndex(),
        icon: ScanFace,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Tárhely',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Dokumentáció',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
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
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
