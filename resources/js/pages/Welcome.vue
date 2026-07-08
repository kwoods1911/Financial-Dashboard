<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Atlantic Analytics — Sales Dashboard">
        <link rel="preconnect" href="https://rsms.me/" />
        <link rel="stylesheet" href="https://rsms.me/inter/inter.css" />
    </Head>

    <div class="flex min-h-screen flex-col bg-[#FDFDFC] text-[#1b1b18] dark:bg-[#0a0a0a] dark:text-[#EDEDEC]">
        <!-- Auth-aware header -->
        <header class="w-full px-6 py-4 lg:px-12">
            <nav class="flex items-center justify-between">
                <span class="font-semibold">Atlantic Analytics</span>
                <div class="flex items-center gap-4 text-sm">
                    <Link
                        v-if="$page.props.auth.user"
                        :href="route('dashboard')"
                        class="inline-block rounded-sm border border-[#19140035] px-5 py-1.5 leading-normal hover:border-[#1915014a] dark:border-[#3E3E3A] dark:hover:border-[#62605b]"
                    >
                        Dashboard
                    </Link>
                    <template v-else>
                        <Link
                            :href="route('login')"
                            class="inline-block rounded-sm border border-transparent px-5 py-1.5 leading-normal hover:border-[#19140035] dark:hover:border-[#3E3E3A]"
                        >
                            Log in
                        </Link>
                        <Link
                            :href="route('register')"
                            class="inline-block rounded-sm border border-[#19140035] px-5 py-1.5 leading-normal hover:border-[#1915014a] dark:border-[#3E3E3A] dark:hover:border-[#62605b]"
                        >
                            Register
                        </Link>
                    </template>
                </div>
            </nav>
        </header>

        <!-- Hero -->
        <main class="flex flex-1 flex-col items-center justify-center px-6 text-center">
            <h1 class="max-w-2xl text-4xl font-bold tracking-tight lg:text-5xl">
                Sales analytics, at a glance
            </h1>
            <p class="mt-4 max-w-xl text-lg text-[#706f6c] dark:text-[#A1A09A]">
                A real-time dashboard for tracking revenue, orders, and customer trends —
                with multi-currency revenue normalized to USD using live exchange rates.
            </p>

            <div class="mt-8 flex flex-col items-center gap-3 sm:flex-row">
                <Link
                    :href="route('demo.login')"
                    class="inline-block rounded-md border border-black bg-[#1b1b18] px-6 py-2.5 text-sm font-medium text-white transition hover:bg-black dark:border-[#eeeeec] dark:bg-[#eeeeec] dark:text-[#1C1C1A] dark:hover:bg-white"
                >
                    View Live Demo
                </Link>
                <a
                    href="https://github.com/kwoods1911/Financial-Dashboard"
                    target="_blank"
                    class="inline-block rounded-md border border-[#19140035] px-6 py-2.5 text-sm font-medium hover:border-[#1915014a] dark:border-[#3E3E3A] dark:hover:border-[#62605b]"
                >
                    View Source
                </a>
            </div>

            <p class="mt-6 text-xs text-[#706f6c] dark:text-[#A1A09A]">
                Built with Laravel, Vue, and Inertia · No signup required
            </p>
        </main>
    </div>
</template>