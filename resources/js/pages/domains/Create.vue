<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import DomainController from '@/actions/App/Http/Controllers/Scraper/DomainController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as domainsIndex } from '@/routes/domains';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Domainek', href: domainsIndex() },
            { title: 'Új domain', href: DomainController.create() },
        ],
    },
});
</script>

<template>
    <Head title="Új domain" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading title="Új domain" description="Adj hozzá egy hírportált, amit a scraper figyeljen" />

        <Form v-bind="DomainController.store.form()" class="max-w-lg space-y-6" v-slot="{ errors, processing }">
            <div class="grid gap-2">
                <Label for="name">Név</Label>
                <Input id="name" name="name" required placeholder="Telex" />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="base_url">Alap URL</Label>
                <Input id="base_url" name="base_url" required placeholder="telex.hu" />
                <InputError :message="errors.base_url" />
            </div>

            <div class="flex items-center gap-2">
                <input type="hidden" name="is_active" value="0" />
                <input id="is_active" type="checkbox" name="is_active" value="1" :checked="true" class="size-4" />
                <Label for="is_active">Aktív</Label>
                <InputError :message="errors.is_active" />
            </div>

            <div class="flex items-center gap-2">
                <input type="hidden" name="fetch_robots_txt" value="0" />
                <input
                    id="fetch_robots_txt"
                    type="checkbox"
                    name="fetch_robots_txt"
                    value="1"
                    :checked="true"
                    class="size-4"
                />
                <Label for="fetch_robots_txt">robots.txt letöltése</Label>
                <InputError :message="errors.fetch_robots_txt" />
            </div>

            <Button :disabled="processing">Létrehozás</Button>
        </Form>
    </div>
</template>
