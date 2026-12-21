<script setup>
import { ref, computed, watch } from 'vue';

import api from '@/services/adminAxios';

import {
  CRow,
  CCol,
  CButton,
  CSpinner,
  CModal,
  CModalHeader,
  CModalTitle,
  CModalBody,
  CModalFooter,
  CFormLabel,
  CFormSelect,
} from '@coreui/vue';

import CIcon from '@coreui/icons-vue';
import { cilEnvelopeClosed, cilX } from '@coreui/icons';

import Tag from 'primevue/tag';
import { useToast } from 'vue-toastification';

const toast = useToast();

// --------------------------------------------------
// PROPS & EVENTS
// --------------------------------------------------

const props = defineProps({
  visible: {
    type: Boolean,
    default: false,
  },
  order: {
    type: Object,
    default: null,
  },
});

const emit = defineEmits(['update:visible', 'updated']);

// --------------------------------------------------
// STATE
// --------------------------------------------------

const loading = ref(false);
const btnLoading = ref(false);

const selectedOrder = ref(null);

const selectedNewStatus = ref('');
const statusNote = ref('');

// --------------------------------------------------
// STATUS OPTIONS
// --------------------------------------------------

const statusOptions = [
  { label: 'Pending', value: 'pending' },
  { label: 'Processing', value: 'processing' },
  { label: 'Completed', value: 'completed' },
  { label: 'Cancelled', value: 'cancelled' },
];

// --------------------------------------------------
// STATUS HELPERS
// --------------------------------------------------

const statusSeverity = (status) => {
  const map = {
    pending: 'warn',
    processing: 'info',
    quoted: 'primary',
    completed: 'success',
    cancelled: 'danger',
  };

  return map[String(status || '').toLowerCase()] || 'secondary';
};

const formatStatus = (status) => {
  if (!status) return '-';

  return status.charAt(0).toUpperCase() + status.slice(1);
};

// --------------------------------------------------
// DATE FORMAT
// --------------------------------------------------

const formatDate = (date) => {
  if (!date) return '-';

  return new Date(date).toLocaleDateString('en-IN', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
  });
};

// --------------------------------------------------
// CUSTOMER INFORMATION
// --------------------------------------------------

const customerName = computed(() => {
  const customer = selectedOrder.value?.customer;

  if (typeof customer === 'string') {
    return customer;
  }

  return customer?.name || selectedOrder.value?.customer_name || 'Guest';
});

const customerEmail = computed(() => {
  const customer = selectedOrder.value?.customer;

  if (typeof customer === 'object' && customer) {
    return customer.email || '-';
  }

  return selectedOrder.value?.email || '-';
});

// --------------------------------------------------
// PRODUCT IMAGE
// --------------------------------------------------

const getProductImage = (product) => {
  if (!product) return null;

  return product.featured_image_preview || product.image_url || product.image || null;
};

// --------------------------------------------------
// PRODUCT ATTRIBUTES
// --------------------------------------------------

const getProductAttributes = (detail) => {
  let attributes = detail?.attributes || [];

  if (typeof attributes === 'string') {
    try {
      attributes = JSON.parse(attributes);
    } catch {
      attributes = [];
    }
  }

  return Array.isArray(attributes) ? attributes : [];
};

// --------------------------------------------------
// FETCH ORDER DETAILS
// POST /orders/show
// --------------------------------------------------

const fetchOrderDetails = async () => {
  if (!props.order?.id) return;

  loading.value = true;
  selectedOrder.value = null;

  try {
    const response = await api.post('/orders/show', {
      id: props.order.id,
    });

    if (!response.data?.status) {
      toast.error(response.data?.message || 'Unable to load order details.');

      closeModal();
      return;
    }

    const orderData = response.data.data?.order || response.data.data;

    selectedOrder.value = orderData;

    selectedNewStatus.value = orderData.status || 'pending';
    statusNote.value = '';
  } catch (error) {
    console.error('Order Details Error:', error);

    toast.error(error.response?.data?.message || 'Unable to load order details.');

    closeModal();
  } finally {
    loading.value = false;
  }
};

// --------------------------------------------------
// CLOSE MODAL
// --------------------------------------------------

const closeModal = () => {
  emit('update:visible', false);

  selectedOrder.value = null;
  selectedNewStatus.value = '';
  statusNote.value = '';
};

// --------------------------------------------------
// UPDATE ORDER STATUS
// POST /orders/update-status
// --------------------------------------------------

