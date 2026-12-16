export type TicketSummary = {
    id: number;
    ticket_number: string;
    title: string;
    status: string;
    status_label: string;
    priority: string | null;
    priority_label: string | null;
    category: string | null;
    department: string | null;
    location_text?: string | null;
    creator?: string | null;
    duration_minutes?: number | null;
    sla_status?: 'met' | 'not_met' | 'within';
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
    priority: string | null;
    priority_label: string | null;
    category: string | null;
    department: string | null;
    location_text?: string | null;
    creator?: {
        name: string | null;
        email: string | null;
    };
    created_at: string | null;
    started_at?: string | null;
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

export type TicketResolutionItem = {
    id: number;
    resolution_notes: string;
    personnel?: string | null;
    resolved_at: string;
};

export type TicketOption = {
    id: number;
    name: string;
};

export type TicketChoice = {
    value: string;
    label: string;
};

export type StatusCount = {
    value: string;
    label: string;
    count: number;
};

/**
 * Jumlah tiket per status dan kelompok antrean, dikirim sebagai peta nilai.
 */
export type StatusCountMap = {
    active: number;
    open: number;
    in_progress: number;
    pending: number;
    resolved: number;
    closed: number;
    all: number;
};

export type TicketTotals = {
    all: number;
    active: number;
};

export type TicketAttachmentItem = {
    id: number;
    original_name: string;
    mime_type: string;
    size: number;
    url: string;
    created_at: string | null;
};

export type TicketMonthlyReport = {
    period: {
        month: number;
        year: number;
        label: string;
        start: string;
        end: string;
        date_from?: string | null;
        date_to?: string | null;
    };
    totals: {
        created: number;
        resolved: number;
        active: number;
        response_measured: number;
        resolution_measured: number;
    };
    sla: {
        met: number;
        not_met: number;
        compliance_percent: number | null;
    };
    statusCounts: StatusCount[];
    categories: TicketCategoryStat[];
    departments: TicketCountItem[];
    response: {
        average_hours: number | null;
        average_minutes: number | null;
    };
    resolution: {
        average_hours: number | null;
        average_minutes: number | null;
    };
};

export type TicketCountItem = {
    name: string;
    count: number;
};

export type TicketCategoryStat = {
    name: string;
    count: number;
    completed_count: number;
    average_duration_minutes: number | null;
};

export type TicketSlaSummary = {
    reported_at: string;
    completed_at: string | null;
    duration_minutes: number | null;
    status: 'met' | 'not_met' | 'within';
};

export type TicketRatingItem = {
    id: number;
    rating: number;
    comment: string | null;
    user_name?: string | null;
    created_at: string | null;
};

export type NotificationLogItem = {
    id: number;
    ticket_id: number | null;
    ticket_number: string | null;
    ticket_title: string | null;
    channel: string;
    event_type: string;
    destination: string | null;
    message: string;
    status: string;
    status_label: string;
    response: string | null;
    sent_at: string | null;
    created_at: string | null;
};

export type ManagedUser = {
    id: number;
    name: string;
    email: string;
    department_id: number | null;
    department: string | null;
    is_active: boolean;
    account_status: 'pending' | 'active' | 'inactive';
    tickets_count: number;
    created_at: string | null;
};

export type DepartmentItem = {
    id: number;
    name: string;
    users_count: number;
};

export type CategoryItem = {
    id: number;
    name: string;
    description: string | null;
    is_active: boolean;
    sla_response_hours: number | null;
    sla_resolution_hours: number | null;
    tickets_count: number;
};

export type ItPersonnelItem = {
    id: number;
    name: string;
    is_active: boolean;
    resolutions_count: number;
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
