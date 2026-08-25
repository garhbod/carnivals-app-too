export type TenantRole = 'owner' | 'admin' | 'member';

export type Tenant = {
    id: number;
    name: string;
    slug: string;
    isPersonal: boolean;
    role?: TenantRole;
    roleLabel?: string;
    isCurrent?: boolean;
};

export type TenantMember = {
    id: number;
    name: string;
    email: string;
    avatar?: string | null;
    role: TenantRole;
    roleLabel: string;
};

export type TenantInvitation = {
    code: string;
    email: string;
    role: TenantRole;
    roleLabel: string;
    createdAt: string;
};

export type TenantPermissions = {
    canUpdateTenant: boolean;
    canDeleteTenant: boolean;
    canAddMember: boolean;
    canUpdateMember: boolean;
    canRemoveMember: boolean;
    canCreateInvitation: boolean;
    canCancelInvitation: boolean;
};

export type RoleOption = {
    value: TenantRole;
    label: string;
};
