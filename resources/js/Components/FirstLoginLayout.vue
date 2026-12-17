<script setup>
import { Head, Link } from '@inertiajs/vue3';
import Stepper from '@/Components/Stepper.vue';

defineProps({
    title: { type: String, required: true },
    step: { type: Number, default: null },
    account: { type: String, default: null },
});

const resetUrl = route('first-login.reset');
</script>

<template>
    <Head :title="title" />

    <div class="flex min-h-screen flex-col items-center justify-center bg-gray-50 px-4 py-12">
        <div class="mb-8 flex items-center gap-2 text-gray-900">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-white">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="5" y="11" width="14" height="9" rx="2" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M8 11V7a4 4 0 118 0v4" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
            </span>
            <span class="text-base font-semibold">Première connexion</span>
        </div>

        <div class="w-full max-w-md rounded-2xl border border-gray-100 bg-white p-8 shadow-lg shadow-gray-200/50">
            <Stepper v-if="step" :current="step" />
            <h1 class="mb-6 text-xl font-semibold text-gray-900">{{ title }}</h1>
            <div
                v-if="account"
                class="-mt-3 mb-6 flex items-center justify-between gap-3 rounded-lg bg-gray-50 px-3 py-2 text-sm"
            >
                <span class="truncate text-gray-600">
                    Compte : <span class="font-medium text-gray-900">{{ account }}</span>
                </span>
                <Link
                    :href="resetUrl"
                    method="post"
                    as="button"
                    class="shrink-0 font-medium text-indigo-600 hover:text-indigo-500 focus:outline-none focus:underline"
                >
                    Ce n'est pas vous ?
                </Link>
            </div>
            <slot />
        </div>
    </div>
</template>
