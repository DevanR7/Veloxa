<script setup>
defineProps({
    open: {
        type: Boolean,
        default: false
    },
    duration: {
        type: [Number, String],
        default: 300
    }
});
</script>

<template>
    <div 
        class="grid transition-all ease-in-out overflow-hidden"
        :class="[
            open ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0',
            duration === 200 ? 'duration-200' : (duration === 500 ? 'duration-500' : 'duration-300')
        ]"
    >
        <div class="overflow-hidden min-h-0">
            <slot />
        </div>
    </div>
</template>
