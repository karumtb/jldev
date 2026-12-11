<template>
  <div class="frontend-page frontend-checkout">
    <section class="requerd_section">
      <div class="container">
        <!-- PAGE HEADER -->
        <div class="row arcive mb-4">
          <div class="col-lg-12">
            <div class="Abrasives_text_box">
              <div class="Abrasives-link">
                <router-link to="/">Home</router-link> /
                <span class="active">Checkout</span>
              </div>

              <div class="Abrasives_titel">
                <h2>Checkout</h2>
                <p>Complete your delivery details and review your order.</p>
              </div>
            </div>
          </div>
        </div>

        <div class="row slide-start">
          <!-- LEFT SECTION -->
          <div class="col-lg-8">
            <!-- BILLING ADDRESS -->
            <div class="checkout-card">
              <div class="checkout-card-header">
                <div class="checkout-heading">
                  <span class="step-number">01</span>
                  <div>
                    <h3>Billing Address</h3>
                    <p>Select your billing address</p>
                  </div>
                </div>

                <button type="button" class="add-address-btn" @click="openAddressForm('billing')">+ Add New Address</button>
              </div>

              <div class="address-grid">
                <div
                  v-for="address in addresses"
                  :key="'billing-' + address.id"
                  class="address-card"
                  :class="{ selected: billingAddressId === address.id }"
                  @click="billingAddressId = address.id">
                  <div class="address-top">
                    <label class="address-radio">
                      <input type="radio" name="billing_address" :value="address.id" v-model="billingAddressId" />
                      <span></span>
                    </label>

                    <span v-if="address.default" class="default-tag"> Default </span>
                  </div>

                  <div class="address-content">
                    <h4>{{ address.name }}</h4>
                    <p>{{ address.phone }}</p>
                    <p>{{ address.address }}</p>
                    <p>
                      {{ address.city }}, {{ address.state }} -
                      {{ address.pincode }}
                    </p>
                  </div>

                  <div class="address-footer">
                    <span>{{ address.type }}</span>

                    <button type="button" @click.stop="editAddress(address, 'billing')">Edit</button>
                  </div>
                </div>
              </div>
            </div>

            <!-- SHIPPING ADDRESS -->
            <div class="checkout-card">
              <div class="checkout-card-header">
                <div class="checkout-heading">
                  <span class="step-number">02</span>
                  <div>
                    <h3>Shipping Address</h3>
                    <p>Where should we deliver your order?</p>
                  </div>
                </div>

                <button v-if="!sameAsBilling" type="button" class="add-address-btn" @click="openAddressForm('shipping')">
                  + Add New Address
                </button>
              </div>

              <div class="same-address">
                <label>
                  <input type="checkbox" v-model="sameAsBilling" />
                  <span class="custom-checkbox"></span>
                  <span>Shipping address same as billing address</span>
                </label>
              </div>

              <div v-if="!sameAsBilling" class="address-grid">
                <div
                  v-for="address in addresses"
                  :key="'shipping-' + address.id"
                  class="address-card"
                  :class="{ selected: shippingAddressId === address.id }"
                  @click="shippingAddressId = address.id">
                  <div class="address-top">
                    <label class="address-radio">
                      <input type="radio" name="shipping_address" :value="address.id" v-model="shippingAddressId" />
                      <span></span>
                    </label>

                    <span v-if="address.default" class="default-tag"> Default </span>
                  </div>

                  <div class="address-content">
                    <h4>{{ address.name }}</h4>
                    <p>{{ address.phone }}</p>
                    <p>{{ address.address }}</p>
                    <p>
                      {{ address.city }}, {{ address.state }} -
                      {{ address.pincode }}
                    </p>
                  </div>

                  <div class="address-footer">
                    <span>{{ address.type }}</span>

                    <button type="button" @click.stop="editAddress(address, 'shipping')">Edit</button>
                  </div>
                </div>
              </div>

              <div v-else class="same-address-info">
                <i class="fa fa-check-circle"></i>
                Your billing address will also be used as your shipping address.
              </div>
            </div>

            <!-- ADDITIONAL INFORMATION -->
            <div class="checkout-card">
              <div class="checkout-card-header">
                <div class="checkout-heading">
                  <span class="step-number">03</span>
                  <div>
                    <h3>Additional Information</h3>
                    <p>Any special instructions for your order?</p>
                  </div>
                </div>
              </div>

              <textarea v-model="orderNotes" class="checkout-textarea" rows="4" placeholder="Enter your order notes (optional)"></textarea>
            </div>
          </div>

          <!-- RIGHT SECTION: ORDER SUMMARY -->
          <div class="col-lg-4">
            <div class="summary_box checkout-summary">
              <h3>Order Summary</h3>

              <!-- CART LOADING -->
              <div v-if="cartLoading" class="text-center py-4">
                <CSpinner />
                <p class="mt-2">Loading cart...</p>
              </div>

              <template v-else>
                <!-- EMPTY CART -->
                <div v-if="products.length === 0" class="text-center py-4">
                  <h5>Your cart is empty</h5>
                  <p>Please add products before checkout.</p>

                  <router-link to="/" class="btn btn-outline-secondary btn-sm"> Continue Shopping </router-link>
                </div>

                <template v-else>
                  <!-- CART PRODUCTS -->
                  <div v-for="product in products" :key="product.id" class="checkout-product">
                    <div class="checkout-product-image">
                      <img :src="getProductImage(product)" :alt="product.product?.name || 'Product'" @error="handleImageError" />
                    </div>

                    <div class="checkout-product-info">
                      <h5>
                        {{ product.product?.name || 'Product' }}
                      </h5>

                      <p>SKU: {{ product.variant?.sku || 'N/A' }}</p>

                      <p>Qty: {{ product.quantity }}</p>

                      <p class="checkout-unit-price">₹{{ formatPrice(getProductPrice(product)) }} / Unit</p>
                    </div>

                    <div class="checkout-product-price">₹{{ formatPrice(getProductPrice(product) * Number(product.quantity || 0)) }}</div>
                  </div>

                  <div class="summary-divider"></div>

                  <!-- CART COUNTS -->
                  <div class="summary-row">
                    <span>Total Items</span>
                    <strong>{{ products.length }}</strong>
                  </div>

                  <div class="summary-row">
                    <span>Total Quantity</span>
                    <strong>{{ totalUnits }}</strong>
                  </div>

                  <div class="summary-divider"></div>

                  <!-- PRICE DETAILS -->
                  <div class="summary-row">
                    <span>Subtotal</span>
                    <strong>₹{{ formatPrice(subtotal) }}</strong>
                  </div>

                  <div class="summary-row">
                    <span>Shipping Charges</span>
                    <strong>
                      {{ shippingCharge === 0 ? 'FREE' : '₹' + formatPrice(shippingCharge) }}
                    </strong>
                  </div>

                  <div class="summary-row">
                    <span>Tax ({{ taxRate }}%)</span>
                    <strong>₹{{ formatPrice(tax) }}</strong>
                  </div>

                  <div class="summary-divider"></div>

                  <!-- GRAND TOTAL -->
                  <div class="summary-total">
                    <span>Grand Total</span>
                    <strong>₹{{ formatPrice(grandTotal) }}</strong>
                  </div>

                  <!-- PAYMENT METHOD -->
                  <div class="checkout-payment">
                    <h4>Payment Method</h4>

                    <label class="payment-option">
                      <input type="radio" v-model="paymentMethod" value="cod" />
                      <span></span>
                      Cash on Delivery
                    </label>

                    <label class="payment-option">
                      <input type="radio" v-model="paymentMethod" value="online" />
                      <span></span>
                      Online Payment
                    </label>
                  </div>

                  <!-- PLACE ORDER -->
                  <div class="request_btn">
                    <button type="button" @click="placeOrder" :disabled="!canPlaceOrder || cartLoading">PLACE ORDER →</button>
                  </div>

                  <div class="browsing_btn">
                    <div>
                      <router-link to="/"> ← Continue Shopping </router-link>
                    </div>
                  </div>

                  <div class="checkout-secure">
                    <i class="fa fa-shield"></i>
                    Secure checkout. Your information is protected.
                  </div>
                </template>
              </template>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- ADDRESS MODAL -->
    <div v-if="showAddressModal" class="checkout-modal-overlay" @click.self="showAddressModal = false">
      <div class="checkout-modal">
        <div class="checkout-modal-header">
          <div>
            <h3>
              {{ editingAddress ? 'Edit Address' : 'Add New Address' }}
            </h3>
            <p>
              {{ addressType === 'billing' ? 'Billing Address' : 'Shipping Address' }}
            </p>
          </div>

          <button type="button" @click="showAddressModal = false">&times;</button>
        </div>

        <form @submit.prevent="saveAddress">
          <div class="row">
            <div class="col-md-6">
              <div class="address-form-group">
                <label>Full Name *</label>
                <input v-model="addressForm.name" type="text" required placeholder="Enter full name" />
              </div>
            </div>

            <div class="col-md-6">
              <div class="address-form-group">
                <label>Phone Number *</label>
                <input v-model="addressForm.phone" type="tel" required placeholder="Enter phone number" />
              </div>
            </div>

            <div class="col-md-12">
              <div class="address-form-group">
                <label>Address *</label>
                <textarea v-model="addressForm.address" required rows="2" placeholder="House number, street, area"></textarea>
              </div>
            </div>

            <div class="col-md-6">
              <div class="address-form-group">
                <label>City *</label>
                <input v-model="addressForm.city" type="text" required placeholder="Enter city" />
              </div>
            </div>

            <div class="col-md-6">
              <div class="address-form-group">
                <label>State *</label>
                <input v-model="addressForm.state" type="text" required placeholder="Enter state" />
              </div>
            </div>

            <div class="col-md-6">
              <div class="address-form-group">
                <label>PIN Code *</label>
                <input v-model="addressForm.pincode" type="text" required maxlength="6" pattern="[0-9]{6}" placeholder="Enter PIN code" />
              </div>
            </div>

            <div class="col-md-6">
              <div class="address-form-group">
                <label>Address Type</label>
                <select v-model="addressForm.type">
                  <option value="Home">Home</option>
                  <option value="Office">Office</option>
                  <option value="Other">Other</option>
                </select>
              </div>
            </div>
          </div>

          <div class="modal-actions">
            <button type="button" class="cancel-address-btn" @click="showAddressModal = false">Cancel</button>

            <button type="submit" class="save-address-btn">Save Address</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, reactive, onMounted } from 'vue';
