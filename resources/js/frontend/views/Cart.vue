<template>
  <div class="frontend-page frontend-rfq-list">
    <section class="requerd_section">
      <div class="container">
        <!-- Header -->
        <div class="row arcive">
          <div class="col-lg-9">
            <div class="Abrasives_text_box">
              <div class="Abrasives-link">
                <router-link to="/">Home</router-link> /
                <span class="active">RFQ List</span>
              </div>

              <div class="Abrasives_titel">
                <h2>Your RFQ List</h2>
                <p>Products you've saved for a quote — adjust quantities, then request a formal estimate whenever you're ready.</p>
              </div>
            </div>
          </div>

          <div class="col-lg-3">
            <div class="productOption_value">
              <label class="wrapper-select">
                <select class="select">
                  <option value="">Sort: Best Match</option>
                </select>
              </label>
            </div>
          </div>
        </div>

        <!-- Loading -->
        <div v-if="loading" class="text-center py-5">
          <CSpinner />
          <p class="mt-2">Loading your RFQ list...</p>
        </div>

        <!-- Error -->
        <div v-else-if="error" class="text-center py-5">
          <p>{{ error }}</p>
          <button type="button" class="theme-btn" @click="getCart">Retry</button>
        </div>

        <!-- Cart Content -->
        <div v-else class="row slide-start">
          <!-- Products -->
          <div class="col-xxl-8 col-xl-8 col-lg-8 col-md-12 col-sm-12">
            <div class="request_listBox">
              <!-- Empty Cart -->
              <div v-if="products.length === 0" class="empty-cart text-center py-5">
                <h3>Your RFQ list is empty</h3>
                <p>You haven't added any products yet.</p>

                <router-link to="/" class="theme-btn"> Continue Shopping </router-link>
              </div>

              <!-- Cart Products -->
              <div v-for="product in products" :key="product.id" class="show_product_content">
                <div class="show_product_price">
                  <!-- Product Details -->
                  <div class="jcnj">
                    <div>
                      <div class="show_thumbel">
                        <img
                          :src="getProductImage(product)"
                          :alt="product.product?.name || 'Product'"
                          class="img-fluid"
                          @error="handleImageError" />
                      </div>
                    </div>

                    <div class="show_thumbel_text">
                      <h3>
                        {{ product.product?.brand?.name || 'N/A' }}
                      </h3>

                      <h2>
                        {{ product.product?.name || 'Product' }}
                      </h2>

                      <p>SKU: {{ product.variant?.sku || 'N/A' }}</p>

                      <p v-if="product.product?.category?.name">Category: {{ product.product.category.name }}</p>
                    </div>
                  </div>

                  <!-- Quantity and Remove -->
                  <div class="increment_patten">
                    <div>
                      <div class="incre_decre_btn hf">
                        <button
                          type="button"
                          class="decrement"
                          :disabled="isUpdating(product.id) || isRemoving(product.id) || product.quantity <= 1"
                          @click="changeQuantity(product, -1)">
                          -
                        </button>

                        <span>{{ product.quantity }}</span>

                        <button
                          type="button"
                          class="increment"
                          :disabled="isUpdating(product.id) || isRemoving(product.id)"
                          @click="changeQuantity(product, 1)">
                          +
                        </button>
                      </div>
                    </div>

                    <div class="crose">
                      <button
                        type="button"
                        class="click_crose close-btn"
                        :disabled="isRemoving(product.id) || isUpdating(product.id)"
                        title="Remove product"
                        @click="removeProduct(product)">
                        <CSpinner v-if="isRemoving(product.id)" size="sm" />
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Request Summary -->
          <div v-if="products.length" class="col-xxl-4 col-xl-4 col-lg-4 col-md-12 col-sm-12">
            <div class="summary_box">
              <h3>Request Summary</h3>

              <div>
                <div class="ite">
                  <h5>Items</h5>
                </div>

                <div class="ite-number">
                  <h5>{{ products.length }}</h5>
                </div>
              </div>

              <div>
                <div class="ite">
                  <h5>Total Units</h5>
                </div>

                <div class="ite-number">
                  <h5>{{ totalUnits }}</h5>
                </div>
              </div>

              <div>
                <div class="ite">
                  <h5>Estimated Ship Date</h5>
                </div>

                <div class="ite-number">
                  <h5>Same day</h5>
                </div>
              </div>

              <div class="sumary_pra">
                <p>Pricing isn't shown online — submit this list and we'll email a formal estimate with your account pricing.</p>
              </div>

              <!-- Request Estimate -->
              <div class="request_btn">
                <button type="button" @click="submitEstimate" :disabled="estimateLoading">
                  <CSpinner v-if="estimateLoading" component="span" size="sm" class="me-2" aria-hidden="true" />

                  {{ estimateLoading ? 'SUBMITTING...' : 'REQUEST ESTIMATE →' }}
                </button>
              </div>

              <div class="browsing_btn">
                <div>
                  <router-link to="/"> ← Continue browsing </router-link>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Estimate Popup -->
    <section class="popup" v-if="showEstimatePopup" @click.self="showEstimatePopup = false">
      <form class="popup_box" @submit.prevent="submitEstimate">
        <div class="crose1">
          <button type="button" class="click_crose" @click="showEstimatePopup = false"></button>
        </div>

        <div class="popup_text">
          <h4>ONE LAST STEP</h4>

          <h2>Where Should We Send Your Estimate?</h2>

          <p>
            We'll price out all {{ products.length }} items on your list and email a formal, no-obligation estimate within one business day.
          </p>
        </div>

        <div class="account_detailesBox metadata-gap">
          <label for="email-send">EMAIL ADDRESS</label>

          <input type="email" placeholder="" id="email-send" v-model.trim="estimate.email" name="email" required />
        </div>

        <div class="account_detailesBox metadata-gap">
          <label for="optional">COMPANY NAME (OPTIONAL)</label>

          <input type="text" placeholder="" id="optional" v-model.trim="estimate.company_name" name="company_name" />
        </div>

        <div class="estimate">
          <button type="submit" :disabled="estimateLoading">
            <CSpinner v-if="estimateLoading" size="sm" class="me-1" />

            {{ estimateLoading ? 'PLEASE WAIT' : 'SEND MY ESTIMATE' }}
          </button>
        </div>

        <div class="no_updet">
          <div>
            <svg width="10" height="8" viewBox="0 0 10 8" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path
                d="M-0.000133097 3.92861L1.30171 2.62215L3.43914 4.72265L8.18026 -1.10269e-05L9.49134 1.30645L3.43914 7.32634L-0.000133097 3.92861Z"
                fill="#1F7A4D" />
            </svg>
          </div>

          <div>
            <p>No spam. We'll only email your estimate and order updates.</p>
          </div>
        </div>
      </form>
    </section>
  </div>
