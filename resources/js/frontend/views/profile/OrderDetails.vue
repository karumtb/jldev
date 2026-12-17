
<template>
<div class="order-details-page">
    <div class="container">

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center flex-wrap mb-4">
            <div>
                <h2 class="page-heading mb-2">Enquiry Details</h2>
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item">
                        <a href="#">My Profile</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="#">Order Details</a>
                    </li>
                    <li class="breadcrumb-item active">Details</li>
                </ol>
            </div>

            <button class="btn btn-outline-custom mt-3 mt-sm-0">
                <i class="fa fa-arrow-left me-2"></i> Back to Account
            </button>
        </div>

        <!-- Enquiry Overview -->
        <div class="enquiry-card">
            <div class="card-heading">
                <h5><i class="fa fa-file-text-o me-2 text-primary"></i> Enquiry Overview</h5>
                <span class="status-badge">Pending</span>
            </div>

            <div class="card-body-custom">
                <div class="row">
                    <div class="col-md-3 col-6">
                        <div class="info-label">Enquiry ID</div>
                        <div class="info-value enquiry-id">#ENQ-10245</div>
                    </div>

                    <div class="col-md-3 col-6">
                        <div class="info-label">Enquiry Date</div>
                        <div class="info-value">17 Dec 2026</div>
                    </div>

                    <div class="col-md-3 col-6">
                        <div class="info-label">Enquiry Time</div>
                        <div class="info-value">10:30 AM</div>
                    </div>

                    <div class="col-md-3 col-6">
                        <div class="info-label">Enquiry Source</div>
                        <div class="info-value">Website</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">

            <!-- Left Content -->
            <div class="col-lg-8">

                <!-- Product Details -->
                <div class="enquiry-card">
                    <div class="card-heading">
                        <h5><i class="fa fa-cube me-2 text-primary"></i> Product Details</h5>
                    </div>

                    <div class="card-body-custom">
                        <div class="row align-items-center">
                            <div class="col-sm-8">
                                <div class="d-flex align-items-center">
                                    <img src="https://placehold.co/150x150/eef2f7/526174?text=Product"
                                        class="product-image me-3" alt="Product">

                                    <div>
                                        <div class="product-name">Premium Industrial Equipment</div>
                                        <div class="product-meta">SKU: PROD-00125</div>
                                        <div class="product-meta">Category: Industrial Equipment</div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-sm-4 mt-3 mt-sm-0 text-sm-right">
                                <span class="quantity-badge">
                                    Quantity: 25
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customer Message -->
                <div class="enquiry-card">
                    <div class="card-heading">
                        <h5><i class="fa fa-commenting-o me-2 text-primary"></i> Enquiry Message</h5>
                    </div>

                    <div class="card-body-custom">
                        <div class="message-box">
                            Hello, I am interested in purchasing this product
                            in bulk quantity for our company. Please share the
                            product specifications, availability and further
                            details. We would also like to discuss the available
                            customization options.
                        </div>
                    </div>
                </div>

                <!-- Admin Reply -->
                <div class="enquiry-card">
                    <div class="card-heading">
                        <h5><i class="fa fa-reply me-2 text-primary"></i> Admin Reply / Internal Notes</h5>
                    </div>

                    <div class="card-body-custom">
                        <form onsubmit="event.preventDefault(); alert('Reply saved successfully!');">
                            <div class="form-group">
                                <label class="info-label">Reply / Notes</label>
                                <textarea class="form-control"
                                    placeholder="Write your reply or internal notes here..."></textarea>
                            </div>

                            <button type="submit" class="btn-primary-custom">
                                <i class="fa fa-save me-1"></i> Save Reply
                            </button>
                        </form>
                    </div>
                </div>

            </div>

            <!-- Right Sidebar -->
            <div class="col-lg-4">

                <!-- Customer Information -->
                <div class="enquiry-card">
                    <div class="card-heading">
                        <h5><i class="fa fa-user me-2 text-primary"></i> Customer Details</h5>
                    </div>

                    <div class="card-body-custom">

                        <div class="d-flex align-items-center mb-4">
                            <div class="customer-icon me-3">
                                <i class="fa fa-user"></i>
                            </div>

                            <div>
                                <div class="product-name">John Smith</div>
                                <div class="product-meta">Customer</div>
                            </div>
                        </div>

                        <div class="info-label">Email Address</div>
                        <div class="info-value">
                            <i class="fa fa-envelope me-2 text-muted"></i>
                            john@example.com
                        </div>

                        <div class="info-label">Phone Number</div>
                        <div class="info-value">
                            <i class="fa fa-phone me-2 text-muted"></i>
                            +1 234 567 8900
                        </div>

                        <div class="info-label">Company Name</div>
                        <div class="info-value">
                            ABC Industries Ltd.
                        </div>

                        <div class="info-label">Location</div>
                        <div class="info-value mb-0">
                            New York, USA
                        </div>

                    </div>
                </div>

                <!-- Enquiry Status -->
                <div class="enquiry-card">
                    <div class="card-heading">
                        <h5><i class="fa fa-tasks me-2 text-primary"></i> Update Status</h5>
                    </div>

                    <div class="card-body-custom">
                        <label class="info-label">Enquiry Status</label>

                        <select class="form-control mb-3" id="enquiryStatus">
                            <option value="Pending">Pending</option>
                            <option value="Processing">Processing</option>
                            <option value="Completed">Completed</option>
                            <option value="Rejected">Rejected</option>
                        </select>

                        <button class="btn-primary-custom btn-block" onclick="alert('Status updated successfully!')">
                            <i class="fa fa-refresh me-1"></i> Update Status
                        </button>
                    </div>
                </div>

                

            </div>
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
        a{
            color: #c38b20;
            }
        .text-primary{
            color: #c38b20 !important;
            }
        .page-wrapper {
            padding: 60px 0;
        }

        .page-heading {
            font-size: 25px;
            font-weight: 700;
            color: #202938;
        }

        .breadcrumb {
            background: transparent;
            padding: 0;
            font-size: 13px;
        }

        .enquiry-card {
            background: #fff;
            border: 1px solid #e8edf3;
            border-radius: 12px;
            margin-bottom: 22px;
            overflow: hidden;
        }

        .card-heading {
            padding: 18px 22px;
            border-bottom: 1px solid #edf0f4;
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin:0;
        }

        .card-heading h5 {
            font-size: 16px;
            font-weight: 700;
            margin: 0;
            color: #202938;
        }

        .card-body-custom {
            padding: 22px;
        }

        .info-label {
            color: #8993a4;
            font-size: 12px;
            margin-bottom: 7px;
        }

        .info-value {
            color: #263449;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 20px;
        }

        .enquiry-id {
            font-size: 18px;
            font-weight: 700;
            color: #e6b583;
            margin: 0;
        }

        .status-badge {
            background: #fff4db;
            color: #b7791f;
            padding: 7px 13px;
            border-radius: 30px;
            font-size: 12px;
            font-weight: 700;
        }

        .product-image {
            width: 85px;
            height: 85px;
            object-fit: cover;
            border-radius: 9px;
            border: 1px solid #edf0f4;
        }

        .product-name {
            font-size: 15px;
            font-weight: 700;
            color: #263449;
        }

        .product-meta {
            color: #8993a4;
            font-size: 12px;
            margin-top: 7px;
        }

        .quantity-badge {
            background: #edf4ff;
            color: #e6b583;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
        }

        .message-box {
            background: #f8fafc;
            padding: 18px;
            border-radius: 8px;
            border: 1px solid #edf0f4;
            font-size: 14px;
            line-height: 1.8;
            color: #596579;
        }

        .form-control {
            border: 1px solid #e1e6ed;
            border-radius: 7px;
            height: 43px;
            font-size: 13px;
            box-shadow: none !important;
        }

        textarea.form-control {
            height: 120px;
            resize: vertical;
        }

        .btn-primary-custom {
            background: #e6b583;
            border: 0;
            color: #fff;
            padding: 10px 20px;
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
        } 
        .btn-primary-custom:hover {
            background: #fbc58f;
            color: #fff;
        }
        .btn-outline-custom:hover {
            background: #e6b583;
            color: #fff;
        }

        .btn-outline-custom {
            background: #fff;
            border: 1px solid #dce2eb;
            color: #536174;
            padding: 9px 16px;
            border-radius: 7px;
            font-size: 13px;
        }

        .customer-icon {
            width: 42px;
            height: 42px;
            background: #edf4ff;
            color: #e6b583;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 17px;
        }

        @media(max-width: 575px) {
            .page-wrapper {
                padding: 40px 0;
            }

            .card-heading,
            .card-body-custom {
                padding: 16px;
            }

            .page-heading {
                font-size: 21px;
            }

            .product-image {
                width: 65px;
                height: 65px;
            }
        }
    </style>
 