<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { reactive, ref } from 'vue';
import type { EventImage } from '@/types/events';

interface EventDetail {
    id: string;
    type: string;
    status: string;
    title: string;
    description: string;
    organizer: string;
    venue: string;
    location: string;
    starts_at: number;
    ends_at: number;
    min_price: string;
    currency: string;
    capacity: number;
    tags: string[];
    images: EventImage[];
    attendee_count: number;
}

const props = defineProps<{ event: EventDetail }>();

const form = reactive({ name: '', email: '' });
const submitting = ref(false);
const message = ref('');
const success = ref(false);
const error = ref('');
const activeImage = ref(0);

const bannerSrc = props.event.images.length > 0
    ? props.event.images[0]!.path
    : '/images/events/banner.svg';

async function submit() {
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
                    (document.querySelector('meta[name="csrf-token"]') as HTMLMetaElement)?.content ?? '',
            },
            body: JSON.stringify({ name: form.name, email: form.email }),
        });

        const data = await res.json();

        if (!res.ok) {
            const errs: Record<string, string[]> = data.errors ?? {};
            error.value = Object.values(errs).flat().join(' ') || data.message || 'Something went wrong.';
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

function formatPrice(price: string, currency: string): string {
    const num = parseFloat(price);
    if (isNaN(num) || num === 0) return 'Free';
    return new Intl.NumberFormat('en-US', { style: 'currency', currency }).format(num);
}
</script>

<template>
    <Head :title="`Register — ${event.title}`" />

    <div class="min-h-screen bg-gradient-to-b from-slate-950 to-slate-900">

        <!-- Banner image -->
        <div class="relative h-64 w-full overflow-hidden sm:h-80 lg:h-96">
            <img
                :src="bannerSrc"
                :alt="event.title"
                class="h-full w-full object-cover"
            />
            <!-- Dark overlay gradient for readability -->
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-transparent" />

            <!-- Back link overlaid on banner -->
            <div class="absolute top-4 left-4">
                <a
                    href="javascript:history.back()"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-white/15 bg-black/40 px-3 py-1.5 text-sm text-white/80 backdrop-blur-sm transition hover:border-white/30 hover:text-white"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    Back
                </a>
            </div>

            <!-- Event type badge overlaid on banner -->
            <div class="absolute bottom-4 left-4">
                <span class="rounded-full border border-white/20 bg-black/50 px-3 py-1 text-xs font-medium capitalize text-white/90 backdrop-blur-sm">
                    {{ event.type }}
                </span>
            </div>
        </div>

        <!-- Page body -->
        <div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="grid gap-8 lg:grid-cols-[1fr_380px]">

                <!-- Left: event details + image gallery -->
                <div class="flex flex-col gap-6">

                    <!-- Title & status -->
                    <div>
                        <div class="mb-2 flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
                                :class="{
                                    'bg-emerald-500/20 text-emerald-300': event.status === 'published',
                                    'bg-red-500/20 text-red-300': event.status === 'cancelled',
                                    'bg-amber-500/20 text-amber-300': event.status === 'sold_out',
                                    'bg-slate-500/20 text-slate-300': event.status === 'draft',
                                }"
                            >
                                {{ event.status.replace('_', ' ') }}
                            </span>
                            <span class="text-sm font-semibold text-amber-300">
                                {{ formatPrice(event.min_price, event.currency) }}
                            </span>
                        </div>
                        <h1 class="text-2xl font-bold text-white sm:text-3xl">{{ event.title }}</h1>
                        <p v-if="event.organizer" class="mt-1 text-sm text-white/50">
                            Organized by <span class="text-white/70">{{ event.organizer }}</span>
                        </p>
                    </div>

                    <!-- Meta info -->
                    <div class="grid gap-3 rounded-2xl border border-white/8 bg-white/4 p-4 sm:grid-cols-2">
                        <div v-if="event.starts_at" class="flex items-start gap-3">
                            <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-500/20">
                                <svg class="h-4 w-4 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs text-white/40">Date &amp; Time</p>
                                <p class="text-sm text-white/80">{{ formatDate(event.starts_at) }}</p>
                            </div>
                        </div>
                        <div v-if="event.venue || event.location" class="flex items-start gap-3">
                            <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-500/20">
                                <svg class="h-4 w-4 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs text-white/40">Location</p>
                                <p class="text-sm text-white/80">{{ event.venue ? `${event.venue}, ` : '' }}{{ event.location }}</p>
                            </div>
                        </div>
                        <div v-if="event.capacity > 0" class="flex items-start gap-3">
                            <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-cyan-500/20">
                                <svg class="h-4 w-4 text-cyan-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs text-white/40">Capacity</p>
                                <p class="text-sm text-white/80">{{ event.capacity.toLocaleString() }} seats</p>
                            </div>
                        </div>
                        <div v-if="event.attendee_count > 0" class="flex items-start gap-3">
                            <div class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-500/20">
                                <svg class="h-4 w-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs text-white/40">Registered</p>
                                <p class="text-sm text-white/80">{{ event.attendee_count.toLocaleString() }} attending</p>
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div v-if="event.description">
                        <h2 class="mb-2 text-sm font-semibold uppercase tracking-wider text-white/40">About</h2>
                        <p class="leading-relaxed text-white/70">{{ event.description }}</p>
                    </div>

                    <!-- Tags -->
                    <div v-if="event.tags.length > 0" class="flex flex-wrap gap-2">
                        <span
                            v-for="tag in event.tags"
                            :key="tag"
                            class="rounded-full border border-white/10 bg-white/5 px-3 py-1 text-xs text-white/50"
                        >
                            {{ tag }}
                        </span>
                    </div>

                    <!-- Image gallery -->
                    <div v-if="event.images.length > 0">
                        <h2 class="mb-3 text-sm font-semibold uppercase tracking-wider text-white/40">Photos</h2>

                        <!-- Large active image -->
                        <div class="relative mb-3 aspect-video w-full overflow-hidden rounded-2xl border border-white/10 bg-slate-800">
                            <img
                                :src="event.images[activeImage]!.path"
                                :alt="`${event.title} — photo ${activeImage + 1}`"
                                class="h-full w-full object-cover transition-opacity duration-300"
                            />
                        </div>

                        <!-- Thumbnail strip (shows all images) -->
                        <div v-if="event.images.length > 1" class="flex gap-2 overflow-x-auto pb-1">
                            <button
                                v-for="(img, i) in event.images"
                                :key="img.id"
                                class="relative h-16 w-24 shrink-0 overflow-hidden rounded-lg border-2 transition-all duration-200"
                                :class="i === activeImage ? 'border-indigo-400' : 'border-white/10 opacity-60 hover:opacity-90'"
                                @click="activeImage = i"
                            >
                                <img
                                    :src="img.path"
                                    :alt="`Photo ${i + 1}`"
                                    class="h-full w-full object-cover"
                                />
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Right: registration form -->
                <div class="lg:sticky lg:top-6 lg:self-start">
                    <div class="rounded-2xl border border-white/10 bg-slate-900/80 p-6 backdrop-blur-xl">

                        <!-- Success state -->
                        <div
                            v-if="success"
                            class="flex flex-col items-center gap-4 py-4 text-center"
                        >
                            <div class="flex h-16 w-16 items-center justify-center rounded-full bg-emerald-500/20">
                                <svg class="h-8 w-8 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                            <div>
                                <h3 class="text-lg font-semibold text-white">You're registered!</h3>
                                <p class="mt-1 text-sm text-white/60">{{ message }}</p>
                            </div>
                            <a
                                href="javascript:history.back()"
                                class="mt-2 rounded-xl border border-white/10 px-5 py-2 text-sm text-white/70 transition hover:border-white/20 hover:text-white"
                            >
                                Back to events
                            </a>
                        </div>

                        <!-- Form -->
                        <template v-else>
                            <h2 class="mb-1 text-lg font-semibold text-white">Register for this event</h2>
                            <p class="mb-5 text-sm text-white/50">Fill in your details to secure your spot.</p>

                            <form class="flex flex-col gap-4" @submit.prevent="submit">
                                <div class="flex flex-col gap-1.5">
                                    <label for="reg-name" class="text-xs font-medium uppercase tracking-wider text-white/50">
                                        Your Name
                                    </label>
                                    <input
                                        id="reg-name"
                                        v-model="form.name"
                                        type="text"
                                        placeholder="Jane Doe"
                                        required
                                        class="rounded-xl border border-white/10 bg-white/5 px-3 py-2.5 text-sm text-white placeholder-white/30 transition focus:border-white/30 focus:ring-1 focus:ring-white/20 focus:outline-none"
                                    />
                                </div>

                                <div class="flex flex-col gap-1.5">
                                    <label for="reg-email" class="text-xs font-medium uppercase tracking-wider text-white/50">
                                        Email Address
                                    </label>
                                    <input
                                        id="reg-email"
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
                                    class="mt-1 flex items-center justify-center gap-2 rounded-xl bg-indigo-500 px-5 py-3 text-sm font-semibold text-white transition-all duration-200 hover:bg-indigo-400 active:scale-95 disabled:opacity-50"
                                >
                                    <svg
                                        v-if="submitting"
                                        class="h-4 w-4 animate-spin"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                    >
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                                    </svg>
                                    {{ submitting ? 'Registering…' : 'Register Now' }}
                                </button>
                            </form>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
