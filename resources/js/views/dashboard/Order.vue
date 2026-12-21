<script setup>
import { ref, reactive, computed, onMounted } from 'vue';

import api from '@/services/adminAxios';
import { loadingStore } from '@/services/loading';
import { useBreadcrumb } from '@/services/useBreadcrumb';

import OrderDetailModal from './OrderDetailModal.vue';

import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';

import { CRow, CCol, CCard, CCardHeader, CCardBody, CButton, CSpinner, CFormSelect } from '@coreui/vue';

import CIcon from '@coreui/icons-vue';
import { cilSearch, cilReload, cilLowVision } from '@coreui/icons';

import { useToast } from 'vue-toastification';

const toast = useToast();
const { breadcrumbs } = useBreadcrumb();

// --------------------------------------------------
// STATE
// --------------------------------------------------

const orders = ref([]);
const totalRecords = ref(0);

const loading = computed(() => loadingStore.loading);

const showOrderModal = ref(false);
const selectedOrder = ref(null);

// --------------------------------------------------
// STATUS OPTIONS
// --------------------------------------------------

const statusOptions = [
  { label: 'Pending', value: 'pending' },
  { label: 'Processing', value: 'processing' },
  { label: 'Quoted', value: 'quoted' },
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
// FILTERS
// --------------------------------------------------

const filters = reactive({
  keyword: '',
  status: null,
});

const lazyParams = ref({
  first: 0,
  rows: 10,
  page: 0,
});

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
// FETCH ORDERS
// POST /orders/index
// --------------------------------------------------

const fetchOrders = async () => {
  try {
    const response = await api.post('/orders/index', {
      keyword: filters.keyword || null,
      status: filters.status || null,
      page: lazyParams.value.page + 1,
      per_page: lazyParams.value.rows,
    });

    const result = response.data;

    if (!result?.status) {
      toast.error(result?.message || 'Unable to load orders.');

      orders.value = [];
      totalRecords.value = 0;
      return;
    }

    const pagination = result.data?.data ? result.data : result.data?.orders ? result.data.orders : result.data;

    orders.value = pagination?.data || [];
    totalRecords.value = pagination?.total || 0;
  } catch (error) {
    console.error('Fetch Orders Error:', error);

    orders.value = [];
    totalRecords.value = 0;

    toast.error(error.response?.data?.message || 'Unable to load orders.');
  }
};

// --------------------------------------------------
// SEARCH
// --------------------------------------------------

const searchOrders = () => {
  lazyParams.value.first = 0;
  lazyParams.value.page = 0;

  fetchOrders();
};

// --------------------------------------------------
// RESET FILTERS
// --------------------------------------------------

const resetFilters = () => {
  filters.keyword = '';
  filters.status = null;

  lazyParams.value.first = 0;
  lazyParams.value.page = 0;

  fetchOrders();
};

// --------------------------------------------------
// PAGINATION
// --------------------------------------------------

const onPage = (event) => {
  lazyParams.value.first = event.first;
  lazyParams.value.rows = event.rows;
  lazyParams.value.page = event.page;

  fetchOrders();
};

// --------------------------------------------------
// VIEW ORDER DETAILS
// SHARED ORDER DETAIL MODAL
// --------------------------------------------------

const viewOrder = (order) => {
  selectedOrder.value = order;
  showOrderModal.value = true;
};

// --------------------------------------------------
// ORDER UPDATED
// --------------------------------------------------

const handleOrderUpdated = async () => {
  await fetchOrders();
};

// --------------------------------------------------
// MOUNTED
// --------------------------------------------------

onMounted(async () => {
  breadcrumbs.value = ['Order Management'];

  await fetchOrders();
});
</script>

<template>
  <CRow>
    <CCol :xs="12">
      <!-- ===================================== -->
      <!-- ORDER LIST -->
      <!-- ===================================== -->

      <CCard class="mb-4">
        <CCardHeader>
          <div class="d-flex justify-content-between align-items-center">
            <strong>Order Requests</strong>

            <CButton color="secondary" variant="outline" size="sm" @click="resetFilters">
              <CIcon :icon="cilReload" class="me-1" />
              Refresh
            </CButton>
          </div>
        </CCardHeader>

        <CCardBody>
          <!-- FILTERS -->

          <div class="row g-3 align-items-end mb-4">
            <div class="col-lg-5 col-md-6">
              <label class="form-label"> Search Request </label>

              <input
                v-model.trim="filters.keyword"
                type="text"
                class="form-control"
                placeholder="Request number, customer name or email"
                @keyup.enter="searchOrders" />
            </div>

            <div class="col-lg-3 col-md-6">
              <label class="form-label"> Status </label>

              <CFormSelect v-model="filters.status">
                <option value="">All Statuses</option>

                <option v-for="status in statusOptions" :key="status.value" :value="status.value">
                  {{ status.label }}
                </option>
              </CFormSelect>
            </div>

            <div class="col-lg-4 d-flex gap-2">
              <CButton color="primary" @click="searchOrders">
                <CIcon :icon="cilSearch" class="me-1" />
                Search
              </CButton>

              <CButton color="secondary" variant="outline" @click="resetFilters">
                <CIcon :icon="cilReload" class="me-1" />
                Reset
              </CButton>
            </div>
          </div>

          <!-- ORDER TABLE -->

          <DataTable
            :value="orders"
            dataKey="id"
            lazy
            paginator
            :first="lazyParams.first"
            :rows="lazyParams.rows"
            :totalRecords="totalRecords"
            :loading="loading"
            :rowsPerPageOptions="[10, 25, 50]"
            responsiveLayout="scroll"
            paginatorTemplate="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink RowsPerPageDropdown CurrentPageReport"
            currentPageReportTemplate="Showing {first} to {last} of {totalRecords} requests"
            @page="onPage">
            <template #empty>
              <div class="text-center py-4">No order requests found.</div>
            </template>

            <template #loading>
              <CSpinner />
            </template>

            <!-- SERIAL NUMBER -->

            <Column header="#" style="width: 65px">
              <template #body="{ index }">
                {{ lazyParams.first + index + 1 }}
              </template>
            </Column>

            <!-- ORDER NUMBER -->

            <Column header="Request Number" field="order_number" style="min-width: 190px" />

            <!-- CUSTOMER -->

            <Column header="Customer" style="min-width: 180px">
              <template #body="{ data }">
                <div>
                  <div class="fw-semibold">
                    {{ data.customer?.name || data.customer || data.customer_name || 'Guest' }}
                  </div>

                  <small class="text-muted">
                    {{ data.customer?.email || data.email || '' }}
                  </small>
                </div>
              </template>
            </Column>

            <!-- REQUEST DATE -->

            <Column header="Request Date" style="min-width: 130px">
              <template #body="{ data }">
                {{ formatDate(data.created_at) }}
              </template>
            </Column>

            <!-- PRODUCTS -->

            <Column header="Products" style="width: 100px">
              <template #body="{ data }">
                {{ data.details_count ?? data.details?.length ?? 0 }}
              </template>
            </Column>

            <!-- STATUS -->

            <Column header="Status" style="width: 130px">
              <template #body="{ data }">
                <Tag :value="formatStatus(data.status)" :severity="statusSeverity(data.status)" />
              </template>
            </Column>

            <!-- ACTION -->

            <Column header="Action" style="width: 110px">
              <template #body="{ data }">
                <CButton color="primary" variant="outline" size="sm" @click="viewOrder(data)">
                  <CIcon :icon="cilLowVision" class="me-1" />
                  View
                </CButton>
              </template>
            </Column>
          </DataTable>
        </CCardBody>
      </CCard>
    </CCol>
  </CRow>

  <!-- ===================================== -->
  <!-- SHARED ORDER DETAIL MODAL -->
  <!-- ===================================== -->

  <OrderDetailModal v-model:visible="showOrderModal" :order="selectedOrder" @updated="handleOrderUpdated" />
</template>
