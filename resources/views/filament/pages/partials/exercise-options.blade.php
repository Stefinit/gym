<template x-for="group in groups()" :key="group.name">
    <div>
        <div class="px-3 pt-3 pb-1 text-xs font-semibold uppercase tracking-wide text-gray-400" x-text="group.name"></div>
        <template x-for="opt in group.items" :key="opt.id">
            <button type="button" @click="pick(opt)"
                    class="block w-full rounded-lg px-3 py-3 text-left text-sm text-gray-900 hover:bg-gray-100 dark:text-white dark:hover:bg-white/10"
                    x-text="opt.name"></button>
        </template>
    </div>
</template>
<div x-show="!groups().length" class="px-3 py-6 text-center text-sm text-gray-400">Niciun rezultat</div>
