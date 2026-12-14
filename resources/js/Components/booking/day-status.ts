import { Day } from '@/types';
import { Ban, CalendarClock, CircleCheck, CircleMinus, Clock3, Moon } from 'lucide-react';

const STYLES = {
    available: { icon: CircleCheck, iconClass: 'text-available', cell: 'bg-paper border-sage-300 hover:border-sage-700' },
    limited: { icon: Clock3, iconClass: 'text-[#8a5f10]', cell: 'bg-[#fbf1dc] border-limited hover:border-[#8a5f10]' },
    full: { icon: Ban, iconClass: 'text-[#9c3936]', cell: 'bg-[#f8e7e5] border-[#e0aaa7] hover:border-full' },
    closed: { icon: Moon, iconClass: 'text-[#6b6b64]', cell: 'bg-transparent border-dashed border-closed' },
    past: { icon: CircleMinus, iconClass: 'text-[#6b6b64]', cell: 'bg-transparent border-transparent' },
    out_of_window: { icon: CalendarClock, iconClass: 'text-[#6b6b64]', cell: 'bg-transparent border-transparent' },
} as const;

export const dayStyle = (day: Day) => STYLES[day.status];

/** Full label, used in the month view, the day panel and for screen readers. */
export function dayLabel(day: Day): string {
    switch (day.status) {
        case 'available':
            return `Available · ${day.remaining} slots left`;
        case 'limited':
            return `Few slots left · ${day.remaining}`;
        case 'full':
            return 'Fully booked';
        case 'closed':
            return 'Closed';
        case 'past':
            return 'No more bookings';
        case 'out_of_window':
            return 'Not open for booking yet';
    }
}

/** Fits a calendar cell on a phone. */
export function dayShortLabel(day: Day): string {
    switch (day.status) {
        case 'available':
        case 'limited':
            return `${day.remaining} left`;
        case 'full':
            return 'Full';
        case 'closed':
            return 'Closed';
        default:
            return '';
    }
}

export function dayTypeLabel(day: Day): string | null {
    if (day.status === 'closed') return null;
    if (day.type === 'morning_only') return 'Morning only';
    if (day.type === 'afternoon_only') return 'Afternoon only';
    return null;
}

export const doctorNames = (day: Day) => day.doctors.map((doctor) => doctor.name).join(' and ');

export const LEGEND = [
    { ...STYLES.available, label: 'Available' },
    { ...STYLES.limited, label: 'Few slots left' },
    { ...STYLES.full, label: 'Fully booked' },
    { ...STYLES.closed, label: 'Closed' },
];
