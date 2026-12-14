import { toast } from 'sonner';
import { formatDate, formatTime } from './format';

export function messengerMessage(date?: string | null, time?: string | null, service?: string | null): string {
    if (!date || !time) return "Hi Alipan Dental Clinic! I'd like to book an appointment. Name: ___";
    return `Hi Alipan Dental Clinic! I'd like to book on ${formatDate(date, 'EEE, MMM d, yyyy')} at ${formatTime(time)} for ${service ?? 'a consultation'}. Name: ___`;
}

/** Messenger does not always keep the pre-filled text, so the message is copied as well. */
export function openMessenger(page: string, message: string) {
    window.open(`https://m.me/${encodeURIComponent(page)}?text=${encodeURIComponent(message)}`, '_blank', 'noopener');
    navigator.clipboard
        ?.writeText(message)
        .then(() => toast.success('Message copied. Paste it in Messenger if it is not already there.'))
        .catch(() => toast.info(`Send this in Messenger: ${message}`, { duration: 20000 }));
}
