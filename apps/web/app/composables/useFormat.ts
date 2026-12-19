/**
 * The render clock. The server's value is reused while hydrating so relative
 * times match, then it is refreshed after each navigation.
 */
export function useNow() {
    return useState<number>('now', () => Date.now());
}

const MINUTE = 60_000;
const HOUR = 60 * MINUTE;
const DAY = 24 * HOUR;

/**
 * Dates and numbers in the reader's language (Bengali digits for bn) and the
 * newsroom's time zone.
 */
export function useFormat() {
    const { locale, locales, t } = useI18n();
    const now = useNow();
    const timeZone = useRuntimeConfig().public.timezone;

    const language = computed(
        () => locales.value.find((item) => item.code === locale.value)?.language ?? locale.value,
    );

    function date(iso: string | null | undefined, withTime = true): string {
        if (!iso) {
            return '';
        }

        return new Intl.DateTimeFormat(language.value, {
            timeZone,
            dateStyle: 'long',
            ...(withTime ? { timeStyle: 'short' } : {}),
        }).format(new Date(iso));
    }

    function relative(iso: string | null | undefined): string {
        if (!iso) {
            return '';
        }

        const diff = new Date(iso).getTime() - now.value;
        const elapsed = Math.abs(diff);

        if (elapsed < MINUTE) {
            return t('time.justNow');
        }

        const format = new Intl.RelativeTimeFormat(language.value, { numeric: 'auto' });

        if (elapsed < HOUR) {
            return format.format(Math.round(diff / MINUTE), 'minute');
        }

        if (elapsed < DAY) {
            return format.format(Math.round(diff / HOUR), 'hour');
        }

        if (elapsed < 7 * DAY) {
            return format.format(Math.round(diff / DAY), 'day');
        }

        return date(iso, false);
    }

    function number(value: number, options: Intl.NumberFormatOptions = {}): string {
        return new Intl.NumberFormat(language.value, options).format(value);
    }

    return { date, relative, number, language };
}
