<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import DomainController from '@/actions/App/Http/Controllers/Scraper/DomainController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index as domainsIndex } from '@/routes/domains';
import type { Domain } from '@/types';

const props = defineProps<{
    domain: Domain;
}>();

setLayoutProps({
    breadcrumbs: [
        { title: 'Domainek', href: domainsIndex() },
        { title: 'Domain szerkesztése', href: DomainController.edit(props.domain) },
    ],
});
</script>

<template>
    <Head title="Domain szerkesztése" />

    <div class="flex flex-col space-y-6 p-4">
        <Heading :title="`${props.domain.name} szerkesztése`" :description="props.domain.host" />

        <Form
            v-bind="DomainController.update.form(props.domain)"
            class="max-w-lg space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Név</Label>
                <Input id="name" name="name" required :default-value="props.domain.name" />
                <InputError :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="base_url">Alap URL</Label>
                <Input id="base_url" name="base_url" required :default-value="props.domain.base_url" />
                <InputError :message="errors.base_url" />
            </div>

            <div class="flex items-center gap-2">
                <input type="hidden" name="is_active" value="0" />
                <input
                    id="is_active"
                    type="checkbox"
                    name="is_active"
                    value="1"
                    :checked="props.domain.is_active"
                    class="size-4"
                />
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
                    :checked="props.domain.fetch_robots_txt"
                    class="size-4"
                />
                <Label for="fetch_robots_txt">robots.txt letöltése</Label>
                <InputError :message="errors.fetch_robots_txt" />
            </div>

            <Button :disabled="processing">Mentés</Button>
        </Form>
    </div>
</template>
