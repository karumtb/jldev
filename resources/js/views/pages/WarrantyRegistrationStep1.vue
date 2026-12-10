<template>
    <div class="container warrnty-steap1">

        <div class="row justify-content-center">

            <div class="col-lg-10">

                <div class="warranty-panel"  v-if="registrationType !== 'B'">

                    <!-- Header -->

                    <div class="warranty-header text-center">
                        <h2>Warranty Registration</h2>
                        <p>Complete Step 1 before proceeding.</p>
                    </div>

                    <div class="panel-body">

                        <!-- Progress -->

                        <div class="step-progress">

                            <div class="step active">
                                <span>1</span>
                                <p>Selection</p>
                            </div>

                            <div class="line"></div>

                            <div class="step">
                                <span>2</span>
                                <p>Registration</p>
                            </div>

                        </div>

                        <hr>

                        <!-- Error -->

                        <div v-if="errorMessage" class="alert alert-danger">
                            {{ errorMessage }}
                        </div>

                        <!-- Product -->

                        <div class="mb-4">

                            <label class="form-label">
                                Choose Your Product
                                <span class="text-danger">*</span>
                            </label>


                            <div class="container mt-4">

                                <label class="form-label">
                                    Select Product
                                </label>

                                <Multiselect v-model.trim="product" :options="products" :searchable="true"
                                    :close-on-select="true" :show-labels="false" placeholder="Choose Product"
                                    track-by="id" label="product_name"  showClear>

                                    <!-- Selected -->
                                    <template #singleLabel="{ option }">
                                        <div class="product-option">
                                            <img :src="option.product_image" class="product-image">
                                            <span>{{ option.product_name }}</span>
                                             <br>
                                                <small>{{ option.warranty }} Years</small>
                                        </div>
                                    </template>

                                    <!-- Dropdown -->
                                    <template #option="{ option }">
                                        <div class="product-option">
                                            <img :src="option.product_image" class="product-image">
                                            <div>
                                                <strong>{{ option.product_name }}</strong>
                                                <br>
                                                <small>{{ option.warranty }} Years</small>
                                            </div>
                                        </div>
                                    </template>

                                </Multiselect>



                            </div>




                        </div>

                        <!-- Terms -->
                        <template v-if="product">
                            <h4 class="mb-3">
                            Terms & Conditions
                        </h4>

                        <div class="terms-box" v-html="product?.term_text">



                        </div>

                        </template>

                        <div class="form-check mt-3">

                            <input class="form-check-input" type="checkbox" id="agree" v-model.trim="agree">

                            <label class="form-check-label" for="agree">
                                I have read and agree to the Terms & Conditions
                            </label>

                        </div>

                        <hr>

                        <h4 class="mb-4">
                            Select Registration Type
                        </h4>

                        <div class="row">

                            <div class="col-md-6 mb-4">

                                <label class="registration-card" @click="selectRegistration('A')">

                                    <div class="card-body" :class="{ active: registrationType === 'A' }">

                                        <h4>
                                            100 Ltrs - 499 Ltrs
                                        </h4>

                                        <p>
                                            Warranty Registration
                                        </p>

                                        <small>
                                            Click to continue
                                        </small>

                                    </div>

                                </label>

                            </div>

                            <div class="col-md-6 mb-4">

                                <label class="registration-card" @click="selectRegistration('B')">

                                    <div class="card-body" :class="{ active: registrationType === 'B' }">

                                        <h4>
                                            More than 500 Ltrs
                                        </h4>

                                        <p>
                                            Request Site Visit &
                                            E-Approval
                                        </p>

                                        <small>
                                            Click to continue
                                        </small>

                                    </div>

                                </label>

                            </div>

                        </div>

                    </div>

                </div>

            </div>

        </div>

    </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import Multiselect from 'vue-multiselect'
import 'vue-multiselect/dist/vue-multiselect.css'
import api from '@/services/axios'
import { loadingStore } from '@/services/loading'

const router = useRouter()

const product = ref(null)
const agree = ref(false);
const registrationType = ref('');
const errorMessage = ref('');
const products = ref([]);;
const loading = computed(() => loadingStore.loading)

const fetchProducts = async () => {

    try {

        const response = await api.post('/product/listing', {

        })

        const result = response.data.data

        products.value = result
    } catch (error) {
        console.error('Product Error:', error)
    } finally {
    }
}





const selectRegistration = (type) => {
    console.log(type);
    errorMessage.value = ''
    if(type=='B')
    {
     product.value = null

    }

    if (!product.value && type=='A') {
        errorMessage.value = 'Please select your product.'
        return
    }

    if (!agree.value && type=='A') {
        errorMessage.value = 'Please accept the Terms & Conditions.'
        return
    }

     registrationType.value = type
     localStorage.setItem('selectProduct',JSON.stringify(product.value));
    if (type === 'A') {

        router.push('/pages/warranty-registration-form')
    } else {
        router.push('/pages/site-visit')
    }

}
onMounted(() => {
    fetchProducts()
})
</script>

<style scoped  src="@/assets/warranty.css"></style>
