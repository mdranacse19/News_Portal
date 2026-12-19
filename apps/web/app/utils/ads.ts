import type { AdsResponse, Advertisement, Banner } from '~/types/api';

export type AdFill = { kind: 'ad'; ad: Advertisement } | { kind: 'banner'; banner: Banner } | { kind: 'adsense'; slot: string };

export interface AdRules {
    /** Third-party ad code (HTML / script ads) may run. */
    thirdParty: boolean;
    /** The AdSense library may load on this page. */
    adsense: boolean;
    /** The AdSense unit configured for this placement in settings. */
    fallbackSlot: string | null;
}

/**
 * What a placement shows: the first (highest priority) usable direct ad, else
 * a house banner, else the placement's AdSense unit.
 */
export function chooseAdFill(data: AdsResponse['data'] | null, rules: AdRules): AdFill | null {
    if (!data) {
        return null;
    }

    const ad = data.ads.find((candidate) => {
        switch (candidate.type) {
            case 'image':
                return !!candidate.image && !!candidate.link_url;
            case 'html':
                return rules.thirdParty && !!candidate.html;
            case 'adsense':
                return rules.adsense && !!candidate.adsense_slot;
            default:
                return false;
        }
    });

    if (ad) {
        return { kind: 'ad', ad };
    }

    const banner = data.banners.find((candidate) => !!candidate.image);

    if (banner) {
        return { kind: 'banner', banner };
    }

    return rules.adsense && rules.fallbackSlot ? { kind: 'adsense', slot: rules.fallbackSlot } : null;
}
