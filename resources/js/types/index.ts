export interface AuthUser {
    id: number;
    name: string;
    email: string;
    isAdmin: boolean;
}

export interface BookedSummary {
    reference: string;
    date: string;
    time: string;
    end: string;
    service: string | null;
    confirmed: boolean;
    emailed: boolean;
    manageUrl: string;
    icsUrl: string;
    googleUrl: string;
}

export interface SharedData {
    clinicName: string;
    auth: { user: AuthUser | null };
    flash: { success: string | null; booked: BookedSummary | null };
    [key: string]: unknown;
}

export type DayStatus = 'available' | 'limited' | 'full' | 'closed' | 'past' | 'out_of_window';
export type DayType = 'regular' | 'closed' | 'custom_hours' | 'morning_only' | 'afternoon_only';
export type BookingMode = 'online' | 'messenger' | 'both';

export interface Slot {
    time: string;
    end: string;
    remaining: number;
    bookable: boolean;
}

export interface Day {
    date: string;
    status: DayStatus;
    type: DayType;
    remaining: number;
    note: string | null;
    opens: string | null;
    closes: string | null;
    doctors: { id: number; name: string }[];
    slots: Slot[];
}

export interface Service {
    id: number;
    name: string;
    description: string | null;
    duration_minutes: number;
    price_from: number | null;
}
