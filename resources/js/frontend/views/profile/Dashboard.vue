<template>
  <div class="content-heading">
    <div>
      <h3>Dashboard</h3>
      <p>Welcome to your account dashboard.</p>
    </div>
    <span class="status-badge">Active Account</span>
  </div>

  <div class="stats-grid">
    <div class="stat-card">
      <div class="stat-icon orders-icon">
        <i class="fa fa-shopping-bag"></i>
      </div>
      <div>
        <span>Total Orders</span>
        <h3>12</h3>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-icon pending-icon">
        <i class="fa fa-clock"></i>
      </div>
      <div>
        <span>Pending Orders</span>
        <h3>02</h3>
      </div>
    </div>

    <div class="stat-card">
      <div class="stat-icon complete-icon">
        <i class="fa fa-check-circle"></i>
      </div>
      <div>
        <span>Completed</span>
        <h3>10</h3>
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
      <a href="#"> View All <i class="fa fa-angle-right"></i> </a>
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
          <tr v-for="order in orders.slice(0, 3)" :key="order.id">
            <td>#{{ order.id }}</td>
            <td>{{ order.date }}</td>
            <td>
              <span class="order-status" :class="order.statusClass">
                {{ order.status }}
              </span>
            </td>

            <td>
              <router-link :to="{ name: 'orderDetail', params: { id: order.id } }" class="view-btn"> View </router-link>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>
<script setup>
import { ref } from 'vue';

const orders = ref([
  {
    id: '10245',
    date: '12 Dec 2026',
    status: 'Completed',
    statusClass: 'completed',
    total: '₹2,500.00',
  },
  {
    id: '10244',
    date: '08 Dec 2026',
    status: 'Processing',
    statusClass: 'processing',
    total: '₹1,850.00',
  },
  {
    id: '10243',
    date: '02 Dec 2026',
    status: 'Pending',
    statusClass: 'pending',
    total: '₹950.00',
  },
  {
    id: '10242',
    date: '25 Nov 2026',
    status: 'Completed',
    statusClass: 'completed',
    total: '₹3,200.00',
  },
]);

const saveProfile = () => {
  alert('Profile details saved (demo only).');
};

const savePassword = () => {
  alert('Password update (demo only).');
};
</script>
