export type TicketSummary = {
    id: number;
    ticket_number: string;
    title: string;
    status: string;
    status_label: string;
    priority: string | null;
    priority_label: string | null;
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
    priority: string | null;
    priority_label: string | null;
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
    };
    totals: {
        created: number;
        resolved: number;
        active: number;
        response_measured: number;
        resolution_measured: number;
    };
    statusCounts: StatusCount[];
    categories: TicketCountItem[];
    locations: TicketCountItem[];
    response: { average_hours: number | null };
    resolution: { average_hours: number | null };
};

export type TicketCountItem = {
    name: string;
    count: number;
};

export type TicketSlaSummary = {
    response_due_at: string;
    resolution_due_at: string;
    response_hours: number;
    resolution_hours: number;
    responded_at: string | null;
    response_overdue: boolean;
    resolution_overdue: boolean;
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
    tickets_count: number;
    created_at: string | null;
};

export type DepartmentItem = {
    id: number;
    name: string;
    users_count: number;
};

export type LocationItem = {
    id: number;
    name: string;
    description: string | null;
    tickets_count: number;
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
    assignments_count: number;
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
