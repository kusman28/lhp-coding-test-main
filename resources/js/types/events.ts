export interface EventImage {
    id: number;
    path: string;
    order: number;
}

export interface EventVisual {
    id: string;
    type: string;
    status: string;
    title: string;
    description: string;
    organizer: string;
    venue: string;
    location: string;
    latitude: number | null;
    longitude: number | null;
    starts_at: number;
    ends_at: number;
    min_price: string;
    currency: string;
    capacity: number;
    tags: string[];
    images: EventImage[];
    attendee_count: number;
}

export interface VisualFilters {
    type: string | null;
    from: string | null;
    to: string | null;
    city: string | null;
}

export interface VisualPaginatedResponse {
    data: EventVisual[];
    current_page: number;
    last_page: number;
    total: number;
    ms: number;
}
