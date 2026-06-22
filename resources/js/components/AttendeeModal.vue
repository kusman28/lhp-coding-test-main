<script setup lang="ts">
import { reactive, ref, watch } from 'vue';
import type { EventVisual } from '@/types/events';

const props = defineProps<{
    event: EventVisual | null;
}>();

const emit = defineEmits<{
    close: [];
}>();

const form = reactive({ name: '', email: '' });
const submitting = ref(false);
const message = ref('');
const success = ref(false);
const error = ref('');

watch(
    () => props.event,
    () => {
        form.name = '';
        form.email = '';
        message.value = '';
        success.value = false;
        error.value = '';
    },
);

async function submit() {
    if (!props.event) return;
    submitting.value = true;
    error.value = '';
    message.value = '';

    try {
        const res = await fetch(`/events/${props.event.id}/attendees`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN':
                    (
                        document.querySelector(
                            'meta[name="csrf-token"]',
                        ) as HTMLMetaElement
                    )?.content ?? '',
            },
            body: JSON.stringify({ name: form.name, email: form.email }),
        });

        const data = await res.json();

        if (!res.ok) {
            const errs: Record<string, string[]> = data.errors ?? {};
            error.value =
                Object.values(errs).flat().join(' ') ||
                data.message ||
                'Something went wrong.';
            return;
        }

        success.value = true;
        message.value = data.message;
    } catch {
        error.value = 'Network error. Please try again.';
    } finally {
        submitting.value = false;
    }
}

function formatDate(ts: number): string {
    if (!ts) return '—';
    return new Intl.DateTimeFormat('en-US', {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: 'numeric',
        minute: '2-digit',
        timeZoneName: 'short',
    }).format(new Date(ts * 1000));
}
</script>

<template>
    <Transition name="modal">
        <div
            v-if="event"
            class="fixed inset-0 z-50 flex items-center justify-center p-4"
            @click.self="emit('close')"
        >
            <!-- Backdrop -->
            <div
                class="absolute inset-0 bg-black/60 backdrop-blur-sm"
                @click="emit('close')"
            />

            <!-- Dialog -->
            <div
                class="relative z-10 w-full max-w-md rounded-2xl border border-white/10 bg-slate-900/95 p-6 shadow-2xl backdrop-blur-xl"
            >
                <!-- Close -->
                <button
                    class="absolute top-4 right-4 rounded-full p-1.5 text-white/40 transition hover:bg-white/10 hover:text-white"
                    @click="emit('close')"
                >
                    <svg
                        class="h-5 w-5"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M6 18L18 6M6 6l12 12"
                        />
                    </svg>
                </button>

                <h2 class="mb-1 text-lg font-semibold text-white">
                    Register Event
                </h2>
                <p class="mb-4 text-sm text-white/50">
                    <span class="font-medium text-white/80">{{
                        event.title
                    }}</span
                    ><br />
                    {{ formatDate(event.starts_at) }}
                </p>

                <!-- Success state -->
                <div
                    v-if="success"
                    class="flex flex-col items-center gap-3 rounded-xl border border-emerald-500/30 bg-emerald-500/10 p-5 text-center"
                >
                    <span class="text-3xl">🎉</span>
                    <p class="text-sm text-emerald-300">{{ message }}</p>
                    <button
                        class="mt-1 rounded-xl bg-emerald-500/20 px-5 py-2 text-sm font-medium text-emerald-300 hover:bg-emerald-500/30"
                        @click="emit('close')"
                    >
                        Done
                    </button>
                </div>

                <!-- Form -->
                <form
                    v-else
                    class="flex flex-col gap-4"
                    @submit.prevent="submit"
                >
                    <div class="flex flex-col gap-1.5">
                        <label
                            for="attendee-name"
                            class="text-xs font-medium tracking-wider text-white/50 uppercase"
                        >
                            Your Name
                        </label>
                        <input
                            id="attendee-name"
                            v-model="form.name"
                            type="text"
                            placeholder="Jane Doe"
                            required
                            class="rounded-xl border border-white/10 bg-white/5 px-3 py-2.5 text-sm text-white placeholder-white/30 transition focus:border-white/30 focus:ring-1 focus:ring-white/20 focus:outline-none"
                        />
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label
                            for="attendee-email"
                            class="text-xs font-medium tracking-wider text-white/50 uppercase"
                        >
                            Email Address
                        </label>
                        <input
                            id="attendee-email"
                            v-model="form.email"
                            type="email"
                            placeholder="jane@example.com"
                            required
                            class="rounded-xl border border-white/10 bg-white/5 px-3 py-2.5 text-sm text-white placeholder-white/30 transition focus:border-white/30 focus:ring-1 focus:ring-white/20 focus:outline-none"
                        />
                    </div>

                    <p
                        v-if="error"
                        class="rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-sm text-red-300"
                    >
                        {{ error }}
                    </p>

                    <button
                        type="submit"
                        :disabled="submitting"
                        class="mt-1 flex items-center justify-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-slate-900 transition-all duration-200 hover:bg-white/90 active:scale-95 disabled:opacity-50"
                    >
                        <svg
                            v-if="submitting"
                            class="h-4 w-4 animate-spin"
                            fill="none"
                            viewBox="0 0 24 24"
                        >
                            <circle
                                class="opacity-25"
                                cx="12"
                                cy="12"
                                r="10"
                                stroke="currentColor"
                                stroke-width="4"
                            />
                            <path
                                class="opacity-75"
                                fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"
                            />
                        </svg>
                        {{ submitting ? 'Registering…' : 'Register Now' }}
                    </button>
                </form>
            </div>
        </div>
    </Transition>
</template>

<style scoped>
.modal-enter-active,
.modal-leave-active {
    transition: opacity 0.2s ease;
}
.modal-enter-from,
.modal-leave-to {
    opacity: 0;
}
.modal-enter-active .relative,
.modal-leave-active .relative {
    transition: transform 0.2s ease;
}
.modal-enter-from .relative {
    transform: scale(0.95) translateY(8px);
}
.modal-leave-to .relative {
    transform: scale(0.95) translateY(8px);
}
</style>
