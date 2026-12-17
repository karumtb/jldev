<template>
  <div class="my-account-page">
    <div class="account-container">
      <!-- Page Heading -->
      <div class="account-heading">
        <div>
          <span class="heading-label">MY ACCOUNT</span>
          <h2>My Account</h2>
          <p>Manage your profile, orders and account settings.</p>
        </div>
        <div class="welcome-user">
          <div class="user-avatar">DM</div>
          <div>
            <strong>Hello, User!</strong>
            <span>Welcome back</span>
          </div>
        </div>
      </div>

      <div class="account-layout">
        <!-- Sidebar -->
        <aside class="account-sidebar">
          <div class="sidebar-user">
            <div class="profile-avatar">DM</div>
            <h4>User Name</h4>
            <p>test123@@gmail.com</p>
          </div>

          <ul class="account-menu">
            <li>
              <a href="#" :class="{ active: activeTab === 'dashboard' }" @click.prevent="activeTab = 'dashboard'">
                <i class="fa fa-th-large"></i>
                Dashboard
              </a>
            </li>

            <li>
              <a href="#" :class="{ active: activeTab === 'orders' }" @click.prevent="activeTab = 'orders'">
                <i class="fa fa-shopping-bag"></i>
                My Orders
                <span class="menu-count">3</span>
              </a>
            </li>

            <li>
              <a href="#" :class="{ active: activeTab === 'details' }" @click.prevent="activeTab = 'details'">
                <i class="fa fa-user"></i>
                Account Details
              </a>
            </li>

            <li>
              <a href="#" :class="{ active: activeTab === 'password' }" @click.prevent="activeTab = 'password'">
                <i class="fa fa-lock"></i>
                Change Password
              </a>
            </li>

            <li class="logout-menu">
              <a href="#">
                <i class="fa fa-sign-out"></i>
                Logout
              </a>
            </li>
          </ul>
        </aside>

        <!-- Main Content -->
        <main class="account-content">
          <!-- Dashboard -->
          <div v-if="activeTab === 'dashboard'">
            <Dashboard></Dashboard>
          </div>

          <!-- Orders -->
          <div v-else-if="activeTab === 'orders'">
            <Order></Order>
          </div>

          <!-- Account Details -->
          <div v-else-if="activeTab === 'details'">
            <Account></Account>
          </div>

          <!-- Password -->
          <div v-else-if="activeTab === 'password'">
            <Password></Password>
          </div>
        </main>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import Dashboard from './Dashboard.vue';
import Order from './Order.vue';
import Password from './Password.vue';
import Account from './Account.vue';
const activeTab = ref('dashboard');

const profile = ref({
  firstName: 'User',
  lastName: 'Name',
  displayName: 'User Name',
  email: 'test123@@gmail.com',
  phone: '+91 98765 43210',
});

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
