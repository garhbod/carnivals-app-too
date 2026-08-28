<script setup lang="ts">
import { Form, Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, useTemplateRef } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/DeleteUser.vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Avatar, AvatarFallback, AvatarImage } from '@/components/ui/avatar';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useInitials } from '@/composables/useInitials';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Profile settings',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const { getInitials } = useInitials();

const avatarInput = useTemplateRef<HTMLInputElement>('avatarInput');
const avatarForm = useForm<{ avatar: File | null }>({ avatar: null });
const removeForm = useForm({});
const processing = computed(() => avatarForm.processing || removeForm.processing);

function selectAvatarFile() {
    avatarInput.value?.click();
}

function onAvatarChange(event: Event) {
    const file = (event.target as HTMLInputElement).files?.[0];
    if (!file) return;
    avatarForm.avatar = file;
    avatarForm.post(ProfileController.updateAvatar.url(), {
        preserveScroll: true,
        forceFormData: true,
        onFinish: () => {
            avatarForm.reset();
            if (avatarInput.value) avatarInput.value.value = '';
        },
    });
}

function removeAvatar() {
    removeForm.delete(ProfileController.destroyAvatar.url(), {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="Profile settings" />

    <h1 class="sr-only">Profile settings</h1>

    <div class="flex flex-col space-y-6">
        <Heading
            variant="small"
            title="Profile"
            description="Update your name, email, and profile photo"
        />

        <div class="space-y-4">
            <div class="flex items-center gap-4">
                <Avatar class="size-16">
                    <AvatarImage v-if="user.avatar" :src="user.avatar" :alt="user.name" />
                    <AvatarFallback class="text-xl">
                        {{ getInitials(user.name) }}
                    </AvatarFallback>
                </Avatar>

                <div class="flex items-center gap-2">
                    <input
                        ref="avatarInput"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                        class="hidden"
                        @change="onAvatarChange"
                    />
                    <Button
                        type="button"
                        variant="outline"
                        :disabled="processing"
                        data-test="change-avatar-button"
                        @click="selectAvatarFile"
                    >
                        Change photo
                    </Button>
                    <Button
                        v-if="user.avatar"
                        type="button"
                        variant="ghost"
                        :disabled="processing"
                        data-test="remove-avatar-button"
                        @click="removeAvatar"
                    >
                        Remove
                    </Button>
                </div>
            </div>
            <InputError :message="avatarForm.errors.avatar" />
        </div>

        <Form
            v-bind="ProfileController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing: profileProcessing }"
        >
            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full"
                    name="name"
                    :default-value="user.name"
                    required
                    autocomplete="name"
                    placeholder="Full name"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    class="mt-1 block w-full"
                    name="email"
                    :default-value="user.email"
                    required
                    autocomplete="username"
                    placeholder="Email address"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <div v-if="page.props.mustVerifyEmail && !user.email_verified_at">
                <p class="-mt-4 text-sm text-muted-foreground">
                    Your email address is unverified.
                    <Link
                        :href="send()"
                        as="button"
                        class="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-if="page.props.status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="profileProcessing" data-test="update-profile-button"
                    >Save</Button
                >
            </div>
        </Form>
    </div>

    <DeleteUser />
</template>
