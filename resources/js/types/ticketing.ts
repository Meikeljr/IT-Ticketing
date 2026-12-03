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

export type TicketDetail = {
    id: number;
    ticket_number: string;
    title: string;
    description: string;
    asset_information: string | null;
    status: string;
    status_label: string;
    priority: string;
    priority_label: string;
    category: string | null;
    location: string | null;
    creator?: {
        name: string | null;
        email: string | null;
    };
    created_at: string | null;
    resolved_at: string | null;
    closed_at: string | null;
};

export type TicketActivityItem = {
    id: number;
    activity_type: string;
    description: string;
    visibility?: string;
    visibility_label?: string;
    personnel?: string | null;
    created_at: string | null;
};

export type TicketStatusHistoryItem = {
    id: number;
    old_status_label: string | null;
    new_status_label: string | null;
    changed_by?: string | null;
    note?: string | null;
    created_at: string | null;
};

export type TicketAssignmentItem = {
    id: number;
    personnel: string | null;
    assigned_at: string;
    unassigned_at: string | null;
};

export type TicketResolutionItem = {
    id: number;
    resolution_notes: string;
    personnel: string | null;
    resolved_at: string;
};

export type TicketOption = {
    id: number;
    name: string;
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
