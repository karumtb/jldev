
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
                            <a href="#" :class="{ active: activeTab === 'dashboard' }"
                               @click.prevent="activeTab = 'dashboard'">
                                <i class="fa fa-th-large"></i>
                                Dashboard
                            </a>
                        </li>

                        <li>
                            <a href="#" :class="{ active: activeTab === 'orders' }"
                               @click.prevent="activeTab = 'orders'">
                                <i class="fa fa-shopping-bag"></i>
                                My Orders
                                <span class="menu-count">3</span>
                            </a>
                        </li>

                        <li>
                            <a href="#" :class="{ active: activeTab === 'downloads' }"
                               @click.prevent="activeTab = 'downloads'">
                                <i class="fa fa-download"></i>
                                Downloads
                            </a>
                        </li>

                        <li>
                            <a href="#" :class="{ active: activeTab === 'addresses' }"
                               @click.prevent="activeTab = 'addresses'">
                                <i class="fa fa-map-marker"></i>
                                My Addresses
                            </a>
                        </li>

                        <li>
                            <a href="#" :class="{ active: activeTab === 'details' }"
                               @click.prevent="activeTab = 'details'">
                                <i class="fa fa-user"></i>
                                Account Details
                            </a>
                        </li>

                        <li>
                            <a href="#" :class="{ active: activeTab === 'password' }"
                               @click.prevent="activeTab = 'password'">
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
                                <a href="#" @click.prevent="activeTab = 'orders'">
                                    View All <i class="fa fa-angle-right"></i>
                                </a>
                            </div>

                            <div class="table-responsive">
                                <table class="orders-table">
                                    <thead>
                                        <tr>
                                            <th>Order</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Total</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="order in orders.slice(0, 3)"
                                            :key="order.id">
                                            <td>#{{ order.id }}</td>
                                            <td>{{ order.date }}</td>
                                            <td>
                                                <span class="order-status"
                                                      :class="order.statusClass">
                                                    {{ order.status }}
                                                </span>
                                            </td>
                                            <td>{{ order.total }}</td>
                                            <td>
                                               <router-link
                                                    :to="{ name: 'frontend-order-details', params: { id: order.id } }"
                                                    class="view-btn">
                                                    View
                                                </router-link>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Address Preview -->
                        <div class="address-grid">
                            <div class="content-card address-card">
                                <div class="card-heading">
                                    <h4>Billing Address</h4>
                                    <a href="#" @click.prevent="activeTab = 'addresses'">
                                        Edit
                                    </a>
                                </div>
                                <h5>User Name</h5>
                                <p>123 Main Street</p>
                                <p>Kolkata, West Bengal - 700001</p>
                                <p>India</p>
                                <p>Phone: +91 98765 43210</p>
                            </div>

                            <div class="content-card address-card">
                                <div class="card-heading">
                                    <h4>Shipping Address</h4>
                                    <a href="#" @click.prevent="activeTab = 'addresses'">
                                        Edit
                                    </a>
                                </div>
                                <h5>User Name</h5>
                                <p>123 Main Street</p>
                                <p>Kolkata, West Bengal - 700001</p>
                                <p>India</p>
                                <p>Phone: +91 98765 43210</p>
                            </div>
                        </div>
                    </div>

                    <!-- Orders -->
                    <div v-else-if="activeTab === 'orders'">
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
                                            <th>Total</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="order in orders" :key="order.id">
                                            <td>#{{ order.id }}</td>
                                            <td>{{ order.date }}</td>
                                            <td>
                                                <span class="order-status"
                                                      :class="order.statusClass">
                                                    {{ order.status }}
                                                </span>
                                            </td>
                                            <td>{{ order.total }}</td>
                                            <td>
                                                <router-link
                                                    :to="{ name: 'frontend-order-details', params: { id: order.id } }"
                                                    class="view-btn">
                                                    View
                                                </router-link>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Downloads -->
                    <div v-else-if="activeTab === 'downloads'">
                        <div class="content-heading">
                            <div>
                                <h3>My Downloads</h3>
                                <p>Access your purchased downloadable products.</p>
                            </div>
                        </div>
                        <div class="content-card empty-state">
                            <i class="fa fa-download"></i>
                            <h4>No downloads available</h4>
                            <p>Your purchased downloads will appear here.</p>
                        </div>
                    </div>

                    <!-- Addresses -->
                    <div v-else-if="activeTab === 'addresses'">
                        <div class="content-heading">
                            <div>
                                <h3>My Addresses</h3>
                                <p>Manage your billing and shipping addresses.</p>
                            </div>
                        </div>

                        <div class="address-grid">
                            <div class="content-card address-card">
                                <div class="card-heading">
                                    <h4>Billing Address</h4>
                                    <button class="edit-btn">Edit Address</button>
                                </div>
                                <h5>User Name</h5>
                                <p>123 Main Street</p>
                                <p>Kolkata, West Bengal - 700001</p>
                                <p>India</p>
                                <p>Phone: +91 98765 43210</p>
                            </div>

                            <div class="content-card address-card">
                                <div class="card-heading">
                                    <h4>Shipping Address</h4>
                                    <button class="edit-btn">Edit Address</button>
                                </div>
                                <h5>User Name</h5>
                                <p>123 Main Street</p>
                                <p>Kolkata, West Bengal - 700001</p>
                                <p>India</p>
                                <p>Phone: +91 98765 43210</p>
                            </div>
                        </div>
                    </div>

                    <!-- Account Details -->
                    <div v-else-if="activeTab === 'details'">
                        <div class="content-heading">
                            <div>
                                <h3>Account Details</h3>
                                <p>Update your personal information.</p>
                            </div>
                        </div>

                        <div class="content-card">
                            <form @submit.prevent="saveProfile">
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label>First Name</label>
                                        <input type="text" v-model="profile.firstName">
                                    </div>

                                    <div class="form-group">
                                        <label>Last Name</label>
                                        <input type="text" v-model="profile.lastName">
                                    </div>

                                    <div class="form-group full-width">
                                        <label>Display Name</label>
                                        <input type="text" v-model="profile.displayName">
                                    </div>

                                    <div class="form-group full-width">
                                        <label>Email Address</label>
                                        <input type="email" v-model="profile.email">
                                    </div>

                                    <div class="form-group full-width">
                                        <label>Phone Number</label>
                                        <input type="tel" v-model="profile.phone">
                                    </div>
                                </div>

                                <button type="submit" class="primary-btn">
                                    Save Changes
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Password -->
                    <div v-else-if="activeTab === 'password'">
                        <div class="content-heading">
                            <div>
                                <h3>Change Password</h3>
                                <p>Keep your account secure with a strong password.</p>
                            </div>
                        </div>

                        <div class="content-card">
                            <form @submit.prevent="savePassword">
                                <div class="form-group">
                                    <label>Current Password</label>
                                    <input type="password" placeholder="Enter current password">
                                </div>

                                <div class="form-group">
                                    <label>New Password</label>
                                    <input type="password" placeholder="Enter new password">
                                </div>

                                <div class="form-group">
                                    <label>Confirm New Password</label>
                                    <input type="password" placeholder="Confirm new password">
                                </div>

                                <button type="submit" class="primary-btn">
                                    Update Password
                                </button>
                            </form>
                        </div>
                    </div>

                </main>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref } from 'vue'

