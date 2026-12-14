import { Day } from '@/types';
import { useCallback, useEffect, useState } from 'react';

export function useAvailability(month: string) {
    const [months, setMonths] = useState<Record<string, Day[]>>({});
    const [failed, setFailed] = useState(false);

    const load = useCallback(async (target: string) => {
        setFailed(false);
        try {
            const response = await fetch(`/availability?month=${target}`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error(String(response.status));
            const data: { days: Day[] } = await response.json();
            setMonths((current) => ({ ...current, [target]: data.days }));
        } catch {
            setFailed(true);
        }
    }, []);

    useEffect(() => {
        load(month);
    }, [month, load]);

    const findDay = (date: string | null) => (date ? months[date.slice(0, 7)]?.find((day) => day.date === date) : undefined);

    return { days: months[month], failed, reload: () => load(month), findDay };
}
