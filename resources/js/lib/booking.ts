import type { Sport } from '@/types';

export type SportMetadata = {
    label: Sport;
    description: string;
    image: string;
    courts: readonly string[];
};

export const SPORTS: readonly SportMetadata[] = [
    {
        label: 'Badminton',
        description:
            'Four courts for fast-paced rallies. Ideal for singles or doubles with friends.',
        image: '/images/badminton-court.jpg',
        courts: ['Court 01', 'Court 02', 'Court 03', 'Court 04'],
    },
    {
        label: 'Pickleball',
        description:
            'Two courts for easygoing games. A social mix of tennis, badminton, and table tennis.',
        image: '/images/pickleball-court.jpg',
        courts: ['Court 01', 'Court 02'],
    },
];

export const SLOT_TIMES: readonly string[] = [
    '08:00',
    '09:00',
    '10:00',
    '11:00',
    '12:00',
    '13:00',
    '14:00',
    '15:00',
    '16:00',
    '17:00',
    '18:00',
    '19:00',
    '20:00',
    '21:00',
    '22:00',
    '23:00',
];

export function sportMetadata(sport: Sport | null): SportMetadata | null {
    if (sport === null) {
        return null;
    }

    return SPORTS.find((entry) => entry.label === sport) ?? null;
}

export function courtsForSport(sport: Sport | null): readonly string[] {
    return sportMetadata(sport)?.courts ?? [];
}

/** Local calendar date in YYYY-MM-DD form (avoids UTC off-by-one from toISOString). */
export function todayInputValue(): string {
    const now = new Date();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');

    return `${now.getFullYear()}-${month}-${day}`;
}

/** Display a 24-hour time value (HH:mm) as a readable 12-hour label. */
export function formatTime(time: string): string {
    const [hours, minutes] = time.split(':');

    if (hours === undefined || minutes === undefined) {
        return time;
    }

    const hour = Number(hours);
    const suffix = hour >= 12 ? 'PM' : 'AM';
    const displayHour = hour % 12 || 12;

    return `${displayHour}:${minutes} ${suffix}`;
}

export function formatTimeRange(time: string): string {
    const [hours, minutes] = time.split(':');

    if (hours === undefined || minutes === undefined) {
        return time;
    }

    const endHour = String((Number(hours) + 1) % 24).padStart(2, '0');

    return `${formatTime(time)} - ${formatTime(`${endHour}:${minutes}`)}`;
}

/** Format a peso amount for display in the wizard. */
export function formatCurrency(amount: number): string {
    return `₱${amount.toLocaleString('en-PH', {
        minimumFractionDigits: 0,
        maximumFractionDigits: 2,
    })}`;
}
