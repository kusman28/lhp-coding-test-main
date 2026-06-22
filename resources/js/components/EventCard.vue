<script setup lang="ts">
import { computed, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import type { EventVisual } from '@/types/events';

const props = defineProps<{
    event: EventVisual;
}>();

const imageIndex = ref(0);

const currentImage = computed(() =>
    props.event.images.length > 0 ? props.event.images[imageIndex.value] : null,
);

const statusColors: Record<string, string> = {
    published: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
    draft: 'bg-slate-500/20 text-slate-300 border-slate-500/30',
    cancelled: 'bg-red-500/20 text-red-300 border-red-500/30',
    sold_out: 'bg-amber-500/20 text-amber-300 border-amber-500/30',
};

const typeColors: Record<string, string> = {
    concert: 'bg-purple-500/20 text-purple-300',
    conference: 'bg-blue-500/20 text-blue-300',
    meetup: 'bg-green-500/20 text-green-300',
    workshop: 'bg-indigo-500/20 text-indigo-300',
    festival: 'bg-yellow-500/20 text-yellow-300',
    sports: 'bg-orange-500/20 text-orange-300',
    networking: 'bg-cyan-500/20 text-cyan-300',
    exhibition: 'bg-rose-500/20 text-rose-300',
};

function formatDate(ts: number): string {
    if (!ts) return '—';
    return new Intl.DateTimeFormat('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
        timeZoneName: 'short',
    }).format(new Date(ts * 1000));
}

function formatTime(ts: number): string {
    if (!ts) return '';
    return new Intl.DateTimeFormat('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        timeZoneName: 'short',
    }).format(new Date(ts * 1000));
}

function prevImage() {
    if (props.event.images.length > 1) {
        imageIndex.value =
            (imageIndex.value - 1 + props.event.images.length) %
            props.event.images.length;
    }
}

function nextImage() {
    if (props.event.images.length > 1) {
        imageIndex.value = (imageIndex.value + 1) % props.event.images.length;
    }
}

function formatPrice(price: string, currency: string): string {
    const num = parseFloat(price);
    if (isNaN(num) || num === 0) return 'Free';
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
    }).format(num);
}
</script>

<template>
    <article
        class="group flex flex-col overflow-hidden rounded-2xl border border-white/10 bg-white/5 backdrop-blur-sm transition-all duration-300 hover:-translate-y-1 hover:border-white/20 hover:shadow-xl hover:shadow-black/30"
    >
        <!-- Image carousel -->
        <div class="relative h-48 overflow-hidden bg-slate-800">
            <img
                v-if="currentImage"
                :src="currentImage.path"
                :alt="event.title"
                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
            />
            <div
                v-else
                class="flex h-full w-full items-center justify-center bg-gradient-to-br from-slate-700 to-slate-900"
            >
                <span class="text-4xl opacity-40">🎭</span>
            </div>

            <!-- Image nav dots -->
            <div
                v-if="event.images.length > 1"
                class="absolute inset-x-0 bottom-2 flex justify-center gap-1.5"
            >
                <button
                    v-for="(img, i) in event.images"
                    :key="img.id"
                    class="h-1.5 rounded-full transition-all duration-200"
                    :class="
                        i === imageIndex ? 'w-4 bg-white' : 'w-1.5 bg-white/50'
                    "
                    @click.prevent="imageIndex = i"
                />
            </div>

            <!-- Arrow navigation -->
            <template v-if="event.images.length > 1">
                <button
                    class="absolute top-1/2 left-2 -translate-y-1/2 rounded-full bg-black/40 p-1 opacity-0 transition-opacity duration-200 group-hover:opacity-100 hover:bg-black/60"
                    @click.prevent="prevImage"
                >
                    <svg
                        class="h-4 w-4 text-white"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M15 19l-7-7 7-7"
                        />
                    </svg>
                </button>
                <button
                    class="absolute top-1/2 right-2 -translate-y-1/2 rounded-full bg-black/40 p-1 opacity-0 transition-opacity duration-200 group-hover:opacity-100 hover:bg-black/60"
                    @click.prevent="nextImage"
                >
                    <svg
                        class="h-4 w-4 text-white"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M9 5l7 7-7 7"
                        />
                    </svg>
                </button>
            </template>

            <!-- Status badge -->
            <span
                class="absolute top-3 right-3 rounded-full border px-2 py-0.5 text-xs font-medium capitalize"
                :class="
                    statusColors[event.status] ??
                    'border-slate-500/30 bg-slate-500/20 text-slate-300'
                "
            >
                {{ event.status.replace('_', ' ') }}
            </span>
        </div>

        <!-- Content -->
        <div class="flex flex-1 flex-col gap-3 p-4">
            <!-- Type + price row -->
            <div class="flex items-center justify-between">
                <span
                    class="rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
                    :class="
                        typeColors[event.type] ??
                        'bg-slate-500/20 text-slate-300'
                    "
                >
                    {{ event.type }}
                </span>
                <span class="text-sm font-semibold text-amber-300">
                    {{ formatPrice(event.min_price, event.currency) }}
                </span>
            </div>

            <!-- Title -->
            <h3
                class="line-clamp-2 text-base leading-snug font-semibold text-white"
            >
                {{ event.title }}
            </h3>

            <!-- Description -->
            <p class="line-clamp-2 text-sm leading-relaxed text-white/60">
                {{ event.description }}
            </p>

            <!-- Meta -->
            <div
                class="mt-auto flex flex-col gap-1.5 border-t border-white/10 pt-3"
            >
                <!-- Date -->
                <div class="flex items-start gap-2 text-xs text-white/70">
                    <svg
                        class="mt-0.5 h-3.5 w-3.5 shrink-0 text-white/40"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"
                        />
                    </svg>
                    <span
                        >{{ formatDate(event.starts_at) }} &middot;
                        {{ formatTime(event.starts_at) }}</span
                    >
                </div>

                <!-- Location -->
                <div class="flex items-start gap-2 text-xs text-white/70">
                    <svg
                        class="mt-0.5 h-3.5 w-3.5 shrink-0 text-white/40"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                        />
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                        />
                    </svg>
                    <span class="line-clamp-1"
                        >{{ event.venue ? `${event.venue}, ` : ''
                        }}{{ event.location }}</span
                    >
                </div>

                <!-- Attendees -->
                <div
                    v-if="event.attendee_count > 0"
                    class="flex items-center gap-2 text-xs text-white/50"
                >
                    <svg
                        class="h-3.5 w-3.5 shrink-0"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="2"
                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"
                        />
                    </svg>
                    {{ event.attendee_count.toLocaleString() }} attending
                </div>
            </div>

            <!-- Register button -->
            <a
                v-if="event.status === 'published'"
                :href="`/events/${event.id}/register`"
                class="mt-1 block w-full rounded-xl bg-white/10 px-4 py-2 text-center text-sm font-medium text-white transition-all duration-200 hover:bg-white/20 active:scale-95"
                @click.prevent="router.visit(`/events/${event.id}/register`)"
            >
                Register Event
            </a>
        </div>
    </article>
</template>
