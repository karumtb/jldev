
<template>
    <div class="order-details-page">
        <div class="order-container">

            <!-- Breadcrumb -->
            <div class="breadcrumb">
                <router-link to="/">Home</router-link>
                <i class="fa fa-angle-right"></i>
                <router-link :to="{ name: 'frontend-profile' }">My Account</router-link>
                <i class="fa fa-angle-right"></i>
                <span>Order Details</span>
            </div>

            <!-- Header -->
            <div class="order-header">
                <div>
                    <span class="heading-label">MY ACCOUNT</span>
                    <h2>Order Details</h2>
                    <p>Review your order information and track your purchase.</p>
                </div>

                <router-link
                    :to="{ name: 'frontend-profile' }"
                    class="back-btn">
                    <i class="fa fa-arrow-left"></i> Back to Orders
                </router-link>
            </div>

            <!-- Order Info -->
            <div class="order-info-card">
                <div class="order-info-item">
                    <span>Order Number</span>
                    <h4>#{{ order.id }}</h4>
                </div>

                <div class="order-info-item">
                    <span>Order Date</span>
                    <h4>{{ order.date }}</h4>
                </div>

                <div class="order-info-item">
                    <span>Payment Method</span>
                    <h4>{{ order.paymentMethod }}</h4>
                </div>

                <div class="order-info-item">
                    <span>Order Status</span>
                    <span class="status-badge">{{ order.status }}</span>
                </div>
            </div>

            <!-- Order Tracking -->
            <div class="order-card">
                <div class="section-heading">
                    <h3>Order Tracking</h3>
                    <span>Order #{{ order.id }}</span>
                </div>

                <div class="tracking-progress">
                    <div
                        v-for="(step, index) in trackingSteps"
                        :key="step.title"
                        class="tracking-step"
                        :class="{ completed: index <= currentStep }">

                        <div class="tracking-icon">
                            <i :class="step.icon"></i>
                        </div>

                        <div class="tracking-info">
                            <h5>{{ step.title }}</h5>
                            <p>{{ step.description }}</p>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Products -->
            <div class="order-card">
                <div class="section-heading">
                    <h3>Ordered Products</h3>
                    <span>{{ order.products.length }} Items</span>
                </div>

                <div class="product-table-wrapper">
                    <table class="product-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Price</th>
                                <th>Quantity</th>
                                <th class="text-right">Total</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-for="product in order.products"
                                :key="product.id">

                                <td>
                                    <div class="product-info">
                                        <img :src="product.image"
                                             :alt="product.name">
                                        <div>
                                            <h5>{{ product.name }}</h5>
                                            <span>{{ product.variant }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td>{{ currency(product.price) }}</td>

                                <td>{{ product.quantity }}</td>

                                <td class="text-right">
                                    <strong>
                                        {{ currency(product.price * product.quantity) }}
                                    </strong>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Order Summary -->
                <div class="order-summary">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <strong>{{ currency(subtotal) }}</strong>
                    </div>

                    <div class="summary-row">
                        <span>Shipping</span>
                        <strong>{{ currency(order.shipping) }}</strong>
                    </div>

                    <div class="summary-row">
                        <span>Tax (GST)</span>
                        <strong>{{ currency(order.tax) }}</strong>
                    </div>

                    <div class="summary-row discount">
                        <span>Discount</span>
                        <strong>-{{ currency(order.discount) }}</strong>
                    </div>

                    <div class="summary-row grand-total">
                        <span>Grand Total</span>
                        <strong>{{ currency(total) }}</strong>
                    </div>
                </div>
            </div>

            <!-- Address Details -->
            <div class="address-grid">

                <!-- Billing -->
                <div class="order-card">
                    <div class="section-heading">
                        <h3>
                            <i class="fa fa-file-text"></i>
                            Billing Address
                        </h3>
                    </div>

                    <div class="address-content">
                        <h4>{{ order.billing.name }}</h4>
                        <p>{{ order.billing.address }}</p>
                        <p>{{ order.billing.city }}, {{ order.billing.state }}</p>
                        <p>{{ order.billing.country }} - {{ order.billing.zip }}</p>

                        <div class="address-contact">
                            <p><i class="fa fa-phone"></i> {{ order.billing.phone }}</p>
                            <p><i class="fa fa-envelope"></i> {{ order.billing.email }}</p>
                        </div>
                    </div>
                </div>

                <!-- Shipping -->
                <div class="order-card">
                    <div class="section-heading">
                        <h3>
                            <i class="fa fa-truck"></i>
                            Shipping Address
                        </h3>
                    </div>

                    <div class="address-content">
                        <h4>{{ order.shippingAddress.name }}</h4>
                        <p>{{ order.shippingAddress.address }}</p>
                        <p>{{ order.shippingAddress.city }}, {{ order.shippingAddress.state }}</p>
                        <p>{{ order.shippingAddress.country }} - {{ order.shippingAddress.zip }}</p>

                        <div class="address-contact">
                            <p>
                                <i class="fa fa-phone"></i>
                                {{ order.shippingAddress.phone }}
                            </p>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Payment Information -->
            <div class="order-card payment-card">
                <div class="section-heading">
                    <h3>Payment Information</h3>
                </div>

                <div class="payment-info">
                    <div>
                        <span>Payment Method</span>
                        <strong>{{ order.paymentMethod }}</strong>
                    </div>

                    <div>
                        <span>Payment Status</span>
                        <strong class="paid-status">
                            <i class="fa fa-check-circle"></i>
                            {{ order.paymentStatus }}
                        </strong>
                    </div>

                    <div>
                        <span>Transaction ID</span>
                        <strong>{{ order.transactionId }}</strong>
                    </div>
                </div>
            </div>

            <!-- Footer Action -->
            <div class="order-footer">
                <router-link
                    :to="{ name: 'frontend-profile' }"
                    class="back-btn">
                    <i class="fa fa-arrow-left"></i>
                    Back to My Orders
                </router-link>

                <!-- <button class="print-btn" @click="printOrder">
                    <i class="fa fa-print"></i>
                    Print Order
                </button> -->
            </div>

        </div>
    </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

const route = useRoute()

const order = {
    id: route.params.id || '10245',
    date: '12 December 2026',
    status: 'Delivered',
    paymentMethod: 'Cash on Delivery',
    paymentStatus: 'Paid',
    transactionId: 'TXN20261212001',

    shipping: 100,
    tax: 250,
    discount: 150,

    products: [
        {
            id: 1,
            name: 'Premium Cotton T-Shirt',
            variant: 'Size: L | Color: Black',
            image: 'https://placehold.co/100x100/f3f3f3/333?text=T-Shirt',
            price: 1200,
            quantity: 1
        },
        {
            id: 2,
            name: 'Casual Sneakers',
            variant: 'Size: 9 | Color: White',
            image: 'https://placehold.co/100x100/f3f3f3/333?text=Shoes',
            price: 2500,
            quantity: 1
        }
    ],

    billing: {
        name: 'Dipu Mondal',
        address: '123 Main Street',
        city: 'Kolkata',
        state: 'West Bengal',
        country: 'India',
        zip: '700001',
        phone: '+91 52524 00111',
        email: 'test123@gmail.com'
    },

    shippingAddress: {
        name: 'Test User',
        address: '123 Main Street',
        city: 'Kolkata',
        state: 'West Bengal',
        country: 'India',
        zip: '700001',
        phone: '+91 33636 21214'
    }
}

const subtotal = computed(() => {
    return order.products.reduce(
        (sum, product) => sum + product.price * product.quantity,
        0
    )
})

const total = computed(() => {
    return subtotal.value + order.shipping + order.tax - order.discount
})

const currency = (amount) => {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR'
    }).format(amount)
}