import { CSpinner } from '@coreui/vue';
import { useToast } from 'vue-toastification';
import { useCartStore } from '@/stores/cartStore';

const toast = useToast();

const { cartState, fetchCart } = useCartStore();

const fallbackImage = '/frontend-assets/image/flexcut.png';

// =====================================
// CART STATE
// =====================================

const cartLoading = ref(false);

const products = computed(() => {
  return cartState.cartItems || [];
});

const totalUnits = computed(() => {
  return products.value.reduce((total, item) => {
    return total + Number(item.quantity || 0);
  }, 0);
});

// =====================================
// PRODUCT PRICE
// =====================================

// Update the field below if your API uses
// a different selling-price property.
const getProductPrice = (item) => {
  return (
    Number(
      item.unit_price ??
        item.price ??
        item.product?.sale_price ??
        item.product?.selling_price ??
        item.product?.price ??
        item.variant?.price ??
        0
    ) || 0
  );
};

// =====================================
// PRODUCT IMAGE
// =====================================

const getProductImage = (item) => {
  return item.product?.featured_image_preview || item.product?.featured_image || fallbackImage;
};

const handleImageError = (event) => {
  event.target.onerror = null;
  event.target.src = fallbackImage;
};

// =====================================
// PRICE CALCULATIONS
// =====================================

