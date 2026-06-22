<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue';
import AttendeeModal from '@/components/AttendeeModal.vue';
import EventCard from '@/components/EventCard.vue';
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
    <Head title="Events — Card Grid" />

    <!-- Full-bleed dark background -->
    <div
        class="min-h-screen bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950"
    >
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
                            <span v-if="total !== null">
                                {{ total.toLocaleString() }} events found
                            </span>
                            <span v-else>&nbsp;</span>
                        </p>
                    </div>

                    <a
                        href="/events-timeline"
                        class="rounded-xl border border-white/10 px-4 py-2 text-sm text-white/60 transition hover:border-white/20 hover:text-white"
                    >
                        Switch to Timeline →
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

        <!-- Cards grid -->
        <div class="mx-auto max-w-7xl px-6 py-8">
            <TransitionGroup
                name="cards"
                tag="div"
                class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            >
                <EventCard
                    v-for="event in events"
                    :key="event.id"
                    :event="event"
                    @register="activeEvent = $event"
                />
            </TransitionGroup>

            <!-- Empty state -->
            <div
                v-if="hasLoaded && events.length === 0"
                class="flex flex-col items-center gap-3 py-24 text-center"
            >
                <span class="text-5xl">🔍</span>
                <p class="text-lg font-medium text-white/60">
                    No events match your filters
                </p>
                <p class="text-sm text-white/30">
                    Try adjusting the date range or location
                </p>
            </div>

            <!-- Scroll sentinel -->
            <div ref="sentinel" class="mt-4 h-1" />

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

            <!-- End of results -->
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

    <!-- Attendee modal -->
    <AttendeeModal :event="activeEvent" @close="activeEvent = null" />
</template>

<style scoped>
.cards-enter-active {
    transition: all 0.35s ease;
}
.cards-enter-from {
    opacity: 0;
    transform: translateY(20px);
}
.cards-leave-active {
    transition: all 0.2s ease;
    position: absolute;
}
.cards-leave-to {
    opacity: 0;
    transform: scale(0.95);
}
</style>
