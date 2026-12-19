<template>
  <div>
    <div class="content-heading">
      <div>
        <h3>My Orders</h3>
        <p>View and manage your recent orders.</p>
      </div>
    </div>

    <div class="content-card">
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
            <!-- Loading -->
            <tr v-if="loading">
              <td colspan="4" class="text-center">
                <i class="fa fa-spinner fa-spin"></i>
                Loading orders...
              </td>
            </tr>

            <!-- Orders -->
            <tr v-for="order in orders" :key="order.id">
              <td>#{{ order.order_number }}</td>

              <td>{{ order.date }}</td>

              <td>
                <span class="order-status" :class="order.statusClass">
                  {{ order.status }}
                </span>
              </td>

              <td>
                <router-link
                  :to="{
                    name: 'orderDetail',
                    params: { id: order.order_number },
                  }"
                  class="view-btn">
                  View
                </router-link>
              </td>
            </tr>

            <!-- Empty -->
            <tr v-if="!loading && orders.length === 0">
              <td colspan="4" class="text-center">No orders found.</td>
            </tr>

            <!-- Error -->
            <tr v-if="!loading && errorMessage">
              <td colspan="4" class="text-center text-danger">
                {{ errorMessage }}
                <button type="button" class="view-btn ms-2" @click="fetchOrders">Retry</button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '@/services/axios';

// Loading
const loading = ref(false);

// Orders
const orders = ref([]);

// Error
const errorMessage = ref('');
//console.log("HIII");
// Fetch Customer Orders
const fetchOrders = async () => {
  loading.value = true;
  errorMessage.value = '';

  try {
    const response = await api.post('/customer/orders', {});

    if (response.data.status) {
      orders.value = (response.data.data.orders || []).map((order) => ({
        ...order,
        statusClass: String(order.status_class || order.status || '')
          .toLowerCase()
          .replace(/\s+/g, '-'),
      }));
    } else {
      errorMessage.value = response.data.message || 'Unable to fetch orders.';
    }
  } catch (error) {
    console.error('Customer Orders API Error:', error);

    errorMessage.value = error.response?.data?.message || 'Something went wrong while fetching orders.';
  } finally {
    loading.value = false;
  }
};

// Mounted
onMounted(() => {
  fetchOrders();
});
</script>
