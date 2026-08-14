<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { dashboard, login } from '@/routes';
import { register } from '@/routes';

const page = usePage();
const dashboardUrl = computed(() =>
    page.props.currentTenant ? dashboard(page.props.currentTenant.slug).url : '/',
);
</script>

<template>
    <Head title="Welcome">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>
    <div
        class="flex min-h-screen flex-col items-center bg-[#FDFDFC] p-6 text-[#1b1b18] lg:justify-center lg:p-8 dark:bg-[#0a0a0a]"
    >
        <header
            class="mb-6 w-full max-w-[335px] text-sm not-has-[nav]:hidden lg:max-w-4xl"
        >
            <nav class="flex items-center justify-end gap-4">
                <Link
                    v-if="$page.props.auth.user"
                    :href="dashboardUrl"
                    class="inline-block rounded-sm border border-[#19140035] px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover:border-[#1915014a] dark:border-[#3E3E3A] dark:text-[#EDEDEC] dark:hover:border-[#62605b]"
                >
                    Dashboard
                </Link>
                <template v-else>
                    <Link
                        :href="login()"
                        class="inline-block rounded-sm border border-transparent px-5 py-1.5 text-sm leading-normal text-[#1b1b18] hover:border-[#19140035] dark:text-[#EDEDEC] dark:hover:border-[#3E3E3A]"
                    >
                        Log in
                    </Link>
                    <Link
                        :href="register()"
                        class="inline-block rounded-sm bg-[#1b1b18] px-5 py-1.5 text-sm leading-normal text-[#FDFDFC] hover:bg-black dark:bg-[#EDEDEC] dark:text-[#0a0a0a]"
                    >
                        Register
                    </Link>
                </template>
            </nav>
        </header>
        <div
            class="flex w-full items-center justify-center opacity-100 transition-opacity duration-750 lg:grow starting:opacity-0"
        >
            <main
                class="flex w-full max-w-[335px] flex-col-reverse overflow-hidden rounded-lg lg:max-w-4xl lg:flex-row"
            >
                <div
                    class="w-full max-w-[335px] shrink-0 rounded-b-lg bg-[#f4f5f3] px-6 py-10 dark:bg-[#161616] lg:w-[340px] lg:max-w-none lg:rounded-b-none lg:rounded-bl-xl lg:rounded-tl-xl"
                >
                    <h1
                        class="mb-1 text-xl font-semibold text-[#1b1b18] dark:text-[#EDEDEC]"
                    >
                        Laravel
                    </h1>
                    <p class="mb-4 text-sm leading-relaxed text-[#71717a] dark:text-[#A1A1AA]">
                        You have selected the <strong>Vite + Vue</strong> starter kit.
                    </p>

                    <div class="space-y-3 text-sm leading-relaxed text-[#1b1b18] dark:text-[#EDEDEC]">
                        <p>
                            Get started by editing
                            <code class="rounded-sm bg-[#e8e9e7] px-1.5 py-0.5 text-sm font-medium dark:bg-[#2a2a2a]">resources/js/pages/Welcome.vue</code>.
                        </p>
                        <p>
                            This starter kit uses
                            <a href="https://inertiajs.com" class="underline hover:text-black dark:hover:text-white" target="_blank">Inertia.js</a>
                            to connect your Vue frontend to a Laravel backend, without
                            API endpoints.
                        </p>
                        <p>
                            Once you have created a few controllers and route definitions, start
                            building your application.
                        </p>
                    </div>
                </div>
                <div
                    class="w-full bg-white lg:grow lg:rounded-r-xl"
                >
                    <div class="flex h-full items-center justify-center p-10 lg:p-16">
                        <div class="relative">
                            <div
                                class="absolute -inset-24 rounded-full bg-gradient-to-br from-[#e2e4e0] to-transparent opacity-50 blur-3xl dark:from-[#2a2d27] dark:opacity-30"
                            ></div>
                            <img
                                class="relative h-16 w-16 rounded-full shadow-lg dark:shadow-none"
                                src="https://laravel.com/img/logomark.min.svg"
                                alt="Laravel"
                            />
                        </div>
                    </div>
                </div>
            </main>
        </div>
        <div class="hidden h-14.5 lg:block"></div>
    </div>
</template>
