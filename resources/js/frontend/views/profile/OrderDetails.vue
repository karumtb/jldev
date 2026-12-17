<template>
  <div class="order-details-page">
    <div class="container">
      <!-- Page Header -->
      <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
        <div>
          <h2 class="page-heading mb-2">Enquiry Details</h2>
          <ol class="breadcrumb mb-0">
            <li class="breadcrumb-item">
              <a href="#">My Profile</a>
            </li>
            <li class="breadcrumb-item">
              <a href="#">Order Details</a>
            </li>
            <li class="breadcrumb-item active">Details</li>
          </ol>
        </div>

        <button class="btn btn-outline-custom mt-3 mt-sm-0" type="button" @click="router.back()">
          <i class="fa fa-arrow-left me-2"></i> Back to Account
        </button>
      </div>

      <!-- Loading -->
      <div v-if="loading" class="text-center py-5"><i class="fa fa-spinner fa-spin"></i> Loading enquiry details...</div>

      <!-- Error -->
      <div v-else-if="errorMessage" class="alert alert-danger">
        {{ errorMessage }}
      </div>

      <template v-else-if="order">
        <!-- Enquiry Overview -->
        <div class="enquiry-card">
          <div class="card-heading">
            <h5>
              <i class="fa fa-file-text-o me-2 text-primary"></i>
              Enquiry Overview
            </h5>
            <span class="status-badge">
              {{ $titleCase(order.status) || '-' }}
            </span>
          </div>

          <div class="card-body-custom">
            <div class="row">
              <div class="col-md-3 col-6">
                <div class="info-label">Request ID</div>
                <div class="info-value enquiry-id">#{{ order.order_number }}</div>
              </div>

              <div class="col-md-3 col-6">
                <div class="info-label">Enquiry Date</div>
                <div class="info-value">
                  {{ order.date || '-' }}
                </div>
              </div>

              <div class="col-md-3 col-6">
                <div class="info-label">Enquiry Time</div>
                <div class="info-value">
                  {{ order.time || '-' }}
                </div>
              </div>

              <div class="col-md-3 col-6">
                <div class="info-label">Enquiry Source</div>
                <div class="info-value">
                  {{ order.enquiry_source || '-' }}
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="row">
          <!-- Left Content -->
          <div class="col-lg-12">
            <!-- Product Details -->
            <div class="enquiry-card">
              <div class="card-heading">
                <h5>
                  <i class="fa fa-cube me-2 text-primary"></i>
                  Product Details
                </h5>
              </div>

              <div class="card-body-custom">
                <template v-if="products.length">
                  <div
                    v-for="(item, index) in products"
                    :key="item.id"
                    class="row align-items-center"
                    :class="{ 'mb-4': index !== products.length - 1 }">
                    <div class="col-sm-8">
                      <div class="d-flex align-items-center">
                        <img :src="item?.product?.featured_image_preview" class="product-image me-3" alt="Product" />

                        <div>
                          <div class="product-name">
                            {{ item.product?.product_name || item.product?.name || 'Product' }}
                          </div>

                          <div class="product-meta">SKU: {{ item.product?.sku || '-' }}</div>

                          <div class="product-meta">Category: {{ getCategoryName(item.product) }}</div>

                          <div v-if="item.attributes && item.attributes.length" class="product-meta">
                            <strong>Attributes:</strong>

                            <span v-for="(attribute, attrIndex) in item.attributes" :key="attrIndex">
                              {{ attribute.attribute }}: {{ attribute.value }}{{ attrIndex !== item.attributes.length - 1 ? ', ' : '' }}
                            </span>
                          </div>

                          <div v-if="item.notes" class="product-meta">Notes: {{ item.notes }}</div>
                        </div>
                      </div>
                    </div>

                    <div class="col-sm-4 mt-3 mt-sm-0 text-sm-right">
                      <span class="quantity-badge"> Quantity: {{ item.quantity }} </span>
                    </div>
                  </div>
                </template>

                <div v-else class="text-center py-3">No products found.</div>
              </div>
            </div>

            <!-- Customer Message -->
            <div class="enquiry-card">
              <div class="card-heading">
                <h5>
                  <i class="fa fa-commenting-o me-2 text-primary"></i>
                  Enquiry Message
                </h5>
              </div>

              <div class="card-body-custom">
                <div class="message-box">
                  {{ order.message || 'No enquiry message available.' }}
                </div>
              </div>
            </div>

            <!-- Admin Reply -->
            <div class="enquiry-card" style="display: none">
              <div class="card-heading">
                <h5>
                  <i class="fa fa-reply me-2 text-primary"></i>
                  Admin Reply / Internal Notes
                </h5>
              </div>

              <div class="card-body-custom">
                <form @submit.prevent="saveReply">
                  <div class="form-group">
                    <label class="info-label">Reply / Notes</label>
                    <textarea class="form-control" placeholder="Write your reply or internal notes here..."></textarea>
                  </div>

                  <button type="submit" class="btn-primary-custom"><i class="fa fa-save me-1"></i> Save Reply</button>
                </form>
              </div>
            </div>
          </div>

          <!-- Right Sidebar -->
        </div>
      </template>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import api from '@/services/axios';

const route = useRoute();
const router = useRouter();

// Loading
const loading = ref(false);

// Error
const errorMessage = ref('');

// Order Data
const order = ref(null);

// Product List
const products = ref([]);

// Fetch Order Details
const fetchOrderDetails = async () => {
  const orderNumber = route.params.order_number || route.params.id;

  if (!orderNumber) {
    errorMessage.value = 'Order number is required.';
    return;
  }

  loading.value = true;
  errorMessage.value = '';

  try {
    const response = await api.post('/customer/order-details', {
      order_number: orderNumber,
    });

    if (response.data.status) {
      const result = response.data.data;

      order.value = result.order || {};
      products.value = result.products || [];
    } else {
      errorMessage.value = response.data.message || 'Unable to fetch order details.';
    }
  } catch (error) {
    console.error('Order Details API Error:', error);

    errorMessage.value = error.response?.data?.message || 'Something went wrong while fetching order details.';
  } finally {
    loading.value = false;
  }
};

// Product Image
const getProductImage = (product) => {
  if (!product) return null;

  return product.image_url || product.product_image_url || product.product_image || product.image || null;
};

// Product Category
const getCategoryName = (product) => {
  if (!product) return '-';

  return product.category?.category_name || product.category?.name || product.category_name || '-';
};

// Admin Reply
const saveReply = () => {
  alert('Reply saved successfully!');
};

// Mounted
onMounted(() => {
  fetchOrderDetails();
});
</script>
