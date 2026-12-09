<script setup lang="ts">
import { Head, Link, setLayoutProps } from '@inertiajs/vue3';
import ArticleController from '@/actions/App/Http/Controllers/Scraper/ArticleController';
import Heading from '@/components/Heading.vue';
import { index as articlesIndex } from '@/routes/articles';
import type { Article } from '@/types';

const props = defineProps<{
    article: Article;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Cikkek', href: articlesIndex() },
        {
            title: props.article.title,
            href: ArticleController.show(props.article),
        },
    ],
});
</script>

<template>
    <Head :title="props.article.title" />

    <div class="flex max-w-3xl flex-col space-y-6 p-4">
        <Heading
            :title="props.article.title"
            :description="props.article.link?.domain?.host"
        />

        <dl class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <dt class="text-muted-foreground">Szerző</dt>
                <dd>{{ props.article.author ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-muted-foreground">Publikálva</dt>
                <dd>{{ props.article.published_at ?? '—' }}</dd>
            </div>
            <div v-if="props.article.link" class="col-span-2">
                <dt class="text-muted-foreground">Forrás</dt>
                <dd class="break-all">
                    <Link
                        :href="props.article.link.url"
                        target="_blank"
                        class="underline"
                    >
                        {{ props.article.link.url }}
                    </Link>
                </dd>
            </div>
        </dl>

        <img
            v-if="props.article.image_url"
            :src="props.article.image_url"
            :alt="props.article.title"
            class="max-h-96 w-full rounded-md object-cover"
        />

        <p
            v-if="props.article.excerpt"
            class="text-base text-muted-foreground italic"
        >
            {{ props.article.excerpt }}
        </p>

        <div class="text-sm leading-relaxed whitespace-pre-line">
            {{ props.article.content }}
        </div>
    </div>
</template>
