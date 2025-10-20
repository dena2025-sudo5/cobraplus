<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: String,
    as: String,
});
</script>

<template>
    <div>
        <button v-if="as == 'button'" type="submit" class="flex items-center w-full px-3 py-2 text-start text-xs leading-4 text-gray-600 hover:bg-gray-50 hover:text-gray-800 focus:outline-none focus:bg-gray-50 transition-colors duration-150 ease-in-out">
            <slot />
        </button>

        <a v-else-if="as =='a'" :href="href" class="flex items-center px-3 py-2 text-xs leading-4 text-gray-600 hover:bg-gray-50 hover:text-gray-800 focus:outline-none focus:bg-gray-50 transition-colors duration-150 ease-in-out">
            <slot />
        </a>

        <Link v-else :href="href" class="flex items-center px-3 py-2 text-xs leading-4 text-gray-600 hover:bg-gray-50 hover:text-gray-800 focus:outline-none focus:bg-gray-50 transition-colors duration-150 ease-in-out">
            <slot />
        </Link>
    </div>
</template>