</template>

<script setup>
import { ref, computed, reactive, onMounted } from 'vue';
import { CSpinner } from '@coreui/vue';
import { useToast } from 'vue-toastification';
import { useRouter } from 'vue-router';

import api from '@/services/axios';
import { useCartStore } from '@/stores/cartStore';

import { setRedirectUrl } from '../router/authRedirect.js';

// =================================
// INITIALIZATION
// =================================

const toast = useToast();
const router = useRouter();

const { cartState, fetchCart, removeFromCart, addToCart } = useCartStore();

const fallbackImage = '/frontend-assets/image/flexcut.png';

// =================================
// STATE
// =================================

const loading = ref(false);
const error = ref('');

const updatingIds = ref([]);
const removingIds = ref([]);

const showEstimatePopup = ref(false);
const estimateLoading = ref(false);

const estimate = reactive({
  email: '',
  company_name: '',
});

// =================================
// CART PRODUCTS
// =================================

const products = computed(() => cartState.cartItems || []);

const totalUnits = computed(() => {
  return products.value.reduce((total, product) => total + Number(product.quantity || 0), 0);
});

// =================================
// AUTHENTICATION
// =================================

const isLoggedIn = () => {
  return !!localStorage.getItem('auth_token');
};

// =================================
// GET CART
// Guest users can also access cart
// =================================

