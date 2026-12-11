/**
 * Liste paginée renvoyée par l'API (pagination de Laravel).
 * Les noms de « meta » sont ceux du framework.
 */
export interface PageApi<T> {
  data: T[];
  meta: {
    current_page: number;
    per_page: number;
    total: number;
    last_page: number;
  };
}