const trackingSteps = [
    {
        title: 'Order Placed',
        description: 'Your order has been received.',
        icon: 'fa fa-shopping-cart'
    },
    {
        title: 'Processing',
        description: 'Your order is being prepared.',
        icon: 'fa fa-cog'
    },
    {
        title: 'Shipped',
        description: 'Your package is on the way.',
        icon: 'fa fa-truck'
    },
    {
        title: 'Delivered',
        description: 'Your order has been delivered.',
        icon: 'fa fa-check'
    }
]

const currentStep = 3

const printOrder = () => {
    window.print()
}
</script>

<style scoped>
.order-details-page {
    background: #f6f7fb;
    min-height: 100vh;
    padding: 40px 20px; 
    color: #252b36;
}

.order-container {
    max-width: 1200px;
    margin: auto;
}

/* Breadcrumb */
.breadcrumb {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 25px;
    font-size: 13px;
    color: #9299a5;
}

.breadcrumb a {
    color: #ed713b;
    text-decoration: none;
}

/* Header */
.order-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.heading-label {
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1.5px;
    color: #ed713b;
}

.order-header h2 {
    font-size: 30px;
    margin: 8px 0;
    font-weight: 700;
}

.order-header p {
    font-size: 14px;
    color: #9299a5;
    margin: 0;
}

