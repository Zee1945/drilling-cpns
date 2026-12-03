<script setup lang="ts">
import { useId } from 'vue';

defineProps<{ label: string; type?: string; error?: string; autocomplete?: string }>();
const model = defineModel<string>({ required: true });
const id = useId();
</script>

<template>
    <div class="mb-4">
        <label :for="id" class="mb-1 block font-medium">{{ label }}</label>
        <input :id="id" v-model="model" class="field" :type="type ?? 'text'" :autocomplete="autocomplete" required :aria-invalid="!!error" :aria-describedby="error ? `${id}-e` : undefined" />
        <p v-if="error" :id="`${id}-e`" role="alert" class="mt-1 text-sm text-bad">{{ error }}</p>
    </div>
</template>
