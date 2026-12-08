<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import LinkController from '@/actions/App/Http/Controllers/Scraper/LinkController';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { index as linksIndex } from '@/routes/links';
import type { Link as ScrapedLink } from '@/types';

const props = defineProps<{
    link: ScrapedLink;
}>();

const statusLabels: Record<ScrapedLink['status'], string> = {
    pending: 'Várakozik',
    downloaded: 'Letöltve',
    failed: 'Sikertelen',
};

const typeLabels: Record<ScrapedLink['type'], string> = {
    robots_txt: 'robots.txt',
    sitemap: 'sitemap',
    article: 'cikk',
};

setLayoutProps({
    breadcrumbs: [
        { title: 'Linkek', href: linksIndex() },
        { title: `#${props.link.id} link`, href: LinkController.show(props.link) },
    ],
});
</script>

<template>
    <Head :title="`#${props.link.id} link`" />

    <div class="flex max-w-3xl flex-col space-y-6 p-4">
        <Heading :title="`#${props.link.id} link`" :description="props.link.url" />

        <dl class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <dt class="text-muted-foreground">Domain</dt>
                <dd>{{ props.link.domain?.host }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Típus</dt>
                <dd>{{ typeLabels[props.link.type] }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Státusz</dt>
                <dd><Badge>{{ statusLabels[props.link.status] }}</Badge></dd>
            </div>
            <div>
                <dt class="text-muted-foreground">HTTP státusz</dt>
                <dd>{{ props.link.http_status ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Próbálkozások</dt>
                <dd>{{ props.link.attempts }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Letöltve</dt>
                <dd>{{ props.link.downloaded_at ?? '—' }}</dd>
            </div>
            <div v-if="props.link.html_path" class="col-span-2">
                <dt class="text-muted-foreground">HTML útvonal</dt>
                <dd class="break-all">{{ props.link.html_path }}</dd>
            </div>
            <div v-if="props.link.error" class="col-span-2">
                <dt class="text-muted-foreground">Hiba</dt>
                <dd class="break-all text-red-600 dark:text-red-500">{{ props.link.error }}</dd>
            </div>
        </dl>

        <div v-if="props.link.parent">
            <Heading variant="small" title="Szülő link" />
            <Link :href="LinkController.show.url(props.link.parent)" class="text-sm underline">
                #{{ props.link.parent.id }} {{ props.link.parent.url }}
            </Link>
        </div>

        <div v-if="props.link.children && props.link.children.length > 0">
            <Heading variant="small" :title="`Gyermek linkek (${props.link.children.length})`" />
            <ul class="space-y-1">
                <li v-for="child in props.link.children" :key="child.id">
                    <Link :href="LinkController.show.url(child)" class="text-sm underline">
                        #{{ child.id }} {{ child.url }}
                    </Link>
                    <Badge class="ml-2">{{ statusLabels[child.status] }}</Badge>
                </li>
            </ul>
        </div>
    </div>
</template>
