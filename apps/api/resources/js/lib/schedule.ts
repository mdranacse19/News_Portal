function format(iso: string): string {
    return new Date(iso).toLocaleString(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

/** "Always", or the start → end window of a banner or ad. */
export function scheduleWindow(
    startsAt: string | null,
    endsAt: string | null,
): string {
    if (!startsAt && !endsAt) {
        return 'Always';
    }

    return `${startsAt ? format(startsAt) : '…'} → ${endsAt ? format(endsAt) : '…'}`;
}
