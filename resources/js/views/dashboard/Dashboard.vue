<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';

import api from '@/services/adminAxios';
import { useBreadcrumb } from '@/services/useBreadcrumb';

import OrderDetailModal from './OrderDetailModal.vue';

import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';

import { CRow, CCol, CCard, CCardHeader, CCardBody, CButton, CSpinner } from '@coreui/vue';

import CIcon from '@coreui/icons-vue';

import { cilPeople, cilCart, cilClock, cilCheckCircle, cilReload, cilLowVision } from '@coreui/icons';

import { CChartLine } from '@coreui/vue-chartjs';
import { useToast } from 'vue-toastification';

const toast = useToast();
const router = useRouter();
const { breadcrumbs } = useBreadcrumb();

// --------------------------------------------------
// STATE
// --------------------------------------------------

const loading = ref(false);
const btnLoading = ref(false);

const showOrderModal = ref(false);
const selectedOrder = ref(null);

const stats = ref({
  total_customers: 0,
  total_orders: 0,
  total_pending: 0,
  total_delivered: 0,
});

const chart = ref({
  labels: [],
  pending: [],
  delivered: [],
});

const latestOrders = ref([]);

// --------------------------------------------------
// DASHBOARD CARDS
// --------------------------------------------------

const dashboardStats = computed(() => [
  {
    title: 'Total Customers',
    value: stats.value.total_customers,
    icon: cilPeople,
    color: 'primary',
  },
  {
    title: 'Total Orders',
    value: stats.value.total_orders,
    icon: cilCart,
    color: 'info',
  },
  {
    title: 'Total Pending',
    value: stats.value.total_pending,
    icon: cilClock,
    color: 'warning',
  },
  {
    title: 'Total Delivered',
    value: stats.value.total_delivered,
    icon: cilCheckCircle,
    color: 'success',
  },
]);

// --------------------------------------------------
// CHART DATA
// --------------------------------------------------

const chartData = computed(() => ({
  labels: chart.value.labels,

  datasets: [
    {
      label: 'Pending Orders',
      borderColor: '#f9b115',
      backgroundColor: 'rgba(249, 177, 21, 0.10)',
      pointBackgroundColor: '#f9b115',
      pointRadius: 4,
      pointHoverRadius: 6,
      borderWidth: 2,
      data: chart.value.pending,
      tension: 0.35,
      fill: false,
    },
    {
      label: 'Delivered Orders',
      borderColor: '#2eb85c',
      backgroundColor: 'rgba(46, 184, 92, 0.10)',
      pointBackgroundColor: '#2eb85c',
      pointRadius: 4,
      pointHoverRadius: 6,
      borderWidth: 2,
      data: chart.value.delivered,
      tension: 0.35,
      fill: false,
    },
  ],
}));

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,

  plugins: {
    legend: {
      display: true,
      position: 'top',
    },
  },

  layout: {
    padding: {
      top: 10,
      bottom: 10,
    },
  },

  scales: {
    x: {
      grid: {
        display: true,
      },
    },

    y: {
      beginAtZero: true,
      ticks: {
        precision: 0,
        stepSize: 1,
      },
    },
  },
};

// --------------------------------------------------
// STATUS
// --------------------------------------------------

const statusSeverity = (status) => {
  const map = {
    pending: 'warn',
    processing: 'info',
    quoted: 'primary',
    completed: 'success',
    delivered: 'success',
    cancelled: 'danger',
  };

  return map[String(status || '').toLowerCase()] || 'secondary';
};

const formatStatus = (status) => {
  if (!status) return '-';

  return status.charAt(0).toUpperCase() + status.slice(1);
};

// --------------------------------------------------
// FETCH DASHBOARD
// POST /dashboard
// --------------------------------------------------

const fetchDashboard = async () => {
  loading.value = true;

  try {
    const response = await api.post('/dashboard', {});

    if (!response.data?.status) {
      toast.error(response.data?.message || 'Unable to load dashboard.');
      return;
    }

    const data = response.data.data || {};

    // Summary cards
    stats.value = {
      total_customers: Number(data.stats?.total_customers || 0),
      total_orders: Number(data.stats?.total_orders || 0),
      total_pending: Number(data.stats?.total_pending || 0),
      total_delivered: Number(data.stats?.total_delivered || 0),
    };

    // Chart
    chart.value = {
      labels: data.chart?.labels || [],
      pending: data.chart?.pending || [],
      delivered: data.chart?.delivered || [],
    };

    // Latest 5 Orders
    latestOrders.value = (data.latest_orders || []).map((order) => ({
      id: order.id,
      order_number: order.order_number,
      customer: order.customer || 'Guest',
      order_date: order.order_date || '-',
      status: order.status || '',
      details_count: order.details_count ?? null,
    }));
  } catch (error) {
    console.error('Dashboard Error:', error);

    toast.error(error.response?.data?.message || 'Unable to load dashboard data.');
  } finally {
    loading.value = false;
  }
};

// --------------------------------------------------
// REFRESH DASHBOARD
// --------------------------------------------------

const refreshDashboard = async () => {
  if (btnLoading.value) return;

  btnLoading.value = true;

  try {
    await fetchDashboard();
  } finally {
    btnLoading.value = false;
  }
};

// --------------------------------------------------
// VIEW ALL ORDERS
// --------------------------------------------------

const viewAllOrders = () => {
  router.push('/orders');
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
  await fetchDashboard();
};

// --------------------------------------------------
// MODAL CLOSED
// --------------------------------------------------

const handleModalClosed = () => {
  selectedOrder.value = null;
};

