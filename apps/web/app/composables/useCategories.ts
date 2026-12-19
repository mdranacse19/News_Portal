import type { CategoriesResponse, CategoryNode } from '~/types/api';

/**
 * The category tree for the navigation and footer (fetched once per locale).
 */
export function useCategories() {
    const { data } = useApiData<CategoriesResponse>(
        () => 'categories',
        () => '/categories',
    );

    const tree = computed<CategoryNode[]>(() => data.value?.data ?? []);
    const menu = computed(() => tree.value.filter((category) => category.show_in_menu));

    return { tree, menu };
}
