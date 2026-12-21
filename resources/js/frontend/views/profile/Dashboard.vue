<template>
  <div>
    <!-- Dashboard Heading -->
    <div class="content-heading">
      <div>
        <h3>Dashboard</h3>
        <p>Welcome to your account dashboard.</p>
      </div>
      <span class="status-badge">Active Account</span>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="dashboard-loader">
      <i class="fa fa-spinner fa-spin"></i>
      <span>Loading dashboard...</span>
    </div>

    <template v-else>
      <!-- Summary Cards -->
      <div class="stats-grid">
        <div class="stat-card">
          <div class="stat-icon orders-icon">
            <i class="fa fa-shopping-bag"></i>
          </div>
          <div>
            <span>Total Orders</span>
            <h3>{{ summary.total_orders }}</h3>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon pending-icon">
            <i class="fa fa-clock"></i>
          </div>
          <div>
            <span>Pending Orders</span>
            <h3>{{ formatCount(summary.pending_orders) }}</h3>
          </div>
        </div>

        <div class="stat-card">
          <div class="stat-icon complete-icon">
            <i class="fa fa-check-circle"></i>
          </div>
          <div>
            <span>Completed</span>
            <h3>{{ summary.completed_orders }}</h3>
          </div>
        </div>
      </div>

      <!-- Recent Orders -->
      <div class="content-card">
        <div class="card-heading">
          <div>
            <h4>Recent Orders</h4>
            <p>Check your latest purchases.</p>
          </div>

          <router-link v-if="hasMyOrdersRoute" :to="{ name: 'myOrders' }"> View All <i class="fa fa-angle-right"></i> </router-link>
        </div>

        <div class="table-responsive">
          <table class="orders-table">
            <thead>
              <tr>
                <th>Order</th>
                <th>Date</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>

            <tbody>
              <tr v-for="order in orders" :key="order.id">
                <td>#{{ order.order_number || '-' }}</td>

                <td>{{ order.date || '-' }}</td>

                <td>
                  <span class="order-status" :class="getStatusClass(order.status)">
                    {{ order.status || '-' }}
                  </span>
                </td>

                <td>
                  <router-link
                    v-if="hasOrderDetailRoute"
                    :to="{
                      name: 'orderDetail',
                      params: { id: order.order_number },
                    }"
                    class="view-btn">
                    View
                  </router-link>

                  <span v-else>-</span>
                </td>
              </tr>

              <!-- Empty State -->
              <tr v-if="orders.length === 0">
                <td colspan="4" class="text-center">No recent orders found.</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- Error Message -->
    <div v-if="errorMessage" class="dashboard-error">
      {{ errorMessage }}
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import api from '@/services/axios';

const router = useRouter();

// Loading
const loading = ref(false);

// Error
const errorMessage = ref('');

// Dashboard Summary
const summary = ref({
  total_orders: 0,
  pending_orders: 0,
  completed_orders: 0,
});

// Recent Orders
const orders = ref([]);

// Check whether named routes exist
const hasMyOrdersRoute = computed(() => {
  return router.hasRoute('myOrders');
});

const hasOrderDetailRoute = computed(() => {
  return router.hasRoute('orderDetail');
});

// Format count
const formatCount = (value) => {
  return String(Number(value) || 0).padStart(2, '0');
};

// Get status class
const getStatusClass = (status) => {
  return String(status || '')
    .toLowerCase()
    .trim()
    .replace(/\s+/g, '-');
};

// Fetch Dashboard Data
const fetchDashboard = async () => {
  loading.value = true;
  errorMessage.value = '';

  try {
    const response = await api.post('/customer/dashboard', {});

    if (response.data?.status) {
      const dashboardData = response.data.data || {};
      const summaryData = dashboardData.summary || {};

      summary.value = {
        total_orders: Number(summaryData.total_orders) || 0,
        pending_orders: Number(summaryData.pending_orders) || 0,
        completed_orders: Number(summaryData.completed_orders) || 0,
      };
      const totalOrders = summary.pending_orders ?? summary.pending_orders ?? summary.pending_orders ?? 0;

      // Dispatch total order count to parent
      window.dispatchEvent(
        new CustomEvent('customer-orders-count', {
          detail: {
            total: Number(totalOrders),
          },
        })
      );

      orders.value = Array.isArray(dashboardData.recent_orders) ? dashboardData.recent_orders : [];
    } else {
      summary.value = {
        total_orders: 0,
        pending_orders: 0,
        completed_orders: 0,
      };

      orders.value = [];

      errorMessage.value = response.data?.message || 'Unable to load dashboard data.';
    }
  } catch (error) {
    console.error('Dashboard API Error:', error);

    errorMessage.value = error.response?.data?.message || 'Something went wrong while loading dashboard.';
  } finally {
    loading.value = false;
  }
};

// Mounted
onMounted(() => {
  fetchDashboard();
});
</script>
