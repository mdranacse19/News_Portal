import { usePage } from '@inertiajs/vue3';

/**
 * All admin dates are shown and entered in the newsroom time zone
 * (`APP_TIMEZONE`), whatever the editor's computer is set to.
 */
export function newsroomTimeZone(): string {
    return (
        usePage().props.timezone ??
        Intl.DateTimeFormat().resolvedOptions().timeZone
    );
}

/** Short label such as "Dhaka time" for hints next to date fields. */
export function newsroomTimeZoneLabel(): string {
    const zone = newsroomTimeZone();
    const city = zone.split('/').pop()?.replaceAll('_', ' ') ?? zone;

    return `${city} time`;
}

export function formatDateTime(
    value: string | Date,
    options: Intl.DateTimeFormatOptions = {
        dateStyle: 'medium',
        timeStyle: 'short',
    },
): string {
    return new Intl.DateTimeFormat(undefined, {
        ...options,
        timeZone: newsroomTimeZone(),
    }).format(typeof value === 'string' ? new Date(value) : value);
}

/** Milliseconds the newsroom clock is ahead of UTC at the given instant. */
function zoneOffset(instant: number, timeZone: string): number {
    const parts = Object.fromEntries(
        new Intl.DateTimeFormat('en-US', {
            timeZone,
            hourCycle: 'h23',
            year: 'numeric',
            month: '2-digit',
            day: '2-digit',
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
        })
            .formatToParts(new Date(instant))
            .map((part) => [part.type, Number(part.value)]),
    );

    const wall = Date.UTC(
        parts.year,
        parts.month - 1,
        parts.day,
        parts.hour,
        parts.minute,
        parts.second,
    );

    return wall - Math.floor(instant / 1000) * 1000;
}

/**
 * Date pickers work in the browser's local time; this returns a Date whose
 * local fields show the newsroom wall-clock time of the stored instant.
 */
export function toPickerDate(iso: string | null | undefined): Date | null {
    if (!iso) {
        return null;
    }

    const instant = new Date(iso).getTime();
    const wall = new Date(instant + zoneOffset(instant, newsroomTimeZone()));

    return new Date(
        wall.getUTCFullYear(),
        wall.getUTCMonth(),
        wall.getUTCDate(),
        wall.getUTCHours(),
        wall.getUTCMinutes(),
    );
}

/** Reverse of {@link toPickerDate}: the picked newsroom time as an ISO instant. */
export function fromPickerDate(date: Date | null | undefined): string | null {
    if (!date) {
        return null;
    }

    const zone = newsroomTimeZone();
    const wall = Date.UTC(
        date.getFullYear(),
        date.getMonth(),
        date.getDate(),
        date.getHours(),
        date.getMinutes(),
    );
    let instant = wall - zoneOffset(wall, zone);
    instant = wall - zoneOffset(instant, zone);

    return new Date(instant).toISOString();
}
