<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, ArrowUpDown } from '@lucide/vue';
import ArticleController from '@/actions/App/Http/Controllers/Scraper/ArticleController';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { image as faceImage, index as facesIndex } from '@/routes/faces';
import type { Face, Paginated } from '@/types';

const props = defineProps<{
    faces: Paginated<Face>;
    filters: { sort: string; direction: 'asc' | 'desc' };
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Arcok', href: facesIndex() }],
    },
});

function toggleSort() {
    const direction = props.filters.direction === 'asc' ? 'desc' : 'asc';

    router.get(
        facesIndex().url,
        { sort: 'created_at', direction },
        { preserveState: true },
    );
}

function sortIcon() {
    return props.filters.direction === 'asc' ? ArrowUp : ArrowDown;
}
</script>

<template>
    <Head title="Arcok" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading
            title="Arcok"
            description="A cikkek képein felismert, kivágott arcok"
        />

        <Button variant="outline" size="sm" class="w-fit" @click="toggleSort">
            Felfedezve
            <component :is="sortIcon()" class="h-3.5 w-3.5" />
        </Button>

        <p
            v-if="props.faces.data.length === 0"
            class="text-sm text-muted-foreground"
        >
            Nincs még felismert arc.
        </p>

        <div
            v-else
            class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6"
        >
            <Link
                v-for="face in props.faces.data"
                :key="face.id"
                :href="
                    face.article_image?.article_id
                        ? ArticleController.show.url(
                              face.article_image.article_id,
                          )
                        : '#'
                "
                class="group overflow-hidden rounded-lg border"
            >
                <img
                    :src="faceImage.url(face)"
                    :alt="`Arc #${face.id}`"
                    class="aspect-square w-full object-cover transition group-hover:opacity-80"
                />
                <p
                    v-if="face.article_image?.article"
                    class="truncate p-1.5 text-xs text-muted-foreground"
                >
                    {{ face.article_image.article.title }}
                </p>
            </Link>
        </div>

        <nav v-if="props.faces.last_page > 1" class="flex gap-2">
            <template v-for="link in props.faces.links" :key="link.label">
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
