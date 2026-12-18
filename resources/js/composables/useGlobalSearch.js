import { ref, onUnmounted } from 'vue';

import { Subject, of, defer, from } from 'rxjs';

import { debounceTime, distinctUntilChanged, switchMap, catchError, finalize, map } from 'rxjs/operators';

import api from '@/services/axios';

export function useGlobalSearch() {
  const searchQuery = ref('');

  // PrimeVue AutoComplete requires an array
  const suggestions = ref([]);

  const searchloader = ref(false);
  const showSuggestions = ref(false);

  const searchSubject = new Subject();

  let activeController = null;

  const resetSearch = () => {
    suggestions.value = [];
    searchloader.value = false;
    showSuggestions.value = false;
  };

  const subscription = searchSubject
    .pipe(
      map((value) => value.trim()),

      debounceTime(400),

      distinctUntilChanged(),

      switchMap((search) => {
        if (search.length < 2) {
          resetSearch();
          return of([]);
        }

        searchloader.value = true;
        showSuggestions.value = true;

        return defer(() => {
          const controller = new AbortController();

          activeController = controller;

          return from(api.post('/search/suggestions', { search }, { signal: controller.signal })).pipe(
            // Convert API response into one array
            map((response) => {
              const data = response.data.data;

              return [
                ...(data.products || []).map((item) => ({
                  ...item,
                  type: 'product',
                })),

                ...(data.categories || []).map((item) => ({
                  ...item,
                  type: 'category',
                })),

                ...(data.brands || []).map((item) => ({
                  ...item,
                  type: 'brand',
                })),
              ];
            }),

            catchError((error) => {
              if (error.name !== 'CanceledError' && error.name !== 'AbortError') {
                console.error('Search error:', error);
              }

              return of([]);
            }),

            finalize(() => {
              controller.abort();

              if (activeController === controller) {
                activeController = null;
                searchloader.value = false;
              }
            })
          );
        });
      })
    )
    .subscribe((results) => {
      suggestions.value = Array.isArray(results) ? results : [];
    });

  // Search
  const onSearch = (value) => {
    searchQuery.value = value;
    searchSubject.next(value);
  };

  // Clear search
  const clearSearch = () => {
    searchQuery.value = '';

    resetSearch();

    // Cancel pending debounce and previous request immediately
    activeController?.abort();
    activeController = null;

    searchSubject.next('');
  };

  const closeSuggestions = () => {
    showSuggestions.value = false;
  };

  onUnmounted(() => {
    activeController?.abort();
    subscription.unsubscribe();
    searchSubject.complete();
  });

  return {
    searchQuery,
    suggestions,
    searchloader,
    showSuggestions,
    onSearch,
    clearSearch,
    closeSuggestions,
  };
}