const updateOrderStatus = async () => {
  if (!selectedOrder.value) return;

  if (!selectedNewStatus.value) {
    toast.error('Please select a status.');
    return;
  }

  if (selectedNewStatus.value === selectedOrder.value.status) {
    toast.info('Please select a different status.');
    return;
  }

  try {
    btnLoading.value = true;

    const response = await api.post('/orders/update-status', {
      id: selectedOrder.value.id,
      status: selectedNewStatus.value,
      note: statusNote.value,
    });

    if (response.data?.status) {
      toast.success(response.data.message || 'Order status updated successfully.');

      closeModal();

      emit('updated', {
        id: selectedOrder.value?.id || props.order?.id,
        status: selectedNewStatus.value,
      });
    } else {
      toast.error(response.data?.message || 'Unable to update order status.');
    }
  } catch (error) {
    console.error('Update Order Status Error:', error);

    toast.error(error.response?.data?.message || 'Unable to update order status.');
  } finally {
    btnLoading.value = false;
  }
};

// --------------------------------------------------
// WATCH MODAL
// --------------------------------------------------

watch(
  () => [props.visible, props.order?.id],
  ([visible, orderId], previous) => {
    if (visible && orderId) {
      fetchOrderDetails();
    }

    if (!visible) {
      selectedOrder.value = null;
      selectedNewStatus.value = '';
      statusNote.value = '';
    }
  }
);
</script>

<template>
  <CModal :visible="visible" size="xl" alignment="center" scrollable backdrop="static" class="order-detail-modal" @close="closeModal">
    <!-- HEADER -->

    <CModalHeader>
      <CModalTitle>
        Order Request Details

        <span v-if="selectedOrder" class="text-muted fs-6 ms-2"> #{{ selectedOrder.order_number }} </span>
      </CModalTitle>
    </CModalHeader>

    <!-- BODY -->

    <CModalBody>
      <!-- LOADING -->

      <div v-if="loading" class="text-center py-5">
        <CSpinner color="primary" />

        <div class="text-muted mt-2">Loading order details...</div>
      </div>

      <template v-else-if="selectedOrder">
        <!-- ORDER INFORMATION -->

        <div class="detail-section mb-3">
          <div class="row g-3">
            <div class="col-md-4">
              <small class="text-muted d-block"> Request Number </small>

              <strong>
                {{ selectedOrder.order_number }}
              </strong>
            </div>

            <div class="col-md-4">
              <small class="text-muted d-block"> Request Date </small>

              <strong>
                {{ formatDate(selectedOrder.created_at) }}
              </strong>
            </div>

            <div class="col-md-4">
              <small class="text-muted d-block mb-1"> Current Status </small>

              <Tag :value="formatStatus(selectedOrder.status)" :severity="statusSeverity(selectedOrder.status)" />
            </div>
          </div>
        </div>

        <!-- CUSTOMER INFORMATION -->

        <h6 class="section-heading">Customer Information</h6>

        <div class="detail-section mb-3">
          <div class="row g-3">
            <div class="col-md-6">
              <small class="text-muted d-block"> Customer Name </small>

              <strong>
                {{ customerName }}
              </strong>
            </div>

            <div class="col-md-6">
              <small class="text-muted d-block"> Email Address </small>

              <strong>
                {{ customerEmail }}
              </strong>
            </div>
          </div>
        </div>

        <!-- CUSTOMER MESSAGE -->

        <template v-if="selectedOrder.message">
          <h6 class="section-heading">Customer Message</h6>

          <div class="detail-section mb-3">
            {{ selectedOrder.message }}
          </div>
        </template>

        <!-- REQUESTED PRODUCTS -->

        <div class="d-flex justify-content-between align-items-center mb-2">
          <h6 class="section-heading mb-0">Requested Products</h6>

          <small class="text-muted"> {{ selectedOrder.details?.length || 0 }} Products </small>
        </div>

        <div v-if="selectedOrder.details?.length" class="requested-products mb-3">
          <div v-for="(detail, index) in selectedOrder.details" :key="detail.id || index" class="product-request-card">
            <!-- IMAGE -->

            <div class="product-image-wrapper">
              <img
                v-if="getProductImage(detail.product)"
                :src="getProductImage(detail.product)"
                :alt="detail.product?.name || 'Product'"
                class="product-image" />

              <div v-else class="product-no-image">No Image</div>
            </div>

            <!-- PRODUCT INFORMATION -->

            <div class="product-information">
              <strong class="product-name">
                {{ detail.product?.name || 'Product unavailable' }}
              </strong>

              <div class="small mt-1">
                <strong>Quantity:</strong>
                {{ detail.quantity }}
              </div>

              <!-- ATTRIBUTES -->

              <div v-if="getProductAttributes(detail).length" class="mt-2">
                <small class="fw-semibold text-muted d-block mb-1"> Selected Attributes </small>

                <div class="d-flex flex-wrap gap-1">
                  <span v-for="(attribute, attrIndex) in getProductAttributes(detail)" :key="attrIndex" class="attribute-chip">
                    {{ attribute.attribute }}:

                    <strong>
                      {{ attribute.value }}
                    </strong>
                  </span>
                </div>
              </div>

              <!-- PRODUCT NOTES -->

              <div v-if="detail.notes" class="small mt-2 text-muted">
                <strong>Product Note:</strong>
                {{ detail.notes }}
              </div>
            </div>
          </div>
        </div>

        <div v-else class="text-center text-muted py-3 border rounded mb-3">No products found.</div>

        <!-- UPDATE STATUS -->

        <div class="status-update-section">
          <h6 class="mb-3">Update Request Status</h6>

          <CRow class="g-3">
            <CCol :md="4">
              <CFormLabel>
                New Status

                <span class="text-danger">*</span>
              </CFormLabel>

              <CFormSelect v-model="selectedNewStatus" :disabled="btnLoading">
                <option v-for="status in statusOptions" :key="status.value" :value="status.value">
                  {{ status.label }}
                </option>
              </CFormSelect>
            </CCol>

            <CCol :md="8">
              <CFormLabel> Admin Note </CFormLabel>

              <textarea
                v-model.trim="statusNote"
                class="form-control"
                rows="2"
                maxlength="1000"
                placeholder="Enter a note about this status update..."
                :disabled="btnLoading"></textarea>
            </CCol>
          </CRow>

          <small class="text-muted d-block mt-2"> The customer will receive an email notification when the status changes. </small>
        </div>
      </template>
    </CModalBody>

    <!-- FOOTER -->

    <CModalFooter>
      <CButton color="secondary" variant="outline" :disabled="btnLoading" @click="closeModal">
        <CIcon :icon="cilX" class="me-1" />

        Close
      </CButton>

      <CButton
        v-if="selectedOrder"
        color="primary"
        :disabled="loading || btnLoading || !selectedNewStatus || selectedNewStatus === selectedOrder.status"
        @click="updateOrderStatus">
        <CSpinner v-if="btnLoading" size="sm" class="me-1" />

        <CIcon v-else :icon="cilEnvelopeClosed" class="me-1" />

        Update & Notify
      </CButton>
    </CModalFooter>
  </CModal>
