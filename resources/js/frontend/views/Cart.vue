<template>
  <div class="frontend-page frontend-rfq-list">
    <section class="requerd_section">
        <div class="container">
            <div class="row arcive">
                <div class="col-lg-9">
                    <div class="Abrasives_text_box">
                        <div class="Abrasives-link">
                            <a class="active" href="home.html">Home</a>/
                            <a class="active" href="javascript:void(0)">RFQ List</a>
                        </div>
                        <div class="Abrasives_titel">
                            <h2>Your RFQ List</h2>
                            <p>Products you've saved for a quote — adjust quantities, then request a formal estimate whenever you're ready.</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3">
                    <div class="productOption_value">
                        <label class="wrapper-select">
                            <select class="select">
                                <option value="">Sort: Best Match</option>
                            </select>
                        </label>
                    </div>
                </div>
            </div>
            <div class="row slide-start">
                <div class="col-xxl-8 col-xl-8 col-lg-8 col-md-12 col-sm-12">
                    <div class="request_listBox">
                        <div v-for="(product, index) in products" :key="product.id" class="show_product_content">
                            <div class="show_product_price">
                                <div class="jcnj">
                                    <div>
                                        <div class="show_thumbel">
                                            <img :src="product.image" :alt="product.name" class="img-fluid">
                                        </div>
                                    </div>
                                    <div class="show_thumbel_text">
                                        <h3>{{ product.brand }}</h3>
                                        <h2>{{ product.name }}<sup v-if="product.mark">tm</sup></h2>
                                        <p>SKU: {{ product.sku }}</p>
                                    </div>
                                </div>
                                <div class="increment_patten">
                                    <div>
                                        <div class="incre_decre_btn hf">
                                            <button type="button" class="decrement" @click="decrement(index)">-</button>
                                            <span>{{ product.quantity }}</span>
                                            <button type="button" class="increment" @click="increment(index)">+</button>
                                        </div>
                                    </div>
                                    <div class="crose">
                                        <div class="click_crose" @click="removeProduct(index)"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xxl-4 col-xl-4 col-lg-4 col-md-12 col-sm-12">

                    <div class="summary_box">
                        <h3>Request Summary</h3>
                        <div>
                            <div class="ite">
                                <h5>Items</h5>
                            </div>
                            <div class="ite-number">
                                <h5>{{ products.length }}</h5>
                            </div>
                        </div>
                        <div>
                            <div class="ite">
                                <h5>Total Units</h5>
                            </div>
                            <div class="ite-number">
                                <h5>{{ totalUnits }}</h5>
                            </div>
                        </div>
                        <div>
                            <div class="ite">
                                <h5>Estimated Ship Date</h5>
                            </div>
                            <div class="ite-number">
                                <h5>Same day</h5>
                            </div>
                        </div>
                        <div class="sumary_pra">
                            <p>Pricing isn't shown online — submit this list and we'll email a formal estimate with your
                                account pricing.</p>
                        </div>
                        <div class="request_btn">
                            <a href="#" @click.prevent="showEstimatePopup = true">REQUEST ESTIMATE →</a>
                        </div>
                        <div class="browsing_btn">
                            <div>
                                <router-link to="/">← Continue browsing</router-link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="popup" v-if="showEstimatePopup">
        <form class="popup_box" @submit.prevent="submitEstimate">
            <div class="crose1">
                <div class="click_crose" @click="showEstimatePopup = false">
                </div>
            </div>
            <div class="popup_text">
                <h4>ONE LAST STEP</h4>
                <h2>Where Should We Send Your Estimate?</h2>
                <p>We'll price out all 4 items on your list — including account-tier discounts — and email a formal,
                    no-obligation estimate within one business day.</p>
            </div>
            <div class="account_detailesBox metadata-gap">
                <label for="email-send">EMAIL ADDRESS</label>
                <input type="email" placeholder="" id="email-send" v-model="estimate.email" name="email" required>
            </div>
            <div class="account_detailesBox metadata-gap">
                <label for="optional">COMPANY NAME (OPTIONAL)</label>
                <input type="text" placeholder="" id="optional" v-model="estimate.company_name" name="company_name">
            </div>
            <div class="estimate">
                <button type="submit">SEND MY ESTIMATE</button>
            </div>
            <div class="no_updet">
                <div>
                    <svg width="10" height="8" viewBox="0 0 10 8" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path
                            d="M-0.000133097 3.92861L1.30171 2.62215L3.43914 4.72265L8.18026 -1.10269e-05L9.49134 1.30645L3.43914 7.32634L-0.000133097 3.92861Z"
                            fill="#1F7A4D" />
                    </svg>
                </div>
                <div>
                    <p>No spam. We'll only email your estimate and order updates.</p>
                </div>
            </div>
        </form>
    </section>
  </div>
</template>

<script setup>
import { computed, reactive, ref } from 'vue';

const products = ref([
  { id: 1, brand: 'WALTER', name: 'FLEXCUT MILL SCALE', sku: 'NOR-FD45-40', image: '/frontend-assets/image/flexcut.png', quantity: 3, mark: true },
  { id: 2, brand: 'WALTER', name: 'FLEXCUT MILL SCALE', sku: 'NOR-FD45-40', image: '/frontend-assets/image/flexcut.png', quantity: 10, mark: true },
]);

const showEstimatePopup = ref(false);
const estimate = reactive({ email: '', company_name: '' });
const totalUnits = computed(() => products.value.reduce((total, product) => total + product.quantity, 0));

const increment = (index) => products.value[index].quantity++;
const decrement = (index) => {
  if (products.value[index].quantity > 1) products.value[index].quantity--;
};
const removeProduct = (index) => products.value.splice(index, 1);

const submitEstimate = () => {
  // Connect your estimate request API here.
  console.log('Estimate request:', { ...estimate, products: products.value });
  showEstimatePopup.value = false;
};
</script>
