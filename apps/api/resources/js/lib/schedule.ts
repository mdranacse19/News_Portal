import { formatDateTime } from '@/lib/datetime';

/** "Always", or the start → end window of a banner or ad. */
export function scheduleWindow(
    startsAt: string | null,
    endsAt: string | null,
): string {
    if (!startsAt && !endsAt) {
        return 'Always';
    }

    return `${startsAt ? formatDateTime(startsAt) : '…'} → ${endsAt ? formatDateTime(endsAt) : '…'}`;
}