</template>

<style scoped>
.order-detail-modal :deep(.modal-dialog) {
  max-width: 1100px;
}

.order-detail-modal :deep(.modal-content) {
  border: 0;
  border-radius: 10px;
  overflow: hidden;
}

.order-detail-modal :deep(.modal-header) {
  padding: 14px 18px;
}

.order-detail-modal :deep(.modal-body) {
  padding: 16px;
  max-height: calc(100vh - 170px);
  overflow-y: auto;
}

.order-detail-modal :deep(.modal-footer) {
  padding: 10px 16px;
  background: #fff;
  border-top: 1px solid #e5e7eb;
}

/* DETAIL SECTIONS */

.detail-section {
  border: 1px solid #dedede;
  border-radius: 7px;
  padding: 12px 14px;
  background: #fff;
}

.section-heading {
  font-size: 14px;
  font-weight: 600;
  margin-bottom: 10px;
  color: #343a40;
}

/* PRODUCTS */

.requested-products {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 12px;
  margin-bottom: 16px;
}

.product-request-card {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 10px;
  border: 1px solid #dedede;
  border-radius: 7px;
  background: #fff;
  min-width: 0;
  transition: border-color 0.2s ease;
}

.product-request-card:hover {
  border-color: #b9c6d8;
}

.product-image-wrapper {
  width: 75px;
  height: 75px;
  flex: 0 0 75px;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  background: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
}

.product-image {
  width: 100%;
  height: 100%;
  object-fit: contain;
  padding: 4px;
}

.product-no-image {
  font-size: 11px;
  color: #999;
  text-align: center;
}

.product-information {
  flex: 1;
  min-width: 0;
}

.product-name {
  display: block;
  font-size: 13px;
  font-weight: 600;
  line-height: 1.4;
  color: #343a40;
  overflow-wrap: anywhere;
}

.attribute-chip {
  display: inline-block;
  background: #f1f3f5;
  border: 1px solid #e0e0e0;
  border-radius: 4px;
  padding: 3px 7px;
  font-size: 11px;
  color: #343a40;
}

/* STATUS */

.status-update-section {
  border: 1px solid #dee2e6;
  border-radius: 7px;
  padding: 14px;
  background: #f8f9fc;
}

.status-update-section h6 {
  font-size: 14px;
  font-weight: 600;
}

@media (max-width: 767px) {
  .requested-products {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 576px) {
  .order-detail-modal :deep(.modal-body) {
    padding: 12px;
  }

  .product-image-wrapper {
    width: 65px;
    height: 65px;
    flex-basis: 65px;
  }

  .status-update-section {
    padding: 11px;
  }
}
</style>