const taxRate = 18;

const subtotal = computed(() => {
  return products.value.reduce((total, item) => {
    return total + getProductPrice(item) * Number(item.quantity || 0);
  }, 0);
});

const shippingCharge = computed(() => {
  return 0;
});

const tax = computed(() => {
  return subtotal.value * (taxRate / 100);
});

const grandTotal = computed(() => {
  return subtotal.value + shippingCharge.value + tax.value;
});

const formatPrice = (value) => {
  return Number(value || 0).toLocaleString('en-IN', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
};

// =====================================
// FETCH CART
// =====================================

const getCheckoutCart = async () => {
  cartLoading.value = true;

  try {
    await fetchCart();
  } catch (error) {
    console.error('Checkout cart error:', error);

    toast.error(error.response?.data?.message || 'Unable to load your cart.');
  } finally {
    cartLoading.value = false;
  }
};

// =====================================
// STATIC ADDRESS DATA
// =====================================

const addresses = ref([
  {
    id: 1,
    name: 'Rahul Sharma',
    phone: '+91 9876543210',
    address: '123, Main Road, Near City Center',
    city: 'Kolkata',
    state: 'West Bengal',
    pincode: '700001',
    type: 'Home',
    default: true,
  },
  {
    id: 2,
    name: 'Rahul Sharma',
    phone: '+91 9876543210',
    address: 'Block B, Sector V, Salt Lake',
    city: 'Kolkata',
    state: 'West Bengal',
    pincode: '700091',
    type: 'Office',
    default: false,
  },
]);

const billingAddressId = ref(1);
const shippingAddressId = ref(2);
const sameAsBilling = ref(false);

// =====================================
// CHECKOUT DETAILS
// =====================================

const paymentMethod = ref('cod');
const orderNotes = ref('');

// =====================================
// ADDRESS MODAL
// =====================================

const showAddressModal = ref(false);
const addressType = ref('billing');
const editingAddress = ref(false);

const addressForm = reactive({
  id: null,
  name: '',
  phone: '',
  address: '',
  city: '',
  state: '',
  pincode: '',
  type: 'Home',
});

const openAddressForm = (type) => {
  addressType.value = type;
  editingAddress.value = false;

  Object.assign(addressForm, {
    id: null,
    name: '',
    phone: '',
    address: '',
    city: '',
    state: '',
    pincode: '',
    type: 'Home',
  });

  showAddressModal.value = true;
};

const editAddress = (address, type) => {
  addressType.value = type;
  editingAddress.value = true;

  Object.assign(addressForm, { ...address });

  showAddressModal.value = true;
};

const saveAddress = () => {
  if (editingAddress.value) {
    const index = addresses.value.findIndex((item) => item.id === addressForm.id);

    if (index !== -1) {
      addresses.value[index] = {
        ...addressForm,
        default: addresses.value[index].default,
      };
    }

    toast.success('Address updated successfully.');
  } else {
    const newAddress = {
      ...addressForm,
      id: Date.now(),
      default: false,
    };

    addresses.value.push(newAddress);

    if (addressType.value === 'billing') {
      billingAddressId.value = newAddress.id;
    } else {
      shippingAddressId.value = newAddress.id;
    }

    toast.success('New address added successfully.');
  }

  showAddressModal.value = false;
};

// =====================================
// ORDER VALIDATION
// =====================================

const canPlaceOrder = computed(() => {
  return products.value.length > 0 && billingAddressId.value && (sameAsBilling.value || shippingAddressId.value) && paymentMethod.value;
});

// =====================================
// PLACE ORDER
// =====================================

const placeOrder = () => {
  if (!products.value.length) {
    toast.error('Your cart is empty.');
    return;
  }

  const selectedBilling = addresses.value.find((item) => item.id === billingAddressId.value);

  const selectedShipping = sameAsBilling.value ? selectedBilling : addresses.value.find((item) => item.id === shippingAddressId.value);

  if (!selectedBilling || !selectedShipping) {
    toast.error('Please select valid billing and shipping addresses.');
    return;
  }

  const order = {
    products: products.value.map((item) => ({
      cart_id: item.id,
      product_id: item.product_id,
      variant_id: item.variant_id,
      quantity: Number(item.quantity),
      unit_price: getProductPrice(item),
      total: getProductPrice(item) * Number(item.quantity || 0),
    })),

    billing_address: selectedBilling,
    shipping_address: selectedShipping,

    payment_method: paymentMethod.value,
    notes: orderNotes.value,

    subtotal: subtotal.value,
    shipping_charge: shippingCharge.value,
    tax: tax.value,
    grand_total: grandTotal.value,
  };

  console.log('Checkout Order:', order);

  toast.success('Checkout details validated successfully.');
};

// =====================================
// INITIAL LOAD
// =====================================

onMounted(() => {
  getCheckoutCart();
});
</script>
