<script setup lang="ts">
import { reactive, watch } from 'vue';
import type { VisualFilters } from '@/types/events';

const props = defineProps<{
    modelValue: VisualFilters;
    types: string[];
    cities: string[];
}>();

const emit = defineEmits<{
    'update:modelValue': [value: VisualFilters];
    apply: [];
}>();

const local = reactive<VisualFilters>({ ...props.modelValue });

watch(
    () => props.modelValue,
    (v) => Object.assign(local, v),
    { deep: true },
);

function apply() {
    emit('update:modelValue', { ...local });
    emit('apply');
}

function reset() {
    local.type = null;
    local.from = null;
    local.to = null;
    local.city = null;
    apply();
}

const inputClass =
    'w-full rounded-xl border border-white/10 bg-white/5 px-3 py-2 text-sm text-white placeholder-white/30 backdrop-blur-sm transition focus:border-white/30 focus:outline-none focus:ring-1 focus:ring-white/20';
</script>

<template>
    <div class="flex flex-wrap items-end gap-3">
        <!-- Type -->
        <div class="flex min-w-[160px] flex-col gap-1.5">
            <label class="text-xs font-medium text-white/50 uppercase tracking-wider">Type</label>
            <select v-model="local.type" :class="inputClass">
                <option :value="null">All types</option>
                <option v-for="t in types" :key="t" :value="t" class="bg-slate-800 capitalize">
                    {{ t }}
                </option>
            </select>
        </div>

        <!-- City -->
        <div class="flex min-w-[200px] flex-1 flex-col gap-1.5">
            <label class="text-xs font-medium text-white/50 uppercase tracking-wider">City</label>
            <select v-model="local.city" :class="inputClass">
                <option :value="null">All cities</option>
                <option v-for="c in cities" :key="c" :value="c" class="bg-slate-800">{{ c }}</option>
            </select>
        </div>

        <!-- From date -->
        <div class="flex min-w-[150px] flex-col gap-1.5">
            <label class="text-xs font-medium text-white/50 uppercase tracking-wider">From</label>
            <input v-model="local.from" type="date" :class="inputClass" />
        </div>

        <!-- To date -->
        <div class="flex min-w-[150px] flex-col gap-1.5">
            <label class="text-xs font-medium text-white/50 uppercase tracking-wider">To</label>
            <input v-model="local.to" type="date" :class="inputClass" />
        </div>

        <!-- Actions -->
        <div class="flex gap-2">
            <button
                class="rounded-xl bg-white px-5 py-2 text-sm font-semibold text-slate-900 transition-all duration-200 hover:bg-white/90 active:scale-95"
                @click="apply"
            >
                Filter
            </button>
            <button
                class="rounded-xl border border-white/10 px-4 py-2 text-sm text-white/60 transition-all duration-200 hover:border-white/20 hover:text-white active:scale-95"
                @click="reset"
            >
                Reset
            </button>
        </div>
    </div>
</template>
