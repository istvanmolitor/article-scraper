<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import ArticleController from '@/actions/App/Http/Controllers/Scraper/ArticleController';
import PersonController from '@/actions/App/Http/Controllers/Scraper/PersonController';
import Heading from '@/components/Heading.vue';
import {
    Table,
    TableBody,
    TableCell,
    TableEmpty,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { index as peopleIndex } from '@/routes/people';
import type { Article, Paginated, Person } from '@/types';

const props = defineProps<{
    person: Person;
    articles: Paginated<Article>;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Személyek', href: peopleIndex() },
        { title: props.person.name, href: PersonController.show(props.person) },
    ],
});
</script>

<template>
    <Head :title="props.person.name" />

    <div class="flex max-w-3xl flex-col space-y-6 p-4">
        <Heading
            :title="props.person.name"
            :description="`${props.articles.total} cikk`"
        />

        <div class="space-y-4">
            <Heading variant="small" title="Cikkek" />

            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Cím</TableHead>
                        <TableHead>Publikálva</TableHead>
                        <TableHead>Domain</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableEmpty
                        v-if="props.articles.data.length === 0"
                        :colspan="3"
                    >
                        Nincs találat.
                    </TableEmpty>
                    <TableRow
                        v-for="article in props.articles.data"
                        :key="article.id"
                    >
                        <TableCell
                            class="max-w-md truncate"
                            :title="article.title"
                        >
                            <Link
                                :href="ArticleController.show.url(article)"
                                class="underline"
                            >
                                {{ article.title }}
                            </Link>
                        </TableCell>
                        <TableCell>{{ article.published_at ?? '—' }}</TableCell>
                        <TableCell>{{
                            article.link?.domain?.host ?? '—'
                        }}</TableCell>
                    </TableRow>
                </TableBody>
            </Table>

            <nav v-if="props.articles.last_page > 1" class="flex gap-2">
                <template
                    v-for="link in props.articles.links"
                    :key="link.label"
                >
                    <Link
                        v-if="link.url"
                        :href="link.url"
                        class="rounded px-3 py-1 text-sm"
                        :class="
                            link.active
                                ? 'bg-primary text-primary-foreground'
                                : 'underline'
                        "
                        v-html="link.label"
                    />
                    <span
                        v-else
                        class="px-3 py-1 text-sm text-muted-foreground"
                        v-html="link.label"
                    />
                </template>
            </nav>
        </div>
    </div>
</template>