const activeTab = ref('dashboard')

const profile = ref({
    firstName: 'User',
    lastName: 'Name',
    displayName: 'User Name',
    email: 'test123@@gmail.com',
    phone: '+91 98765 43210'
})

const orders = ref([
    {
        id: '10245',
        date: '12 Dec 2026',
        status: 'Completed',
        statusClass: 'completed',
        total: '₹2,500.00'
    },
    {
        id: '10244',
        date: '08 Dec 2026',
        status: 'Processing',
        statusClass: 'processing',
        total: '₹1,850.00'
    },
    {
        id: '10243',
        date: '02 Dec 2026',
        status: 'Pending',
        statusClass: 'pending',
        total: '₹950.00'
    },
    {
        id: '10242',
        date: '25 Nov 2026',
        status: 'Completed',
        statusClass: 'completed',
        total: '₹3,200.00'
    }
])

const saveProfile = () => {
    alert('Profile details saved (demo only).')
}

const savePassword = () => {
    alert('Password update (demo only).')
}
</script>

<style scoped>
    .my-account-page {
        background: #f6f7fb;
        padding: 50px 20px;
        min-height: 100vh;
        color: #252b36; 
    }

    .account-container {
        max-width: 1250px;
        margin: 0 auto;
    }

    .account-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
    }

    .heading-label {
        color: #ed713b;
        font-size: 12px;
        font-weight: 700;
        letter-spacing: 1.5px;
    }

    .account-heading h2 {
        font-size: 30px;
        font-weight: 700;
        margin: 8px 0;
    }

    .account-heading p,
    .content-heading p {
        color: #9299a5;
        margin: 0;
        font-size: 14px;
    }

    .welcome-user {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .welcome-user strong,
    .welcome-user span {
        display: block;
    }

    .welcome-user span {
        color: #9299a5;
        font-size: 12px;
        margin-top: 4px;
    }

    .user-avatar,
    .profile-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: #fff0e9;
        color: #ed713b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
    }

    .account-layout {
        display: grid;
        grid-template-columns: 270px 1fr;
        gap: 25px;
        align-items: start;
    }

    .account-sidebar,
    .content-card {
        background: #fff;
        border-radius: 12px;
        border: 1px solid #eceef3;
    }

    .account-sidebar {
        overflow: hidden;
    }

    .sidebar-user {
        padding: 30px 20px;
        text-align: center;
        border-bottom: 1px solid #eceef3;
    }

    .profile-avatar {
        width: 75px;
        height: 75px;
        font-size: 22px;
        margin: 0 auto 12px;
    }

    .sidebar-user h4 {
        font-size: 17px;
        margin: 0 0 6px;
    }

    .sidebar-user p {
        font-size: 12px;
        color: #9299a5;
        margin: 0;
    }

    .account-menu {
        padding: 15px;
        margin: 0;
        list-style: none;
    }

    .account-menu li {
        margin-bottom: 5px;
    }

    .account-menu a {
        display: flex;
        align-items: center;
        gap: 13px;
        padding: 13px 15px;
        color: #626b79;
        font-size: 14px;
        text-decoration: none;
        border-radius: 7px;
        transition: .2s;
    }

    .account-menu a i {
        width: 18px;
        font-size: 16px;
    }

    .account-menu a:hover,
    .account-menu a.active {
        background: #fff0e9;
        color: #ed713b;
    }

    .menu-count {
        margin-left: auto;
        font-size: 11px;
        background: #f1f2f5;
        padding: 3px 8px;
        border-radius: 20px;
    }

    .logout-menu {
        border-top: 1px solid #eceef3;
        padding-top: 12px;
        margin-top: 12px;
    }

    .logout-menu a {
        color: #e04c4c;
    }

    .account-content {
        min-width: 0;
        padding:20px;
    }

    .content-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 22px;
    }

    .content-heading h3 {
        font-size: 23px;
        margin: 0 0 7px;
        font-weight: 700;
    }

    .status-badge {
        background: #e8f8ef;
        color: #269b5b;
        font-size: 12px;
        padding: 7px 13px;
        border-radius: 30px;
    }

    .stats-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 15px;
        margin-bottom: 25px;
    }

    .stat-card {
        background: #fff;
        border: 1px solid #eceef3;
        border-radius: 12px;
        padding: 22px 18px;
        display: flex;
        align-items: center;
        gap: 15px;
    }

    .stat-icon {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 19px;
    }

    .orders-icon {
        background: #fff0e9;
        color: #ed713b;
    }

    .pending-icon {
        background: #fff6df;
        color: #e4a329;
    }

    .complete-icon {
        background: #e5f8ee;
        color: #269b5b;
    }

    .stat-card span {
        color: #9299a5;
        font-size: 12px;
    }

    .stat-card h3 {
        font-size: 23px;
        margin: 5px 0 0;
    }

    .content-card {
        padding: 25px;
        margin-bottom: 22px;
    }

    .card-heading {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        gap: 10px;
    }

    .card-heading h4 {
        font-size: 17px;
        margin: 0;
    }

    .card-heading p {
        color: #9299a5;
        font-size: 12px;
        margin: 5px 0 0;
    }

    .card-heading a,
    .edit-btn {
        color: #ed713b;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        border: none;
        background: transparent;
        cursor: pointer;
    }

    .table-responsive {
        width: 100%;
        overflow-x: auto;
    }

    .orders-table {
        width: 100%;
        border-collapse: collapse;
        min-width: 550px;
    }

    .orders-table th {
        text-align: left;
        background: #f8f9fb;
        color: #8d95a2;
        font-size: 12px;
        font-weight: 600;
        padding: 14px 12px;
    }

    .orders-table td {
        padding: 16px 12px;
        border-bottom: 1px solid #eff0f4;
        font-size: 13px;
        color: #505967;
    }

    .orders-table tr:last-child td {
        border-bottom: none;
    }

    .order-status {
        display: inline-block;
        padding: 5px 10px;
        font-size: 11px;
        border-radius: 20px;
    }

    .completed {
        color: #23985a;
        background: #e5f8ee;
    }

    .processing {
        color: #2677d4;
        background: #e9f2ff;
    }

    .pending {
        color: #c38b20;
        background: #fff6df;
    }

    .view-btn {
        background: #fff0e9;
        border: none;
        color: #ed713b;
        padding: 7px 13px;
        border-radius: 5px;
        font-size: 12px;
        cursor: pointer;
    }

    .address-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 18px;
    }

    .address-card h5 {
        font-size: 15px;
        margin: 0 0 12px;
    }

    .address-card p {
        color: #747d8a;
        font-size: 13px;
        margin: 7px 0;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    .form-group {
        margin-bottom: 20px;
    }

    .form-group label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 9px;
    }

    .form-group input {
        width: 100%;
        height: 46px;
        border: 1px solid #e3e6ed;
        border-radius: 6px;
        padding: 0 14px;
        font-size: 14px;
        outline: none;
        box-sizing: border-box;
    }

    .form-group input:focus {
        border-color: #ed713b;
    }

    .full-width {
        grid-column: 1 / -1;
    }

    .primary-btn {
        background: #ed713b;
        color: #fff;
        border: none;
        padding: 13px 25px;
        border-radius: 6px;
        font-weight: 600;
        cursor: pointer;
        transition: .2s;
    }

    .primary-btn:hover {
        background: #d95d29;
    }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
    }

    .empty-state i {
        font-size: 35px;
        color: #ed713b;
    }

    .empty-state h4 {
        margin-bottom: 8px;
    }

    .empty-state p {
        color: #9299a5;
        font-size: 13px;
    }

    /* Responsive */
    @media (max-width: 991px) {
        .account-layout {
            grid-template-columns: 220px 1fr;
            gap: 15px;
        }

        .stats-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 767px) {
        .my-account-page {
            padding: 30px 15px;
        }

        .account-heading {
            align-items: flex-start;
        }

        .welcome-user {
            display: none;
        }

        .account-layout {
            grid-template-columns: 1fr;
        }

        .account-menu {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 5px;
        }

        .account-menu a {
            padding: 12px 8px;
            font-size: 12px;
            gap: 7px;
        }

        .logout-menu {
            margin-top: 0;
            padding-top: 0;
            border-top: none;
        }

        .address-grid {
            grid-template-columns: 1fr;
        }

        .form-grid {
            grid-template-columns: 1fr;
            gap: 0;
        }

        .full-width {
            grid-column: auto;
        }

        .content-card {
            padding: 18px;
        }
    }
</style>
