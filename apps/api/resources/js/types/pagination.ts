export type Paginated<T> = {
    data: T[];
    current_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    last_page: number;
};
