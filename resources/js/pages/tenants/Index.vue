<script lang="ts">
import { index } from '@/routes/tenants';
import type { Tenant } from '@/types';

export default {
    layout: {
        breadcrumbs: [
            {
                title: 'Tenants',
                href: index(),
            },
        ],
    },
};
</script>

<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { Eye, Pencil, Plus } from '@lucide/vue';
import CreateTenantModal from '@/components/CreateTenantModal.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipProvider,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { useTenantLabels } from '@/composables/useTenantLabels';
import { edit } from '@/routes/tenants';
import type { Tenant } from '@/types';

type Props = {
    tenants: Tenant[];
};

defineProps<Props>();

const labels = useTenantLabels();
</script>

<template>
    <Head :title="labels.plural" />

    <h1 class="sr-only">{{ labels.plural }}</h1>

    <div class="flex flex-col space-y-6">
        <div class="flex items-center justify-between">
            <Heading
                variant="small"
                :title="labels.plural"
                :description="`Manage your ${labels.plural_lower} and ${labels.plural_lower} memberships`"
            />

            <CreateTenantModal>
                <Button data-test="tenants-new-tenant-button">
                    <Plus /> New {{ labels.singular_lower }}
                </Button>
            </CreateTenantModal>
        </div>

        <div class="space-y-3">
            <div
                v-for="tenant in tenants"
                :key="tenant.id"
                data-test="tenant-row"
                class="flex items-center justify-between rounded-lg border p-4"
            >
                <div class="flex items-center gap-4">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-medium">{{ tenant.name }}</span>
                            <Badge v-if="tenant.isPersonal" variant="secondary">
                                Personal
                            </Badge>
                        </div>
                        <span class="text-sm text-muted-foreground">
                            {{ tenant.roleLabel }}
                        </span>
                    </div>
                </div>

                <TooltipProvider>
                    <div class="flex items-center gap-2">
                        <Tooltip v-if="tenant.role === 'member'">
                            <TooltipTrigger as-child>
                                <Button
                                    data-test="tenant-view-button"
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                >
                                    <Link :href="edit(tenant.slug)">
                                        <Eye class="h-4 w-4" />
                                    </Link>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>
                                <p>View {{ labels.singular_lower }}</p>
                            </TooltipContent>
                        </Tooltip>

                        <Tooltip v-else>
                            <TooltipTrigger as-child>
                                <Button
                                    data-test="tenant-edit-button"
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                >
                                    <Link :href="edit(tenant.slug)">
                                        <Pencil class="h-4 w-4" />
                                    </Link>
                                </Button>
                            </TooltipTrigger>
                            <TooltipContent>
                                <p>Edit {{ labels.singular_lower }}</p>
                            </TooltipContent>
                        </Tooltip>
                    </div>
                </TooltipProvider>
            </div>

            <p
                v-if="tenants.length === 0"
                class="py-8 text-center text-muted-foreground"
            >
                You don't belong to any {{ labels.plural_lower }} yet.
            </p>
        </div>
    </div>
</template>
