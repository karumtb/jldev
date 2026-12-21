<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';

import Dashboard from './Dashboard.vue';
import Order from './Order.vue';
import Password from './Password.vue';
import Account from './Account.vue';

const activeTab = ref('dashboard');

// --------------------------------------------------
// USER STATE
// --------------------------------------------------

const user = ref({
  id: null,
  name: '',
  company_name: null,
  phone_number: '',
  email: '',
});

// Normalize user data while preserving other properties
const normalizeUser = (data) => {
  if (!data || typeof data !== 'object' || Array.isArray(data)) {
    return {
      id: null,
      name: '',
      company_name: null,
      phone_number: '',
      email: '',
    };
  }

  return {
    ...data,
    id: data.id ?? null,
    name: data.name ?? '',
    company_name: data.company_name ?? null,
    phone_number: data.phone_number ?? '',
    email: data.email ?? '',
  };
};

// --------------------------------------------------
// USER INITIALS
// --------------------------------------------------

const userInitials = computed(() => {
  const name = user.value.name;

  if (typeof name !== 'string' || !name.trim()) {
    return 'U';
  }

  return name
    .trim()
    .split(/\s+/)
    .map((part) => part.charAt(0))
    .slice(0, 2)
    .join('')
    .toUpperCase();
});

// --------------------------------------------------
// LOAD USER
// --------------------------------------------------

const getUser = () => {
  try {
    const storedUser = localStorage.getItem('auth_user');

    if (!storedUser) return;

    const parsedUser = JSON.parse(storedUser);

    // Supports direct object and nested user object
    const userData = parsedUser?.user ?? parsedUser;

    user.value = normalizeUser(userData);
  } catch (error) {
    console.error('Unable to read user:', error);
  }
};

// --------------------------------------------------
// UPDATE USER AFTER PROFILE SAVE
// --------------------------------------------------

const updateUser = (updatedUser) => {
  if (!updatedUser || typeof updatedUser !== 'object') {
    return;
  }

  // Update reactive state immediately
  user.value = normalizeUser({
    ...user.value,
    ...updatedUser,
  });

  // Update localStorage
  localStorage.setItem('auth_user', JSON.stringify(user.value));
};

// --------------------------------------------------
// CROSS-COMPONENT / STORAGE SYNC
// --------------------------------------------------

const handleStorageChange = (event) => {
  if (event.key === 'auth_user') {
    getUser();
  }
};

onMounted(() => {
  getUser();

  window.addEventListener('storage', handleStorageChange);
});

onBeforeUnmount(() => {
  window.removeEventListener('storage', handleStorageChange);
  window.removeEventListener('customer-orders-count', handleOrderCount);
});
// --------------------------------------------------
// TOTAL ORDER COUNT
// --------------------------------------------------

const handleOrderCount = (event) => {
  user.value.total_pending_order = event.detail.total;
};

// Register listener immediately
window.addEventListener('customer-orders-count', handleOrderCount);
// --------------------------------------------------
// LOGOUT
// --------------------------------------------------

const logout = () => {
  window.dispatchEvent(new Event('auth-logout'));
};
</script>

<template>
  <div class="my-account-page">
    <div class="account-container">
      <!-- PAGE HEADING -->
      <div class="account-heading">
        <div>
          <span class="heading-label">MY ACCOUNT</span>

          <h2>My Account</h2>

          <p>Manage your profile, orders and account settings.</p>
        </div>

        <div class="welcome-user">
          <div class="user-avatar">
            {{ userInitials }}
          </div>

          <div>
            <strong>Hello, {{ user.name || 'User' }}!</strong>
            <span>Welcome back</span>
          </div>
        </div>
      </div>

      <div class="account-layout">
        <!-- SIDEBAR -->
        <aside class="account-sidebar">
          <div class="sidebar-user">
            <div class="profile-avatar">
              {{ userInitials }}
            </div>

            <h4>{{ user.name || 'User Name' }}</h4>

            <p>{{ user.email || '-' }}</p>
          </div>

          <ul class="account-menu">
            <!-- DASHBOARD -->
            <li>
              <a href="#" :class="{ active: activeTab === 'dashboard' }" @click.prevent="activeTab = 'dashboard'">
                <i class="fa fa-th-large"></i>
                Dashboard
              </a>
            </li>

            <!-- ORDERS -->
            <li>
              <a href="#" :class="{ active: activeTab === 'orders' }" @click.prevent="activeTab = 'orders'">
                <i class="fa fa-shopping-bag"></i>
                My Orders
                <span class="menu-count">{{ user?.total_pending_order }}</span>
              </a>
            </li>

            <!-- ACCOUNT DETAILS -->
            <li>
              <a href="#" :class="{ active: activeTab === 'details' }" @click.prevent="activeTab = 'details'">
                <i class="fa fa-user"></i>
                Account Details
              </a>
            </li>

            <!-- CHANGE PASSWORD -->
            <li>
              <a href="#" :class="{ active: activeTab === 'password' }" @click.prevent="activeTab = 'password'">
                <i class="fa fa-lock"></i>
                Change Password
              </a>
            </li>

            <!-- LOGOUT -->
            <li class="logout-menu">
              <a href="#" @click.prevent="logout">
                <i class="fa fa-sign-out"></i>
                Logout
              </a>
            </li>
          </ul>
        </aside>

        <!-- MAIN CONTENT -->
        <main class="account-content">
          <Dashboard v-if="activeTab === 'dashboard'" />

          <Order v-else-if="activeTab === 'orders'" />

          <Account v-else-if="activeTab === 'details'" :user="user" @update-user="updateUser" />

          <Password v-else-if="activeTab === 'password'" />
        </main>
      </div>
    </div>
  </div>
</template>
