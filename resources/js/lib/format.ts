const dateFormatter = new Intl.DateTimeFormat('sk-SK', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

const shortDateFormatter = new Intl.DateTimeFormat('sk-SK', {
    day: 'numeric',
    month: 'short',
});

export function formatDate(value: string | null, short = false): string {
    if (!value) {
        return '—';
    }

    return (short ? shortDateFormatter : dateFormatter).format(new Date(value));
}

export function formatHours(hours: number): string {
    const rounded = Math.round(hours * 10) / 10;

    return `${rounded.toLocaleString('sk-SK')} h`;
}

export function formatMinutes(minutes: number): string {
    const h = Math.floor(minutes / 60);
    const m = minutes % 60;

    if (h === 0) {
        return `${m} min`;
    }

    return m === 0 ? `${h} h` : `${h} h ${m} min`;
}

export function formatElapsed(seconds: number): string {
    const h = Math.floor(seconds / 3600);
    const m = Math.floor((seconds % 3600) / 60);
    const s = seconds % 60;
    const pad = (n: number) => n.toString().padStart(2, '0');

    return `${h}:${pad(m)}:${pad(s)}`;
}

export const weekdayLabels: Record<number, string> = {
    1: 'Po',
    2: 'Ut',
    3: 'St',
    4: 'Št',
    5: 'Pi',
    6: 'So',
    7: 'Ne',
};

/** Today's date as Y-m-d in the browser's local time zone (not UTC). */
export function localToday(): string {
    const d = new Date();
    const pad = (n: number) => n.toString().padStart(2, '0');

    return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}