// --------------------------------------------------
// MOUNTED
// --------------------------------------------------

onMounted(async () => {
  breadcrumbs.value = ['Dashboard'];

  await fetchDashboard();
});
</script>

<template>
  <div class="dashboard-page">
    <!-- ===================================== -->
    <!-- SUMMARY CARDS -->
    <!-- ===================================== -->

    <CRow class="mb-4">
      <CCol v-for="item in dashboardStats" :key="item.title" :xs="12" :sm="6" :xl="3" class="mb-3 mb-xl-0">
        <CCard class="dashboard-stat-card h-100">
          <CCardBody>
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <div class="text-body-secondary mb-2">
                  {{ item.title }}
                </div>

                <div class="fs-3 fw-semibold">
                  {{ Number(item.value).toLocaleString('en-IN') }}
                </div>
              </div>

              <div class="dashboard-stat-icon" :class="`bg-${item.color}-subtle text-${item.color}`">
                <CIcon :icon="item.icon" size="xxl" />
              </div>
            </div>
          </CCardBody>
        </CCard>
      </CCol>
    </CRow>

    <!-- ===================================== -->
    <!-- ORDERS CHART -->
    <!-- ===================================== -->

    <CRow class="mb-4">
      <CCol :xs="12">
        <CCard class="dashboard-card">
          <CCardHeader>
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <strong>Orders Overview</strong>

                <div class="small text-body-secondary mt-1">Monthly order statistics</div>
              </div>

              <CButton color="secondary" variant="outline" size="sm" :disabled="btnLoading" @click="refreshDashboard">
                <CSpinner v-if="btnLoading" size="sm" class="me-1" />

                <CIcon v-else :icon="cilReload" class="me-1" />

                Refresh
              </CButton>
            </div>
          </CCardHeader>

          <CCardBody>
            <div v-if="loading" class="text-center py-5">
              <CSpinner color="primary" />
            </div>

            <div v-else class="dashboard-chart">
              <CChartLine :data="chartData" :options="chartOptions" :height="350" />
            </div>
          </CCardBody>
        </CCard>
      </CCol>
    </CRow>

    <!-- ===================================== -->
    <!-- LATEST 5 ORDERS -->
    <!-- ===================================== -->

    <CRow>
      <CCol :xs="12">
        <CCard class="dashboard-card">
          <CCardHeader>
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <strong>Latest 5 Orders</strong>

                <div class="small text-body-secondary mt-1">Recently received customer orders</div>
              </div>

              <CButton color="primary" variant="outline" size="sm" @click="viewAllOrders"> View All Orders </CButton>
            </div>
          </CCardHeader>

          <CCardBody class="p-0">
            <DataTable :value="latestOrders" dataKey="id" responsiveLayout="scroll" :loading="loading" class="dashboard-table">
              <template #empty>
                <div class="text-center py-4">No orders found.</div>
              </template>

              <template #loading>
                <CSpinner />
              </template>

              <Column header="#" style="width: 65px">
                <template #body="{ index }">
                  {{ index + 1 }}
                </template>
              </Column>

              <Column header="Order Number" field="order_number" style="min-width: 190px" />

              <Column header="Customer" style="min-width: 180px">
                <template #body="{ data }">
                  <span class="fw-semibold">
                    {{ data.customer }}
                  </span>
                </template>
              </Column>

              <Column header="Order Date" style="min-width: 140px">
                <template #body="{ data }">
                  {{ data.order_date }}
                </template>
              </Column>

              <Column header="Products" style="width: 100px">
                <template #body="{ data }">
                  {{ data.details_count ?? '-' }}
                </template>
              </Column>

              <Column header="Status" style="width: 130px">
                <template #body="{ data }">
                  <Tag :value="formatStatus(data.status)" :severity="statusSeverity(data.status)" />
                </template>
              </Column>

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
    <!-- REUSABLE ORDER DETAIL MODAL -->
    <!-- ===================================== -->

    <OrderDetailModal
      v-model:visible="showOrderModal"
      :order="selectedOrder"
      @updated="handleOrderUpdated"
      @update:visible="
        (value) => {
          if (!value) handleModalClosed();
        }
      " />
  </div>
</template>

<style scoped>
.dashboard-chart {
  position: relative;
  width: 100%;
  height: 350px;
  min-height: 350px;
}

.dashboard-chart :deep(div) {
  height: 100%;
  width: 100%;
}

.dashboard-chart :deep(canvas) {
  display: block;
  width: 100% !important;
  height: 100% !important;
}

@media (max-width: 767px) {
  .dashboard-chart {
    height: 300px;
    min-height: 300px;
  }
}

/* Dashboard Cards */

.dashboard-stat-card,
.dashboard-card {
  border: 1px solid var(--cui-border-color);
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.03);
}

.dashboard-stat-icon {
  width: 52px;
  height: 52px;
  flex: 0 0 52px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Chart */

.dashboard-chart {
  position: relative;
  width: 100%;
  height: 350px;
  min-height: 350px;
}

.dashboard-chart :deep(canvas) {
  display: block;
  width: 100% !important;
  height: 100% !important;
}

/* Latest Orders Table */

.dashboard-table :deep(.p-datatable-thead > tr > th) {
  background: var(--cui-tertiary-bg);
  font-weight: 600;
  white-space: nowrap;
}

.dashboard-table :deep(.p-datatable-tbody > tr > td) {
  vertical-align: middle;
}

@media (max-width: 767px) {
  .dashboard-chart {
    height: 300px;
    min-height: 300px;
  }
}
</style>
