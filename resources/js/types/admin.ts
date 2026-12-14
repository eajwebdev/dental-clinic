import { Day } from '.';

export type BookingStatus = 'pending' | 'confirmed' | 'completed' | 'cancelled' | 'no_show';
export type BookingSource = 'online' | 'messenger' | 'walk_in' | 'phone';

export interface AdminBooking {
    id: number;
    reference: string;
    date: string;
    time: string;
    end: string;
    status: BookingStatus;
    source: BookingSource;
    name: string;
    phone: string;
    email: string | null;
    isNew: boolean;
    notes: string | null;
    adminNotes: string | null;
    cancelledReason: string | null;
    patientId: number | null;
    service: string | null;
    doctorId: number | null;
    doctor: string | null;
}

export interface AdminDay extends Day {
    booked: number;
    capacity: number;
}

export interface LogEntry {
    id: number;
    action: string;
    changes: Record<string, string | boolean> | null;
    by: string;
    at: string;
}

export interface AdminPayment {
    id: number;
    amount: number;
    method: string;
    at: string;
    voided: boolean;
}

export interface Paginated<T> {
    data: T[];
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
}

export interface Option {
    id: number;
    name: string;
}

export const STATUS_LABELS: Record<BookingStatus, string> = {
    pending: 'Pending',
    confirmed: 'Confirmed',
    completed: 'Completed',
    cancelled: 'Cancelled',
    no_show: 'No-show',
};

export const SOURCE_LABELS: Record<BookingSource, string> = {
    online: 'Online',
    messenger: 'Messenger',
    walk_in: 'Walk-in',
    phone: 'Phone',
};

export const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
