export type TicketSummary = {
    id: number;
    ticket_number: string;
    title: string;
    status: string;
    status_label: string;
    priority: string;
    priority_label: string;
    category: string | null;
    location: string | null;
    creator?: string | null;
    created_at: string | null;
};

export type StatusCount = {
    value: string;
    label: string;
    count: number;
};

export type TicketTotals = {
    all: number;
    active: number;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: Array<{
        url: string | null;
        label: string;
        active: boolean;
    }>;
};
