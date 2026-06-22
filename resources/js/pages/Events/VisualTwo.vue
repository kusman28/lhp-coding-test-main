<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import AttendeeModal from '@/components/AttendeeModal.vue';
import EventFilters from '@/components/EventFilters.vue';
import type {
    EventVisual,
    VisualFilters,
    VisualPaginatedResponse,
} from '@/types/events';

const props = defineProps<{
    filters: VisualFilters;
    types: string[];
    cities: string[];
}>();

const events = ref<EventVisual[]>([]);
const page = ref(0);
const lastPage = ref<number | null>(null);
const total = ref<number | null>(null);
const loading = ref(false);
const hasLoaded = ref(false);
const activeEvent = ref<EventVisual | null>(null);

const filters = reactive<VisualFilters>({ ...props.filters });

const sentinel = ref<HTMLElement | null>(null);
let observer: IntersectionObserver | null = null;

// Group events by month label
const grouped = computed<{ month: string; events: EventVisual[] }[]>(() => {
    const map = new Map<string, EventVisual[]>();
    for (const event of events.value) {
        const month = event.starts_at
            ? new Intl.DateTimeFormat('en-US', {
                  month: 'long',
                  year: 'numeric',
              }).format(new Date(event.starts_at * 1000))
            : 'Unknown Date';
        if (!map.has(month)) map.set(month, []);
        map.get(month)!.push(event);
    }
    return Array.from(map.entries()).map(([month, evs]) => ({
        month,
        events: evs,
    }));
});

const typeColors: Record<string, string> = {
    concert: 'bg-purple-500',
    conference: 'bg-blue-500',
    meetup: 'bg-green-500',
    workshop: 'bg-indigo-500',
    festival: 'bg-yellow-500',
    sports: 'bg-orange-500',
    networking: 'bg-cyan-500',
    exhibition: 'bg-rose-500',
};

const statusColors: Record<string, string> = {
    published: 'text-emerald-400',
    cancelled: 'text-red-400',
    sold_out: 'text-amber-400',
    draft: 'text-slate-400',
};

async function loadMore() {
    if (
        loading.value ||
        (lastPage.value !== null && page.value >= lastPage.value)
    )
        return;

    loading.value = true;
    const params = new URLSearchParams({ page: String(page.value + 1) });
    if (filters.type) params.set('type', filters.type);
    if (filters.from) params.set('from', filters.from);
    if (filters.to) params.set('to', filters.to);
    if (filters.city) params.set('city', filters.city);

    try {
        const res = await fetch(`/events/visual-data?${params}`, {
            headers: { Accept: 'application/json' },
        });
        const data: VisualPaginatedResponse = await res.json();
        events.value.push(...data.data);
        page.value = data.current_page;
        lastPage.value = data.last_page;
        total.value = data.total;
        hasLoaded.value = true;
    } finally {
        loading.value = false;
    }
}

function applyFilters() {
    events.value = [];
    page.value = 0;
    lastPage.value = null;
    total.value = null;
    hasLoaded.value = false;
    loadMore();
}

function formatDay(ts: number): string {
    return new Intl.DateTimeFormat('en-US', {
        weekday: 'short',
        day: 'numeric',
    }).format(new Date(ts * 1000));
}

function formatTime(ts: number): string {
    return new Intl.DateTimeFormat('en-US', {
        hour: 'numeric',
        minute: '2-digit',
        timeZoneName: 'short',
    }).format(new Date(ts * 1000));
}

function formatPrice(price: string, currency: string): string {
    const num = parseFloat(price);
    if (isNaN(num) || num === 0) return 'Free';
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
    }).format(num);
}

onMounted(() => {
    observer = new IntersectionObserver(
        (entries) => {
            if (entries[0]?.isIntersecting) loadMore();
        },
        { rootMargin: '600px' },
    );
    if (sentinel.value) observer.observe(sentinel.value);
    loadMore();
});

onBeforeUnmount(() => observer?.disconnect());
</script>

