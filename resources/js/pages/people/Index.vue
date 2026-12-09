<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { watchDebounced } from '@vueuse/core';
import { ArrowDown, ArrowUp, ArrowUpDown, Eye } from '@lucide/vue';
import { ref } from 'vue';
import PersonController from '@/actions/App/Http/Controllers/Scraper/PersonController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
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
import type { Paginated, Person } from '@/types';

const props = defineProps<{
    people: Paginated<Person>;
    filters: { search: string | null; sort: string; direction: 'asc' | 'desc' };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Személyek', href: peopleIndex() }],
    },
});

const search = ref(props.filters.search ?? '');

watchDebounced(
    search,
    (value) => {
        router.get(
            peopleIndex().url,
            {
                ...(value ? { search: value } : {}),
                sort: props.filters.sort,
                direction: props.filters.direction,
            },
            { preserveState: true, replace: true },
        );
    },
    { debounce: 300 },
);

const columns: { key: string; label: string }[] = [
    { key: 'name', label: 'Név' },
    { key: 'articles_count', label: 'Cikkek száma' },
    { key: 'created_at', label: 'Felfedezve' },
];

function sort(column: string) {
    const direction =
        props.filters.sort === column && props.filters.direction === 'asc'
            ? 'desc'
            : 'asc';

    router.get(
        peopleIndex().url,
        {
            ...(props.filters.search ? { search: props.filters.search } : {}),
            sort: column,
            direction,
        },
        { preserveState: true },
    );
}

function sortIcon(column: string) {
    if (props.filters.sort !== column) {
        return ArrowUpDown;
    }

    return props.filters.direction === 'asc' ? ArrowUp : ArrowDown;
}
</script>

<template>
    <Head title="Személyek" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            title="Személyek"
            description="A cikkekben felismert személyek"
        />

        <Input
            v-model="search"
            type="search"
            placeholder="Keresés név szerint…"
            class="max-w-sm"
        />

        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead v-for="column in columns" :key="column.key">
                        <button
                            type="button"
                            class="flex items-center gap-1 hover:text-foreground"
                            @click="sort(column.key)"
                        >
                            {{ column.label }}
                            <component
                                :is="sortIcon(column.key)"
                                class="h-3.5 w-3.5"
                            />
                        </button>
                    </TableHead>
                    <TableHead class="text-right">Műveletek</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableEmpty v-if="props.people.data.length === 0" :colspan="4">
                    Nincs találat.
                </TableEmpty>
                <TableRow v-for="person in props.people.data" :key="person.id">
                    <TableCell>{{ person.name }}</TableCell>
                    <TableCell>{{ person.articles_count ?? 0 }}</TableCell>
                    <TableCell>{{ person.created_at }}</TableCell>
                    <TableCell class="text-right">
                        <Button
                            variant="ghost"
                            size="icon-sm"
                            as-child
                            title="Megnyitás"
                        >
                            <Link :href="PersonController.show.url(person)">
                                <Eye class="h-4 w-4" />
                            </Link>
                        </Button>
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>

        <nav v-if="props.people.last_page > 1" class="flex gap-2">
            <template v-for="link in props.people.links" :key="link.label">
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
</template>
