<script setup lang="ts">
defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div class="flex min-h-svh flex-col bg-muted lg:flex-row">
        <!-- Identity panel: the Kelurahan's letterhead, in the app's navy and gold. -->
        <aside
            class="relative flex flex-col justify-center overflow-hidden bg-sidebar px-6 py-10 text-sidebar-foreground lg:w-[46%] lg:px-14"
        >
            <div
                class="absolute inset-x-0 top-0 h-1.5 bg-sidebar-primary"
                aria-hidden="true"
            />
            <div
                class="pointer-events-none absolute -right-24 -bottom-24 size-96 rounded-full border-[40px] border-white/5"
                aria-hidden="true"
            />
            <div
                class="relative flex items-center gap-4 lg:flex-col lg:items-start lg:gap-6"
            >
                <img
                    src="/images/pemkot-surabaya.png"
                    alt="Lambang Kota Surabaya"
                    class="h-16 w-auto lg:h-28"
                />
                <div class="grid gap-1">
                    <p
                        class="text-xs font-semibold tracking-[0.2em] text-sidebar-primary uppercase lg:text-sm"
                    >
                        Pemerintah Kota Surabaya
                    </p>
                    <p
                        class="text-xl font-bold tracking-wide text-white uppercase lg:text-3xl"
                    >
                        Kelurahan Manukan Kulon
                    </p>
                    <p class="text-sm lg:mt-2 lg:text-base">
                        Sistem Informasi Pendataan Outreach
                    </p>
                </div>
            </div>
            <p
                class="relative mt-10 hidden max-w-md text-sm text-sidebar-foreground/70 lg:block"
            >
                Pendataan Outreach, formulir Mustahik dan Had Kifayah,
                pengesahan Kepala, dan dokumen PDF dalam satu tempat.
            </p>
        </aside>

        <main class="flex flex-1 items-center justify-center p-6 md:p-10">
            <div
                class="w-full max-w-sm rounded-xl border bg-background p-8 shadow-sm"
            >
                <div class="mb-6 grid gap-1.5">
                    <h1 class="text-xl font-semibold text-primary">
                        {{ title }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        {{ description }}
                    </p>
                </div>
                <slot />
            </div>
        </main>
    </div>
</template>
