<script setup>

import { reactive, ref, computed, nextTick, watch,toRaw  } from 'vue'
import { CDatePicker } from '@coreui/vue-pro'
import '@coreui/coreui-pro/dist/css/coreui.css'
import api from '@/services/axios'
import { useToast } from 'vue-toastification'
import { cilArrowCircleLeft,cilReload } from '@coreui/icons'
const toast = useToast();
import { useRouter } from 'vue-router'
import moment from 'moment';
const router = useRouter()
import { useFileUpload } from '@/services/useMultiFileUpload'

const btnLoading = ref(false)

const invoiceFile = ref(null)
const vDate = ref(new Date());

const options = {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
    weekday: 'long',
}
const allowedTypes = [
    'image/jpeg',
    'image/png',
    'image/webp'
]


const {

    files,
    uploadedImages,
    hasImages,
    handleMultipleFileChange,
    removeFile

} = useFileUpload()

const selectProduct = JSON.parse(localStorage.getItem('selectProduct'));
const fileInput = ref(null)

const form = reactive({
    // User Details
    acknowledgement_no: '',
    mobile_number: '',
    images: '',

})
const imagePreviews = ref([])
const uploadProgress = ref(0)
const uploading = ref(false)

const submitted = ref(false)
const { file, previewUrl, handleFileChange, clearFile, fileBasename } = useFileUpload()

const resetForm = () => {
    Object.assign(form, {
        acknowledgement_no: '',
        mobile_number: '',
        images: '',

    })
     for (let i = toRaw(files).length - 1; i >= 0; i--) {
    removeFile(i)
}

}

const submitForm = async (event) => {
    submitted.value = true;
    const formElement = event.currentTarget

    if (!formElement.checkValidity()) {
        event.preventDefault()
        event.stopPropagation()
        // Wait for Vue to update the DOM with the '.is-invalid' class
        nextTick(() => {
            const firstErrorEl = formElement.querySelector('.is-invalid, :invalid');
            if (firstErrorEl) {
                firstErrorEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });

        return
    }

    btnLoading.value = true
    try {
        const response = await api.post('/claim', form);

        if (response.data.status == true) {
            toast.success(response.data.message);
            router.push('/pages/warranty')
        }


    } catch (error) {

        if (error.response) {
            toast.error(error.response.data.message || 'Something went wrong.')
        } else {
            toast.error('Network Error')
        }

    }
    finally {
        btnLoading.value = false
    }
}
const goBack = () => {
    router.back()
}

const triggerUpload = () => {
    fileInput.value.click()
}
const isValidIndianMobile = computed(() => {
    return /^[6-9]\d{9}$/.test(form.mobile_number)
})
watch(files, (newfiles) => {
    if (newfiles) {
        const images = toRaw(newfiles)
            .map(item => item?.response?.image)
            .filter(Boolean);
                Object.assign(form, {

                images: images.toString(),

            })

    } else {
        console.log('File was removed.')
    }
})


</script>
<template>
    <div class="warranty-page">

        <div class="container warranty-container">

            <!-- Header -->
            <div class="page-title text-center">
                <h2>Register Your Claim</h2>

                <p>
                    Enter your registered mobile number and acknowledgement number,
                    then upload claim images.
                </p>
            </div>

            <form novalidate :validated="validated" @submit.prevent="submitForm">

                <!-- ================= User Details ================= -->

                <div class="form-section">

                    <h3 class="section-title">
                        Claim Details
                    </h3>

                    <div class="row">

                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                Acknowledgement Number
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.acknowledgement_no" type="text" class="form-control"
                                placeholder="Enter Acknowledgement Number" required>
                            <CFormFeedback invalid v-if="submitted && !form.acknowledgement_no">Acknowledgement Number is required.
                            </CFormFeedback>
                        </div>


                        <div class="col-md-6 mb-3">
                            <label class="form-label">
                                Registered Mobile Number
                                <span class="required">*</span>
                            </label>

                            <input v-model.trim="form.mobile_number" type="text" maxlength="10" class="form-control"
                                placeholder="Enter Mobile Number" minlength="10"
                                @input="form.mobile_number = form.mobile_number.replace(/\D/g, '')"
                                :class="{ 'is-invalid': submitted && !isValidIndianMobile }">
                                 <CFormFeedback invalid v-if="submitted && !isValidIndianMobile">
                                Please enter a valid 10-digit Indian mobile number.
                            </CFormFeedback>
                        </div>

                        <!-- Upload Images -->
                        <div class="col-12 mb-3">

                            <label class="form-label">
                                Upload Claim Images
                                <span class="required">*</span>
                            </label>

                            <div class="custom-upload-container">

                                <input ref="fileInput" type="file" multiple hidden
                                    @change="(e) => handleMultipleFileChange(e, '/image/upload', allowedTypes)">

                                <button type="button" class="btn btn-primary" @click="triggerUpload">
                                    📤 Upload Images
                                </button>

                            </div>

                            <small v-if="submitted && !hasImages" class="text-danger mt-2 d-block">
                                Please upload at least one image.
                            </small>

                        </div>
                        <div class="row mt-4">

                            <div class="col-md-3 mb-3" v-for="(item, index) in files" :key="item.id">

                                <div class="card shadow-sm">

                                    <img :src="item.preview" class="card-img-top" style="height:180px;object-fit:cover">

                                    <div class="card-body p-2">

                                        <div v-if="item.uploading" class="progress mb-2" style="height:8px;">
                                            <div class="progress-bar" :style="{ width: item.progress + '%' }">
                                            </div>

                                        </div>

                                        <span v-if="item.uploaded" class="badge bg-success">
                                            Uploaded
                                        </span>

                                        <span v-if="item.error" class="badge bg-danger">
                                            {{ item.error }}
                                        </span>

                                        <button type="button" class="btn btn-danger btn-sm w-100 mt-2" @click="removeFile(index)">
                                            Delete
                                        </button>

                                    </div>

                                </div>

                            </div>

                        </div>



                    </div>

                </div>

                <!-- Buttons -->

                <div class="text-end mt-4">
                    <button type="button" class="btn btn-warning me-2 warranty-btn" @click="goBack">
                        <CIcon :icon="cilArrowCircleLeft" />
                        Back

                    </button>
                    <button type="reset" class="btn btn-secondary me-2 warranty-btn"  @click="resetForm()">
                        <CIcon :icon="cilReload" />

                        Reset
                    </button>

                    <button type="submit" class="btn btn-danger warranty-btn"  :disabled="btnLoading">
                        <CSpinner v-if="btnLoading" size="sm" class="me-2" />

                        {{
                            btnLoading
                                ? 'Submiting ...'
                                : ' Submit'
                        }}
                    </button>

                </div>

            </form>

        </div>

    </div>
</template>
<style scoped src="@/assets/warranty-form.css"></style>
