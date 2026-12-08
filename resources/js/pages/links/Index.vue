<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Download, Eye, Trash2 } from '@lucide/vue';
import LinkController from '@/actions/App/Http/Controllers/Scraper/LinkController';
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
import { index as linksIndex } from '@/routes/links';
import type { Link as ScrapedLink, LinkStatus, Paginated } from '@/types';

const props = defineProps<{
    links: Paginated<ScrapedLink>;
    filters: { status?: LinkStatus; domain_id?: number };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Linkek', href: linksIndex() }],
    },
});

const statuses: LinkStatus[] = ['pending', 'downloaded', 'failed'];

const statusLabels: Record<LinkStatus, string> = {
    pending: 'Várakozik',
    downloaded: 'Letöltve',
    failed: 'Sikertelen',
};

const typeLabels: Record<ScrapedLink['type'], string> = {
    robots_txt: 'robots.txt',
    sitemap: 'sitemap',
    article: 'cikk',
};

function filterByStatus(event: Event) {
    const status = (event.target as HTMLSelectElement).value;

    router.get(linksIndex().url, status ? { status } : {}, { preserveState: true });
}

function destroy(link: ScrapedLink) {
    if (confirm('Törlöd ezt a linket és a hozzá mentett HTML fájlt?')) {
        router.delete(LinkController.destroy.url(link));
    }
}

function download(link: ScrapedLink) {
    router.post(LinkController.download.url(link));
}

function statusVariant(status: LinkStatus) {
    return { pending: 'secondary', downloaded: 'default', failed: 'destructive' }[status] as
        | 'secondary'
        | 'default'
        | 'destructive';
}
</script>

<template>
    <Head title="Linkek" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading title="Linkek" description="Felfedezett robots.txt, sitemap és cikk linkek" />

        <select
            class="w-48 rounded-md border bg-transparent px-3 py-1 text-sm"
            :value="props.filters.status ?? ''"
            @change="filterByStatus"
        >
            <option value="">Minden státusz</option>
            <option v-for="status in statuses" :key="status" :value="status">{{ statusLabels[status] }}</option>
        </select>

        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead>Domain</TableHead>
                    <TableHead>Típus</TableHead>
                    <TableHead>Státusz</TableHead>
                    <TableHead>URL</TableHead>
                    <TableHead class="text-right">Műveletek</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableEmpty v-if="props.links.data.length === 0" :colspan="5">
                    Még nincs link.
                </TableEmpty>
                <TableRow v-for="link in props.links.data" :key="link.id">
                    <TableCell>{{ link.domain?.host }}</TableCell>
                    <TableCell>{{ typeLabels[link.type] }}</TableCell>
                    <TableCell>
                        <Badge :variant="statusVariant(link.status)">{{ statusLabels[link.status] }}</Badge>
                    </TableCell>
                    <TableCell class="max-w-md truncate" :title="link.url">{{ link.url }}</TableCell>
                    <TableCell class="text-right">
                        <div class="flex justify-end gap-1">
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                title="Letöltés"
                                @click="download(link)"
                            >
                                <Download class="h-4 w-4" />
                            </Button>
                            <Button variant="ghost" size="icon-sm" as-child title="Megnyitás">
                                <Link :href="LinkController.show.url(link)">
                                    <Eye class="h-4 w-4" />
                                </Link>
                            </Button>
                            <Button
                                variant="ghost"
                                size="icon-sm"
                                title="Törlés"
                                class="text-red-600 hover:text-red-600 dark:text-red-500 dark:hover:text-red-500"
                                @click="destroy(link)"
                            >
                                <Trash2 class="h-4 w-4" />
                            </Button>
                        </div>
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>

        <nav v-if="props.links.last_page > 1" class="flex gap-2">
            <template v-for="link in props.links.links" :key="link.label">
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