const getCart = async () => {
  loading.value = true;
  error.value = '';

  try {
    await fetchCart();
  } catch (err) {
    console.error('Cart list error:', err);

    error.value = err.response?.data?.message || err.message || 'Unable to load your RFQ list.';

    toast.error(error.value);
  } finally {
    loading.value = false;
  }
};

// =================================
// REQUEST ESTIMATE BUTTON
// Login required only on button click
// =================================

const requestEstimate = () => {
  if (!products.value.length) {
    toast.error('Your RFQ list is empty.');
    return;
  }

  // Guest user
  if (!isLoggedIn()) {
    // Save current page in existing module variable
    setRedirectUrl('/cart');

    // Redirect to login
    router.push('/sign-in');

    return;
  }

  // Logged-in user
  // Open existing estimate popup
  showEstimatePopup.value = true;
};

// =================================
// PRODUCT IMAGE
// =================================

const getProductImage = (cartItem) => {
  return cartItem.product?.featured_image_preview || cartItem.product?.featured_image || fallbackImage;
};

const handleImageError = (event) => {
  event.target.onerror = null;
  event.target.src = fallbackImage;
};

// =================================
// LOADING CHECK
// =================================

const isUpdating = (cartId) => {
  return updatingIds.value.includes(cartId);
};

const isRemoving = (cartId) => {
  return removingIds.value.includes(cartId);
};

// =================================
// CHANGE QUANTITY
// =================================

const changeQuantity = async (cartItem, delta) => {
  if (isUpdating(cartItem.id) || isRemoving(cartItem.id)) {
    return;
  }

  const newQuantity = Number(cartItem.quantity) + delta;

  if (newQuantity < 1) return;

  updatingIds.value.push(cartItem.id);

  try {
    await addToCart({
      product_id: cartItem.product_id,
      variant_id: cartItem.variant_id,
      quantity: newQuantity,
    });

    toast.success('Cart quantity updated.');
  } catch (err) {
    console.error('Quantity update error:', err);

    toast.error(err.response?.data?.message || err.message || 'Unable to update quantity.');
  } finally {
    updatingIds.value = updatingIds.value.filter((id) => id !== cartItem.id);
  }
};

// =================================
// REMOVE PRODUCT
// =================================

const removeProduct = async (cartItem) => {
  if (isRemoving(cartItem.id) || isUpdating(cartItem.id)) {
    return;
  }

  removingIds.value.push(cartItem.id);

  try {
    await removeFromCart(cartItem.id);

    toast.success('Product removed from RFQ list.');
  } catch (err) {
    console.error('Remove cart error:', err);

    toast.error(err.response?.data?.message || err.message || 'Unable to remove product.');
  } finally {
    removingIds.value = removingIds.value.filter((id) => id !== cartItem.id);
  }
};

// =================================
// SUBMIT ESTIMATE
// POST /orders
// =================================

const submitEstimate = async () => {
  if (estimateLoading.value) return;

  if (!isLoggedIn()) {
    showEstimatePopup.value = false;

    setRedirectUrl('/cart');

    router.push('/sign-in');

    return;
  }

  if (!products.value.length) {
    toast.error('Your RFQ list is empty.');
    showEstimatePopup.value = false;
    return;
  }

  estimateLoading.value = true;

  try {
    const response = await api.post('/orders', {});

    if (response.data.status) {
      toast.success(response.data.message || 'Estimate requested successfully.');

      showEstimatePopup.value = false;

      await fetchCart();
    } else {
      toast.error(response.data.message || 'Unable to submit your estimate.');
    }
  } catch (err) {
    console.error('Estimate submission error:', err);

    if (err.response?.status === 401) {
      showEstimatePopup.value = false;

      localStorage.removeItem('auth_token');

      window.dispatchEvent(new Event('auth-changed'));

      setRedirectUrl('/cart');

      router.push('/sign-in');

      return;
    }

    toast.error(err.response?.data?.message || 'Unable to submit your estimate.');
  } finally {
    estimateLoading.value = false;
  }
};

// =================================
// INITIAL LOAD
// =================================

onMounted(() => {
  getCart();
});
</script>
