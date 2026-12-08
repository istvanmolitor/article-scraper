<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import DomainController from '@/actions/App/Http/Controllers/Scraper/DomainController';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index as domainsIndex } from '@/routes/domains';
import type { Domain, Paginated } from '@/types';

const props = defineProps<{
    domains: Paginated<Domain>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Domainek', href: domainsIndex() }],
    },
});

function destroy(domain: Domain) {
    if (confirm(`Törlöd a "${domain.name}" domaint? Minden hozzá tartozó link is törlődik.`)) {
        router.delete(DomainController.destroy.url(domain));
    }
}
</script>

<template>
    <Head title="Domainek" />

    <div class="flex flex-col space-y-6 p-4">
        <div class="flex items-center justify-between">
            <Heading title="Domainek" description="A scraper által figyelt hírportálok" />
            <Button as-child>
                <Link :href="DomainController.create.url()">Új domain</Link>
            </Button>
        </div>

        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Név</TableHead>
                    <TableHead>Host</TableHead>
                    <TableHead>Aktív</TableHead>
                    <TableHead class="text-right">Műveletek</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableEmpty v-if="props.domains.data.length === 0" :colspan="4">
                    Még nincs domain.
                </TableEmpty>
                <TableRow v-for="domain in props.domains.data" :key="domain.id">
                    <TableCell>{{ domain.name }}</TableCell>
                    <TableCell>{{ domain.host }}</TableCell>
                    <TableCell>
                        <Badge :variant="domain.is_active ? 'default' : 'secondary'">
                            {{ domain.is_active ? 'Aktív' : 'Inaktív' }}
                        </Badge>
                    </TableCell>
                    <TableCell class="text-right">
                        <div class="flex justify-end gap-1">
                            <Button variant="ghost" size="icon-sm" as-child title="Szerkesztés">
                                <Link :href="DomainController.edit.url(domain)">
                                    <Pencil class="h-4 w-4" />
                                </Link>
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                title="Törlés"
                                class="text-red-600 hover:text-red-600 dark:text-red-500 dark:hover:text-red-500"
                                @click="destroy(domain)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>

        <nav v-if="props.domains.last_page > 1" class="flex gap-2">
            <template v-for="link in props.domains.links" :key="link.label">
                <Link
                    v-if="link.url"
                    :href="link.url"
                    class="rounded px-3 py-1 text-sm"
                    :class="link.active ? 'bg-primary text-primary-foreground' : 'underline'"
                    v-html="link.label"
                />
                <span v-else class="px-3 py-1 text-sm text-muted-foreground" v-html="link.label" />
            </template>
        </nav>
    </div>
</template>
