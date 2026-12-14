import { format, parseISO } from 'date-fns';

// Dates arrive as plain "YYYY-MM-DD" clinic dates and times as "HH:MM" Manila time.
// They are only formatted, never converted, so a visitor abroad sees the same schedule.

export function formatTime(time: string): string {
    const [hours, minutes] = time.split(':').map(Number);
    return `${hours % 12 || 12}:${String(minutes).padStart(2, '0')} ${hours < 12 ? 'AM' : 'PM'}`;
}

export const formatDate = (date: string, pattern = 'EEE, MMM d') => format(parseISO(date), pattern);

export const formatWhen = (date: string, time: string) => `${formatDate(date)} · ${formatTime(time)}`;

export const formatPeso = (amount: number) => `₱${amount.toLocaleString('en-PH')}`;

export const telHref = (phone: string) => `tel:+63${phone.replace(/\D/g, '').replace(/^0/, '')}`;