.back-btn,
.print-btn {
    display: inline-flex;
    align-items: center;
    gap: 9px;
    padding: 12px 18px;
    border: 1px solid #e4e7ed;
    border-radius: 6px;
    background: #fff;
    color: #4e5968;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}

/* Order Info */
.order-info-card {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    background: #fff;
    border: 1px solid #eceef3;
    border-radius: 12px;
    margin-bottom: 22px;
    padding: 25px;
}

.order-info-item {
    padding: 5px 20px;
    border-right: 1px solid #eceef3;
}

.order-info-item:first-child {
    padding-left: 0;
}

.order-info-item:last-child {
    border-right: 0;
}

.order-info-item > span:first-child {
    font-size: 12px;
    color: #9299a5;
    display: block;
}

.order-info-item h4 {
    font-size: 15px;
    margin: 10px 0 0;
}

.status-badge {
    display: inline-block;
    background: #e5f8ee;
    color: #23985a;
    border-radius: 20px;
    padding: 6px 13px;
    font-size: 12px;
    margin-top: 8px;
}

/* Common Card */
.order-card {
    background: #fff;
    border: 1px solid #eceef3;
    border-radius: 12px;
    padding: 25px;
    margin-bottom: 22px;
}

.section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.section-heading h3 {
    font-size: 18px;
    font-weight: 700;
    margin: 0;
}

.section-heading h3 i {
    color: #ed713b;
    margin-right: 7px;
}

.section-heading > span {
    color: #9299a5;
    font-size: 12px;
}

/* Tracking */
.tracking-progress {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    position: relative;
}

.tracking-step {
    text-align: center;
    position: relative;
}

.tracking-step:not(:last-child)::after {
    content: "";
    position: absolute;
    top: 22px;
    left: 60%;
    width: 80%;
    height: 3px;
    background: #e8ebf0;
}

.tracking-step.completed:not(:last-child)::after {
    background: #ed713b;
}

.tracking-icon {
    position: relative;
    z-index: 1;
    width: 46px;
    height: 46px;
    border-radius: 50%;
    background: #f0f1f4;
    color: #a1a7b1;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: auto;
    font-size: 17px;
}

.tracking-step.completed .tracking-icon {
    background: #fff0e9;
    color: #ed713b;
}

.tracking-info h5 {
    font-size: 13px;
    margin: 13px 0 6px;
}

.tracking-info p {
    font-size: 11px;
    color: #9299a5;
    margin: 0;
}

/* Product Table */
.product-table-wrapper {
    width: 100%;
    overflow-x: auto;
}

.product-table {
    width: 100%;
    border-collapse: collapse;
    min-width: 600px;
}

.product-table th {
    color: #d69e66;
    text-align: left;
    background: #f8f9fb;
    padding: 15px;
    font-size: 14px;
    font-weight: 600;
}

.product-table td {
    padding: 16px 15px;
    border-bottom: 1px solid #eff0f4;
    font-size: 14px;
}

.text-right {
    text-align: right !important;
}

.product-info {
    display: flex;
    align-items: center;
    gap: 15px;
}

.product-info img {
    width: 65px;
    height: 65px;
    border-radius: 7px;
    object-fit: cover;
}

.product-info h5 {
    margin: 0 0 7px;
    font-size: 14px;
    font-weight: 600;
}

.product-info span {
    font-size: 11px;
    color: #9299a5;
}

/* Summary */
.order-summary {
    width: 100%;
    max-width: 380px;
    margin: 25px 0 0 auto;
}

.summary-row {
    display: flex;
    justify-content: space-between;
    padding: 11px 0;
    font-size: 13px;
    border-bottom: 1px solid #eff0f4;
}

.summary-row span {
    color: #7c8592;
}

.discount strong {
    color: #269b5b;
}

.grand-total {
    border-bottom: 0;
    margin-top: 5px;
    padding-top: 18px;
    font-size: 17px;
}

.grand-total strong {
    color: #ed713b;
}

/* Addresses */
.address-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 22px;
}

.address-content h4 {
    font-size: 15px;
    margin: 0 0 12px;
}

.address-content p {
    color: #747d8a;
    font-size: 13px;
    margin: 8px 0;
}

.address-contact {
    border-top: 1px solid #eff0f4;
    padding-top: 12px;
    margin-top: 15px;
}

.address-contact i {
    color: #ed713b;
    margin-right: 8px;
}

/* Payment */
.payment-info {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
}

.payment-info div span,
.payment-info div strong {
    display: block;
}

.payment-info div span {
    color: #9299a5;
    font-size: 12px;
    margin-bottom: 9px;
}

.payment-info div strong {
    font-size: 13px;
}

.paid-status {
    color: #269b5b;
}

/* Footer */
.order-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 10px;
}

.print-btn {
    background: #ed713b;
    color: #fff;
    border-color: #ed713b;
}

.print-btn:hover {
    background: #d95d29;
}

/* Responsive */
@media(max-width: 991px) {
    .order-info-card {
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
    }

    .order-info-item:nth-child(2) {
        border-right: 0;
    }

    .tracking-info p {
        display: none;
    }
}

@media(max-width: 767px) {
    .order-details-page {
        padding: 25px 15px;
    }

    .order-header {
        flex-direction: column;
        align-items: flex-start;
        gap: 18px;
    }

    .order-header h2 {
        font-size: 25px;
    }

    .order-info-card {
        padding: 18px;
    }

    .order-info-item {
        padding: 5px 10px;
    }

    .order-info-item:first-child {
        padding-left: 0;
    }

    .tracking-progress {
        grid-template-columns: repeat(2, 1fr);
        row-gap: 25px;
    }

    .tracking-step:not(:last-child)::after {
        display: none;
    }

    .address-grid {
        grid-template-columns: 1fr;
    }

    .payment-info {
        grid-template-columns: 1fr;
    }

    .order-card {
        padding: 18px;
    }

    .order-footer {
        gap: 12px;
        flex-wrap: wrap;
    }
}

@media print {
    .breadcrumb,
    .back-btn,
    .print-btn {
        display: none !important;
    }

    .order-details-page {
        background: #fff;
        padding: 0;
    }

    .order-card,
    .order-info-card {
        break-inside: avoid;
    }
}
</style>
