import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import type { TenantLabels } from '@/types/tenancy';

export function useTenantLabels() {
    return computed(() => {
        const labels = usePage().props.tenantLabels as TenantLabels | undefined;
        return labels ?? {
            singular: 'Tenant',
            plural: 'Tenants',
            singular_lower: 'tenant',
            plural_lower: 'tenants',
            possessive: "Tenant's",
            members: 'Members',
        };
    });
}
