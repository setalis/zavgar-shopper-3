import { useLocalizedRoute } from '@/composables/useLocalizedRoute';
import * as shop from '@/routes/shop';

export const oilAdvisor = 'https://northsea.com.ua/advisor';
export const businessInfo = 'https://zavgar.ua/opt';
export const deliveryInfo = 'https://zavgar.ua/delivery';

export function useCatalogHome() {
    const { localized } = useLocalizedRoute();

    const categoryUrl = (slug: string) =>
        localized(shop.category.url({ category: slug }));
    const searchUrl = (q: string) =>
        localized(shop.search.url({ query: { q } }));

    return { categoryUrl, searchUrl };
}
