```vue
<template>
  <div class="frontend-page frontend-productdetail">
    <div class="container">
      <!-- Product Loading -->
      <CSpinner v-if="productLoading" size="sm" class="me-1" />

      <!-- Error -->
      <div v-else-if="error" class="text-center py-5">
        <p>{{ error }}</p>
        <button type="button" class="theme-btn" @click="getProductDetail">Retry</button>
      </div>

      <template v-else-if="product">
        <!-- Breadcrumb -->
        <div class="link-panel">
          <div class="Abrasives-link">
            <router-link to="/">Home</router-link>
            /

            <template v-if="product.category_tree?.length">
              <template v-for="category in product.category_tree" :key="category.id">
                /
                <router-link :to="`/products/${category.slug}`">
                  {{ category.name }}
                </router-link>
              </template>
            </template>

            <template v-else-if="product.category">
              /
              <router-link :to="`/products/${product.category.slug}`">
                {{ product.category.name }}
              </router-link>
            </template>

            /
            <span class="active">{{ product.name }}</span>
          </div>
        </div>

        <!-- Product Information -->
        <div class="product-show">
          <div class="row slide-start">
            <!-- Product Images -->
            <div class="col-xxl-4 col-xl-4 col-lg-4 col-md-12 col-sm-12">
              <div class="product-showBox">
                <div class="show-productImg">
                  <img class="img-fluid" :src="activeImage || fallbackImage" :alt="product.name" @error="handleImageError" />
                </div>

                <div v-if="productImages.length > 1" class="product-thumbel">
                  <a
                    v-for="(image, index) in productImages"
                    :key="index"
                    href="#"
                    :class="{ active1: activeImage === image }"
                    @click.prevent="selectImage(image)">
                    <img class="img-fluid" :src="image" :alt="`${product.name} ${index + 1}`" @error="handleImageError" />
                  </a>
                </div>
              </div>
            </div>

            <!-- Product Details -->
            <div class="col-xxl-8 col-xl-8 col-lg-8 col-md-12 col-sm-12">
              <div class="product-detail-box">
                <h6>{{ product.brand?.name || 'N/A' }}</h6>

                <h1>{{ product.name }}</h1>

                <div class="instockBox">
                  <div>
                    <p>SKU: {{ product.model_no || 'N/A' }}</p>
                  </div>

                  <p>
                    {{ product.short_description || '' }}
                  </p>
                </div>

                <!-- Product Attributes -->
                <div v-if="product.attributes?.length" class="grite_box">
                  <div>
                    <div class="name_grite">
                      <h5 v-for="attribute in product.attributes" :key="attribute.attribute_id">
                        {{ attribute.attribute_name }}
                      </h5>
                    </div>

                    <div class="number_grite">
                      <h5 v-for="attribute in product.attributes" :key="attribute.attribute_id">
                        {{ attribute.attribute_values?.join(', ') || 'N/A' }}
                      </h5>
                    </div>
                  </div>
                </div>

                <!-- Quantity and RFQ -->
                <div class="contetybox">
                  <div class="incre_decre_btn">
                    <button type="button" class="decrement" @click="changeMainQuantity(-1)">-</button>

                    <span>{{ mainQuantity }}</span>

                    <button type="button" class="increment" @click="changeMainQuantity(1)">+</button>
                  </div>

                  <!-- Add Main Product -->
                  <div class="add-list_btn">
                    <button type="button" :disabled="mainCartLoading" @click.stop="addMainProductToCart">
                      <template v-if="mainCartLoading">
                        <CSpinner size="sm" class="me-1" />
                        PLEASE WAIT
                      </template>

                      <template v-else> + ADD TO RFQ LIST </template>
                    </button>
                  </div>
                </div>

                <!-- Product Specifications -->
                <div class="list-item-text">
                  <div v-for="(specification, index) in product.specifications" :key="index">
                    <div class="tick-round">
                      <svg fill="none" height="8" viewBox="0 0 10 8" width="10" xmlns="http://www.w3.org/2000/svg">
                        <path
                          d="M-0.000133097 3.92861L1.30171 2.62215L3.43914 4.72265L8.18026 -1.10269e-05L9.49134 1.30645L3.43914 7.32634L-0.000133097 3.92861Z"
                          fill="#1F7A4D" />
                      </svg>
                    </div>

                    <div>
                      <p>{{ specification }}</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </template>
    </div>

    <!-- Available Variants -->
    <div v-if="product && product.variants?.length" class="tabel pt-0">
      <div class="container">
        <div class="tabel_text">
          <h6>AVAILABLE VARIANTS</h6>
          <h3>Choose Your Options & Quantity</h3>
        </div>

        <div class="row justify-content-center">
          <div class="col-xxl-12 col-xl-12 col-lg-12 col-md-12 col-sm-12">
            <div class="tabel-formate">
              <table>
                <thead>
                  <tr>
                    <th v-for="attribute in product.attributes" :key="attribute.attribute_id">
                      {{ attribute.attribute_name }}
                    </th>

                    <th>SKU</th>
                    <th>QTY</th>
                  </tr>
                </thead>

                <tbody>
                  <tr v-for="variant in product.variants" :key="variant.id">
                    <td v-for="attribute in product.attributes" :key="attribute.attribute_id">
                      {{ getVariantAttributeValue(variant, attribute.attribute_id) }}
                    </td>

                    <td>{{ variant.sku || 'N/A' }}</td>

                    <td>
                      <div class="tabel_increment">
                        <div>
                          <div class="tabel_count">
                            <button type="button" class="decrement" @click="changeVariantQuantity(variant.id, -1)">-</button>

                            <span class="count">
                              {{ variantQuantities[variant.id] || 1 }}
                            </span>

                            <button type="button" class="increment" @click="changeVariantQuantity(variant.id, 1)">+</button>
                          </div>
                        </div>

                        <div class="plus_addBtn">
                          <button type="button" :disabled="variantLoadingId === variant.id" @click.stop="addVariantToRFQ(variant)">
                            <template v-if="variantLoadingId === variant.id">
                              <CSpinner size="sm" class="me-1" />
                              PLEASE WAIT
                            </template>

                            <template v-else> + ADD </template>
                          </button>
                        </div>
                      </div>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Product Description and Specifications -->
    <section v-if="product" class="description-box">
      <div class="container">
        <div class="row slide-start">
          <div class="col-xxl-8 col-xl-8 col-lg-8 col-md-12 col-sm-12">
            <div class="description-content">
              <h3>Full Description</h3>

              <div v-if="product.description" v-html="product.description"></div>

              <p v-else>No description available.</p>
            </div>
          </div>

          <!-- Specifications -->
          <div class="col-xxl-4 col-xl-4 col-lg-4 col-md-12 col-sm-12">
            <div class="SpecificationsBox">
              <h2>Specifications</h2>
            </div>

            <div class="SpecificationsBrand_box">
              <div>
                <div class="brand">
                  <h5>BRAND</h5>
                </div>

                <div class="norton">
                  <h5>{{ product.brand?.name || 'N/A' }}</h5>
                </div>
              </div>

              <div v-for="attribute in product.attributes" :key="attribute.attribute_id">
                <div class="brand">
                  <h5>{{ attribute.attribute_name }}</h5>
                </div>

                <div class="norton">
                  <h5>
                    {{ attribute.attribute_values?.join(', ') || 'N/A' }}
                  </h5>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- YOU MAY ALSO NEED -->
    <section v-if="similarProducts.length" class="needBox">
      <div class="container">
        <div class="Need_section">
          <h2>You May Also Need</h2>

          <div class="row product-grid">
            <div v-for="similar in similarProducts" :key="similar.id" class="col-xxl-2 col-xl-2 col-lg-2 col-md-6 col-sm-6">
              <div class="waterParent-box">
                <div class="image-content-box">
                  <router-link :to="`/product/${similar.slug}`" class="image-content-box">
                    <img
                      :src="similar.featured_image || fallbackImage"
                      :alt="similar.name"
                      class="img-fluid"
                      @error="handleSimilarImageError" />
                  </router-link>
                </div>

                <div class="image-textbox">
                  <h3>
                    {{ similar.category_name || 'PRODUCT' }}
                  </h3>

                  <h2>
                    {{ similar.name }}
                  </h2>

                  <router-link :to="`/product/${similar.slug}`" class="theme-btn">
                    <span><i class="pi pi-shopping-bag"></i></span> VIEW PRODUCT</router-link
                  >
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch, nextTick } from 'vue';
import { CSpinner } from '@coreui/vue';
import { useRoute } from 'vue-router';
import { useToast } from 'vue-toastification';

import api from '@/services/axios';
import { useCartStore } from '@/stores/cartStore';

// =================================
// INITIALIZATION
// =================================

const route = useRoute();
const toast = useToast();

const { addToCart } = useCartStore();

// =================================
// STATE
// =================================

const product = ref(null);

const productLoading = ref(false);

const error = ref('');

const activeImage = ref('');

const mainQuantity = ref(1);

const variantQuantities = ref({});

// Independent cart loading states
const mainCartLoading = ref(false);
const variantLoadingId = ref(null);

// Similar Products
const similarProducts = ref([]);
const similarProductsLoading = ref(false);

const fallbackImage = '/frontend-assets/image/flexcut.png';

// =================================
// SCROLL POSITION PRESERVATION
// =================================

const getCurrentScrollPosition = () => {
  return window.scrollY || window.pageYOffset || 0;
};

const restoreScrollPosition = async (scrollPosition) => {
  await nextTick();

  requestAnimationFrame(() => {
    window.scrollTo(0, scrollPosition);

    // Restore once more after the browser completes layout.
    requestAnimationFrame(() => {
      window.scrollTo(0, scrollPosition);
    });
  });
};

// =================================
// PRODUCT IMAGES
// =================================

const productImages = computed(() => {
  if (!product.value) return [];

  const images = [];

  if (product.value.featured_image) {
    images.push(product.value.featured_image);
  }

  if (Array.isArray(product.value.additional_photos)) {
    product.value.additional_photos.forEach((photo) => {
      let image = '';

      if (typeof photo === 'string') {
        image = photo;
      } else if (photo && typeof photo === 'object') {
        image = photo.image_preview || photo.preview || photo.url || photo.image || photo.path || '';
      }

      if (image && !images.includes(image)) {
        images.push(image);
      }
    });
  }

  return images;
});

// =================================
// FETCH PRODUCT DETAIL
// =================================

const getProductDetail = async () => {
  const slug = route.params.slug;

  if (!slug) {
    error.value = 'Product slug is missing.';
    return;
  }

  error.value = '';
  productLoading.value = true;

  product.value = null;
  activeImage.value = '';
  variantQuantities.value = {};
  mainQuantity.value = 1;
  similarProducts.value = [];

  try {
    const response = await api.post('/product/detail', {
      slug: slug,
    });

    if (response.data?.status === true) {
      product.value = response.data.data;

      activeImage.value = product.value.featured_image || '';

      const quantities = {};

      (product.value.variants || []).forEach((variant) => {
        quantities[variant.id] = 1;
      });

      variantQuantities.value = quantities;

      await getSimilarProducts(slug);
    } else {
      error.value = response.data?.message || 'Unable to fetch product details.';
    }
  } catch (err) {
    console.error('Product detail API error:', err);

    error.value = err.response?.data?.message || 'Something went wrong while loading the product.';
  } finally {
    productLoading.value = false;
  }
};

// =================================
// FETCH SIMILAR PRODUCTS
// =================================

const getSimilarProducts = async (slug) => {
  if (!slug) return;

  similarProductsLoading.value = true;
  similarProducts.value = [];

  try {
    const response = await api.post('/similar-product', {
      slug: slug,
    });

    if (response.data?.status === true) {
      similarProducts.value = response.data?.data?.similar_products || [];
    } else {
      similarProducts.value = [];

      console.warn(response.data?.message || 'Similar products not found.');
    }
  } catch (err) {
    console.error('Similar products API error:', err);

    similarProducts.value = [];
  } finally {
    similarProductsLoading.value = false;
  }
};

// =================================
// IMAGE FUNCTIONS
// =================================

const selectImage = (image) => {
  activeImage.value = image;
};

const handleImageError = (event) => {
  event.target.onerror = null;
  event.target.src = fallbackImage;
};

const handleSimilarImageError = (event) => {
  event.target.onerror = null;
  event.target.src = fallbackImage;
};

// =================================
// QUANTITY FUNCTIONS
// =================================

const changeMainQuantity = (delta) => {
  mainQuantity.value = Math.max(1, mainQuantity.value + delta);
};

const changeVariantQuantity = (variantId, delta) => {
  const currentQuantity = variantQuantities.value[variantId] || 1;

  variantQuantities.value[variantId] = Math.max(1, currentQuantity + delta);
};

// =================================
// VARIANT AVAILABILITY
// =================================

const isVariantAvailable = (variant) => {
  return Boolean(variant.status) && Number(variant.stock_quantity) > 0;
};

// =================================
// ADD MAIN PRODUCT TO RFQ
// =================================

const addMainProductToCart = async () => {
  if (!product.value || mainCartLoading.value) return;

  const firstVariant = product.value.variants?.[0] || null;

  if (!firstVariant) {
    toast.error('First variant is currently unavailable.');
    return;
  }

  // Save current page scroll position.
  const savedScrollPosition = getCurrentScrollPosition();

  mainCartLoading.value = true;

  try {
    const response = await addToCart({
      product_id: product.value.id,
      quantity: mainQuantity.value,
      variant_id: firstVariant.id,
    });

    toast.success(response?.message || 'Product added to RFQ list.');
  } catch (err) {
    console.error('Main product cart error:', err);

    toast.error(err.response?.data?.message || err.message || 'Unable to add product to RFQ list.');
  } finally {
    mainCartLoading.value = false;

    // Restore the previous scroll position.
    await restoreScrollPosition(savedScrollPosition);
  }
};

// =================================
// ADD SELECTED VARIANT TO RFQ
// =================================

const addVariantToRFQ = async (variant) => {
  if (!product.value || variantLoadingId.value !== null) return;

  // Save current page scroll position.
  const savedScrollPosition = getCurrentScrollPosition();

  variantLoadingId.value = variant.id;

  const quantity = variantQuantities.value[variant.id] || 1;

  try {
    const response = await addToCart({
      product_id: product.value.id,
      quantity: quantity,
      variant_id: variant.id,
    });

    toast.success(response?.message || 'Variant added to RFQ list.');
  } catch (err) {
    console.error('Variant cart error:', err);

    toast.error(err.response?.data?.message || err.message || 'Unable to add variant to RFQ list.');
  } finally {
    variantLoadingId.value = null;

    // Restore the previous scroll position.
    await restoreScrollPosition(savedScrollPosition);
  }
};

// =================================
// VARIANT ATTRIBUTE VALUE
// =================================

const getVariantAttributeValue = (variant, attributeId) => {
  const attribute = variant.product_attributes?.find((item) => Number(item.product_attribute_id) === Number(attributeId));

  return attribute?.value || '-';
};

// =================================
// INITIAL API CALL
// =================================

onMounted(() => {
  getProductDetail();
});

// =================================
// WATCH PRODUCT SLUG
// =================================

watch(
  () => route.params.slug,
  (newSlug, oldSlug) => {
    if (newSlug && newSlug !== oldSlug) {
      getProductDetail();
    }
  }
);
</script>
```