<template>
    <Head title="Events — Timeline" />

    <div class="min-h-screen bg-gradient-to-b from-slate-950 to-slate-900">
        <!-- Header -->
        <div class="border-b border-white/5 px-6 py-8">
            <div class="mx-auto max-w-7xl">
                <div
                    class="mb-6 flex flex-wrap items-center justify-between gap-3"
                >
                    <div>
                        <h1
                            class="text-3xl font-bold tracking-tight text-white"
                        >
                            Discover Events
                        </h1>
                        <p class="mt-1 text-sm text-white/40">
                            <span v-if="total !== null"
                                >{{ total.toLocaleString() }} events</span
                            >
                            <span v-else>&nbsp;</span>
                        </p>
                    </div>
                    <a
                        href="/events-grid"
                        class="rounded-xl border border-white/10 px-4 py-2 text-sm text-white/60 transition hover:border-white/20 hover:text-white"
                    >
                        ← Switch to Grid
                    </a>
                </div>

                <!-- Filters -->
                <EventFilters
                    v-model="filters"
                    :types="types"
                    :cities="cities"
                    @apply="applyFilters"
                />
            </div>
        </div>

        <!-- Timeline body -->
        <div class="mx-auto max-w-7xl px-6 py-10">
            <!-- Month groups -->
            <TransitionGroup
                name="group-fade"
                tag="div"
                class="flex flex-col gap-12"
            >
                <section
                    v-for="group in grouped"
                    :key="group.month"
                    class="relative"
                >
                    <!-- Month marker -->
                    <div class="sticky top-4 z-10 mb-6 flex items-center gap-4">
                        <span
                            class="rounded-full border border-white/10 bg-slate-900/90 px-4 py-1.5 text-sm font-semibold text-white/80 backdrop-blur-sm"
                        >
                            {{ group.month }}
                        </span>
                        <div class="h-px flex-1 bg-white/5" />
                    </div>

                    <!-- Events in this month -->
                    <div class="relative flex flex-col gap-0">
                        <!-- Vertical line -->
                        <div
                            class="absolute top-0 left-[19px] h-full w-px bg-white/10"
                        />

                        <TransitionGroup
                            name="timeline-item"
                            tag="div"
                            class="flex flex-col gap-0"
                        >
                            <article
                                v-for="(event, idx) in group.events"
                                :key="event.id"
                                class="relative flex gap-5 pb-8 pl-12"
                            >
                                <!-- Timeline dot -->
                                <div
                                    class="absolute top-1.5 left-[13px] h-3.5 w-3.5 rounded-full border-2 border-slate-900 transition-transform duration-200"
                                    :class="
                                        typeColors[event.type] ?? 'bg-slate-500'
                                    "
                                />

                                <!-- Event card -->
                                <div
                                    class="group w-full overflow-hidden rounded-2xl border border-white/8 bg-white/4 backdrop-blur-sm transition-all duration-300 hover:border-white/15 hover:bg-white/6 hover:shadow-lg hover:shadow-black/20"
                                    :class="{
                                        'opacity-60':
                                            event.status === 'cancelled',
                                    }"
                                >
                                    <div
                                        class="flex flex-col gap-0 sm:flex-row"
                                    >
                                        <!-- Image -->
                                        <div
                                            class="relative h-40 w-full shrink-0 overflow-hidden bg-slate-800 sm:h-auto sm:w-48"
                                        >
                                            <img
                                                v-if="event.images.length > 0"
                                                :src="event.images[0]!.path"
                                                :alt="event.title"
                                                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                                            />
                                            <div
                                                v-else
                                                class="flex h-full w-full items-center justify-center bg-gradient-to-br from-slate-700 to-slate-900"
                                            >
                                                <span
                                                    class="text-3xl opacity-30"
                                                    >🎭</span
                                                >
                                            </div>
                                            <!-- Second image badge -->
                                            <div
                                                v-if="event.images.length > 1"
                                                class="absolute right-2 bottom-2 rounded-full bg-black/50 px-1.5 py-0.5 text-xs text-white/70"
                                            >
                                                +{{ event.images.length - 1 }}
                                            </div>
                                        </div>

                                        <!-- Details -->
                                        <div
                                            class="flex flex-1 flex-col gap-2 p-4"
                                        >
                                            <!-- Top row -->
                                            <div
                                                class="flex flex-wrap items-start justify-between gap-2"
                                            >
                                                <div
                                                    class="flex flex-wrap items-center gap-2"
                                                >
                                                    <span
                                                        class="rounded-full px-2.5 py-0.5 text-xs font-medium capitalize"
                                                        :class="
                                                            (typeColors[
                                                                event.type
                                                            ] ??
                                                                'bg-slate-500') +
                                                            '/20 text-white/70'
                                                        "
                                                    >
                                                        {{ event.type }}
                                                    </span>
                                                    <span
                                                        class="text-xs font-medium capitalize"
                                                        :class="
                                                            statusColors[
                                                                event.status
                                                            ] ??
                                                            'text-slate-400'
                                                        "
                                                    >
                                                        {{
                                                            event.status.replace(
                                                                '_',
                                                                ' ',
                                                            )
                                                        }}
                                                    </span>
                                                </div>
                                                <span
                                                    class="shrink-0 text-sm font-semibold text-amber-300"
                                                >
                                                    {{
                                                        formatPrice(
                                                            event.min_price,
                                                            event.currency,
                                                        )
                                                    }}
                                                </span>
                                            </div>

                                            <!-- Title -->
                                            <h3
                                                class="line-clamp-1 text-base font-semibold text-white"
                                            >
                                                {{ event.title }}
                                            </h3>

                                            <!-- Description -->
                                            <p
                                                class="line-clamp-2 text-sm leading-relaxed text-white/50"
                                            >
                                                {{ event.description }}
                                            </p>

                                            <!-- Meta row -->
                                            <div
                                                class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-white/50"
                                            >
                                                <span
                                                    class="flex items-center gap-1.5"
                                                >
                                                    <svg
                                                        class="h-3.5 w-3.5 text-white/30"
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
                                                    {{
                                                        formatDay(
                                                            event.starts_at,
                                                        )
                                                    }}
                                                    &middot;
                                                    {{
                                                        formatTime(
                                                            event.starts_at,
                                                        )
                                                    }}
                                                </span>
                                                <span
                                                    class="flex items-center gap-1.5"
                                                >
                                                    <svg
                                                        class="h-3.5 w-3.5 text-white/30"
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
                                                    {{
                                                        event.venue
                                                            ? `${event.venue}, `
                                                            : ''
                                                    }}{{ event.location }}
                                                </span>
                                                <span
                                                    v-if="
                                                        event.attendee_count > 0
                                                    "
                                                    class="flex items-center gap-1.5"
                                                >
                                                    <svg
                                                        class="h-3.5 w-3.5 text-white/30"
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
                                                    {{
                                                        event.attendee_count.toLocaleString()
                                                    }}
                                                </span>
                                            </div>

                                            <!-- Register -->
                                            <button
                                                v-if="
                                                    event.status === 'published'
                                                "
                                                class="mt-2 self-start rounded-xl border border-white/10 px-4 py-1.5 text-xs font-medium text-white/70 transition-all duration-200 hover:border-white/20 hover:bg-white/10 hover:text-white active:scale-95"
                                                @click="activeEvent = event"
                                            >
                                                Register Event
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </TransitionGroup>
                    </div>
                </section>
            </TransitionGroup>

            <!-- Empty state -->
            <div
                v-if="hasLoaded && events.length === 0"
                class="flex flex-col items-center gap-3 py-24 text-center"
            >
                <span class="text-5xl">📅</span>
                <p class="text-lg font-medium text-white/60">
                    No events match your filters
                </p>
                <p class="text-sm text-white/30">
                    Try adjusting the date range or location
                </p>
            </div>

            <!-- Scroll sentinel -->
            <div ref="sentinel" class="h-1" />

            <!-- Loading -->
            <div v-if="loading" class="flex justify-center py-8">
                <div class="flex gap-1.5">
                    <div
                        class="h-2 w-2 animate-bounce rounded-full bg-white/40 [animation-delay:-0.3s]"
                    />
                    <div
                        class="h-2 w-2 animate-bounce rounded-full bg-white/40 [animation-delay:-0.15s]"
                    />
                    <div
                        class="h-2 w-2 animate-bounce rounded-full bg-white/40"
                    />
                </div>
            </div>

            <p
                v-if="
                    hasLoaded &&
                    !loading &&
                    lastPage !== null &&
                    page >= lastPage
                "
                class="py-6 text-center text-sm text-white/25"
            >
                All {{ total?.toLocaleString() }} events loaded
            </p>
        </div>
    </div>

    <AttendeeModal :event="activeEvent" @close="activeEvent = null" />
</template>

<style scoped>
.group-fade-enter-active {
    transition: all 0.4s ease;
}
.group-fade-enter-from {
    opacity: 0;
    transform: translateY(16px);
}

.timeline-item-enter-active {
    transition: all 0.35s ease;
    transition-delay: calc(var(--index, 0) * 50ms);
}
.timeline-item-enter-from {
    opacity: 0;
    transform: translateX(-12px);
}
</style>
