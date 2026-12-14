<template>
  <div class="frontend-page frontend-productlist"> 
      <div class="container">
        <!-- PAGE HEADER -->
        <div class="row arcive">
          <div class="col-lg-9">
            <div class="Abrasives_text_box">
              <div class="Abrasives-link">
                <router-link to="/">Home</router-link> / <router-link to="/products">Shop</router-link> /
                <span>Products</span>
              </div>

              <div class="Abrasives_titel">
                <h2>Products</h2>
                <p>Explore our complete range of products. Find the right products for your requirements.</p>
              </div>
            </div>
          </div>
        </div>

        <div class="row slide-start">
          <!-- FILTER SIDEBAR -->
          <div class="col-xxl-2 col-xl-2 col-lg-3 col-md-12 sticky_filter_box">
            <ProductFilter
              :selected-category="selectedCategory"
              :selected-brand="selectedBrand"
              @filter-change="handleFilterChange"
              @attribute-change="handleAttributeChange"
              @clear="clearFilters" />
          </div>

          <!-- PRODUCT LISTING -->
          <div class="col-xxl-10 col-xl-10 col-lg-9 col-md-12">
            <!-- PRODUCT COUNT -->
            <div class="product-list-header">
              <span> Showing {{ products.length }} of {{ totalProducts }} products </span>
            </div>

            <!-- LOADING -->
            <div v-if="loading" class="product-loading">Loading products...</div>

            <!-- ERROR -->
            <div v-else-if="errorMessage" class="product-message">
              {{ errorMessage }}
            </div>

            <!-- EMPTY -->
            <div v-else-if="products.length === 0" class="product-message">No products found.</div>

            <!-- PRODUCTS -->
            <div v-else class="row product-grid">
              <div v-for="product in products" :key="product.id" class="col-xxl-3 col-xl-3 col-lg-4 col-md-6 col-sm-6">
                <div class="waterParent-box">
                  <router-link :to="`/product/${product.slug}`" class="product-image-link">
                    <div class="image-content-box">
                      <img
                        :src="product.featured_image || '/no-image.png'"
                        :alt="formatProductName(product.slug)"
                        class="img-fluid"
                        @error="handleImageError" />
                    </div>
                  </router-link>

                  <div class="image-textbox">
                    <h3>{{ product.category_name || 'PRODUCT' }}</h3>

                    <h2>
                      {{ formatProductName(product.slug) }}
                    </h2>
                    <div class="image-textbox-btnwrap">
                    <router-link :to="`/product/${product.slug}`" class="theme-btn"> <span><i class="pi pi-shopping-bag"></i></span> VISIT PRODUCT</router-link>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <!-- COREUI PAGINATION -->
            <div v-if="!loading && totalPages > 1" class="product-pagination">
              <CSmartPagination :active-page="currentPage" :pages="totalPages" align="center" @active-page-change="handlePageChange" />
            </div>
          </div>
        </div>
      </div> 
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { CSmartPagination } from '@coreui/vue-pro';

import api from '@/services/axios';
import ProductFilter from './ProductFilter.vue';
const route = useRoute();
const router = useRouter();

// Product data
const products = ref([]);
const loading = ref(false);
const errorMessage = ref('');
const filter = ref(null);

const currentPage = ref(1);
const totalPages = ref(1);
const totalProducts = ref(0);

// URL filter values
const selectedCategory = ref('');
const selectedBrand = ref('');

// Prevent stale API responses from replacing newer results
let requestNumber = 0;

// Pagination
const handlePageChange = (page) => {
  if (!page || page === currentPage.value) return;

  currentPage.value = page;
  fetchProducts();
};

// Product name from slug because the supplied API
// response does not currently include a product name.
const formatProductName = (slug) => {
  if (!slug) return 'Product';

  return slug
    .split('-')
    .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
    .join(' ');
};

// Image fallback
const handleImageError = (event) => {
  event.target.onerror = null;
  event.target.src = '/no-image.png';
};

// Update URL when filter changes
const handleFilterChange = async ({ type, slug }) => {
  const query = {
    ...route.query,
    page: undefined,
  };

  // API currently accepts one search_field/slug pair.
  // So only one filter is applied at a time.
  if (type === 'category') {
    query.category = slug || undefined;
    query.brand = undefined;
  }

  if (type === 'brand') {
    query.brand = slug || undefined;
    query.category = undefined;
  }

  await router.replace({ query });
};

// Clear all filters
const clearFilters = async () => {
  filter.value = null;
  fetchProducts();
};

// Build API request based on URL query
const buildFilterPayload = () => {
  if (route.query.category) {
    return {
      search_field: 'category_id',
      slug: String(route.query.category),
      filter: filter?.value,
    };
  }

  if (route.query.brand) {
    return {
      search_field: 'brand_id',
      slug: String(route.query.brand),
    };
  }

  return {};
};

// Fetch products
const fetchProducts = async () => {
  const currentRequest = ++requestNumber;

  loading.value = true;
  errorMessage.value = '';

  try {
    const payload = buildFilterPayload();

    const response = await api.post('/product/filter', payload, {
      params: {
        page: currentPage.value,
      },
    });

    // Ignore older API responses
    if (currentRequest !== requestNumber) return;

    if (response.data.status) {
      const result = response.data.data;

      products.value = result.data || [];

      currentPage.value = Number(result.current_page) || 1;
      totalPages.value = Number(result.last_page) || 1;
      totalProducts.value = Number(result.total) || 0;
    } else {
      products.value = [];
      totalProducts.value = 0;
      totalPages.value = 1;
    }
  } catch (error) {
    if (currentRequest !== requestNumber) return;

    console.error('Product API Error:', error);

    products.value = [];
    totalProducts.value = 0;

    errorMessage.value = error.response?.data?.message || 'Unable to fetch products. Please try again.';
  } finally {
    if (currentRequest === requestNumber) {
      loading.value = false;
    }
  }
};
const handleAttributeChange = (attributes) => {
  filter.value = attributes;
  console.log('Selected Attributes:', filter.value);
  fetchProducts();

  // Apply attribute filters here
};
// Watch URL query parameters
watch(
  () => [route.query.category, route.query.brand],
  () => {
    selectedCategory.value = route.query.category ? String(route.query.category) : '';

    selectedBrand.value = route.query.brand ? String(route.query.brand) : '';

    currentPage.value = 1;

    fetchProducts();
  },
  { immediate: true }
);
</script>
