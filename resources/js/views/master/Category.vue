<script setup>
import { ref, reactive, onMounted, computed, nextTick,watch } from 'vue';

import api from '@/services/adminAxios';
import { loadingStore } from '@/services/loading';
import { useBreadcrumb } from '@/services/useBreadcrumb';

const { breadcrumbs } = useBreadcrumb();
import { useFileUpload } from "@/services/useFileUpload";

import { CRow, CCol, CCard, CCardHeader, CCardBody, CForm, CFormLabel, CFormFeedback, CButton, CSpinner } from '@coreui/vue';

import CIcon from '@coreui/icons-vue';

import { cilPencil, cilTrash, cilPlus, cilSave, cilX } from '@coreui/icons';

// Profile photo
const {file,previewUrl,fileError,handleFileChange,clearFile} = useFileUpload();


import Swal from 'sweetalert2';
import { useToast } from 'vue-toastification';

const toast = useToast();

/*
|--------------------------------------------------------------------------
| State
|--------------------------------------------------------------------------
*/

const categories = ref([]);
const parentCategories = ref([]);

const loading = computed(() => loadingStore.loading);

const btnLoading = ref(false);
const submitted = ref(false);
const validated = ref(false);

const editMode = ref(false);
const editingId = ref(null);
const CategoryFile = ref(null);
const formSection = ref(null);
const tableSection = ref(null);



/*
|--------------------------------------------------------------------------
| Form
|--------------------------------------------------------------------------
*/

const form = reactive({
  id: null,
  parent_id: null,
  name: null,
  sort_order: null,
  image: null,
  status: true,
  image_file:null,
});

/*
|--------------------------------------------------------------------------
| Get Categories
|--------------------------------------------------------------------------
*/

const getCategories = async () => {
  try {
    const response = await api.post('/master/list', {
      type: 'category',
    });

    categories.value = response.data.data || [];

    // Parent dropdown
    parentCategories.value = categories.value.filter((item) => item.id !== editingId.value);
  } catch (error) {
    console.error(error);

    toast.error(error.response?.data?.message || 'Unable to load categories.');
  }
};

/*
|--------------------------------------------------------------------------
| Reset Form
|--------------------------------------------------------------------------
*/

const resetForm = () => {
  Object.assign(form, {
    id: null,
    parent_id: null,
    name: null,
    sort_order: null,
    image: null,
    image_file:null,
    status: true,
  });

  editingId.value = null;
  editMode.value = false;
  submitted.value = false;
  validated.value = false;
  previewUrl.value=null;

  parentCategories.value = categories.value;
};

/*
|--------------------------------------------------------------------------
| Add New
|--------------------------------------------------------------------------
*/

const addNew = () => {
  resetForm();
  formSection.value?.$el?.scrollIntoView({ behavior: 'smooth' });

};

/*
|--------------------------------------------------------------------------
| Edit
|--------------------------------------------------------------------------
*/

const editCategory = (item) => {
  Object.assign(form, {
    id: item.id,
    parent_id: item.parent_id,
    name: item.name,
    sort_order: item.sort_order,
    status: item.status,
  });

  editingId.value = item.id;
  editMode.value = true;
  submitted.value = false;
  validated.value = false;
  previewUrl.value=item?.image_preview;
  // Do not allow selecting itself as parent
  parentCategories.value = categories.value.filter((category) => category.id !== item.id);
  formSection.value?.$el?.scrollIntoView({ behavior: 'smooth' });

};

/*
|--------------------------------------------------------------------------
| Save
|--------------------------------------------------------------------------
*/

const saveCategory = async (event) => {
  submitted.value = true;

  const formElement = event.currentTarget;

  if (!formElement.checkValidity() || !previewUrl) {
    event.preventDefault();
    event.stopPropagation();

    nextTick(() => {
      const firstErrorEl = formElement.querySelector('.is-invalid, :invalid');

      if (firstErrorEl) {
        firstErrorEl.scrollIntoView({
          behavior: 'smooth',
          block: 'center',
        });
      }
    });

    return;
  }

  validated.value = true;
  btnLoading.value = true;

  try {
    const formData = new FormData();
    formData.append("type", "category");
    // REMOVED .value here
    Object.entries(form).forEach(([key, value]) => {
    if (value !== null && value !== undefined) {
        // Convert boolean true/false to 1/0
        const finalValue = typeof value === 'boolean' ? (value ? 1 : 0) : value;
        formData.append(key, finalValue);
    }
    });


    const response = await api.post('/master/save', formData);

    if (response.data.status) {
      toast.success(response.data.message || 'Category saved successfully.');

      resetForm();
      tableSection.value?.$el?.scrollIntoView({ behavior: 'smooth' });

      await getCategories();
    } else {
      toast.error(response.data.message || 'Unable to save category.');
    }
  } catch (error) {
    console.error(error);

    toast.error(error.response?.data?.message || 'Something went wrong.');
  } finally {
    btnLoading.value = false;
    submitted.value = false;
  }
};

/*
|--------------------------------------------------------------------------
| Delete
|--------------------------------------------------------------------------
*/

const deleteCategory = (id) => {
  Swal.fire({
    title: 'Are you sure?',

    text: 'You will not be able to recover this record!',

    icon: 'warning',

    showCancelButton: true,

    confirmButtonText: 'Yes, delete it!',

    cancelButtonText: 'Cancel',
  }).then(async (result) => {
    if (!result.isConfirmed) {
      return;
    }

    try {
      const response = await api.post('/master/remove', {
        id: id,
        type: 'category',
      });

      if (response.data.status) {
        toast.success(response.data.message || 'Category deleted successfully.');

        if (editingId.value === id) {
          resetForm();
        }

        await getCategories();
      } else {
        toast.error(response.data.message || 'Unable to delete category.');
      }
    } catch (error) {
      console.error(error);

      toast.error(error.response?.data?.message || 'Unable to delete category.');
    }
  });
};

/*
|--------------------------------------------------------------------------
| Parent Category Name
|--------------------------------------------------------------------------
*/

const getParentName = (parentId) => {
  if (!parentId) {
    return '-';
  }

  const parent = categories.value.find((item) => item.id === parentId);

  return parent ? parent.name : '-';
};
/*
|--------------------------------------------------------------------------
| Upload Trigger
|--------------------------------------------------------------------------
*/
const triggerPhotoUpload = () => {
    CategoryFile.value.click();
};

/*
|--------------------------------------------------------------------------
| Change File Name
|--------------------------------------------------------------------------
*/
watch(file, (newFile) => {
    if (newFile) {
        form.image_file = newFile;
    } else {
        console.log("File was removed.");
    }
});
/*
|--------------------------------------------------------------------------
| Mounted
|--------------------------------------------------------------------------
*/

onMounted(() => {
  breadcrumbs.value = ['Category'];

  getCategories();
});
</script>

<template>
  <CRow>

    <!-- ====================================================== -->
    <!-- LISTING -->
    <!-- ====================================================== -->

    <CCol :lg="12" :md="12" :sm="12"  ref="tableSection">
      <CCard class="mb-4">
        <CCardHeader>
          <div class="d-flex justify-content-between align-items-center">
            <strong> Category Lists </strong>

            <CButton color="primary" @click="addNew">
              <CIcon :icon="cilPlus" class="me-1" />

              Add New
            </CButton>
          </div>
        </CCardHeader>

        <CCardBody>
          <div class="table-responsive position-relative">
            <table class="table table-bordered table-hover align-middle mb-0">
              <thead>
                <tr>
                  <th style="width: 70px" class="text-center">#</th>
                  <th>Photo</th>
                  <th>Parent Category</th>

                  <th>Name</th>

                  <th>Sort Order</th>

                  <th>Status</th>

                  <th style="width: 150px" class="text-center">Action</th>
                </tr>
              </thead>

              <tbody>
                <tr v-if="!loading && categories.length === 0">
                  <td colspan="6" class="text-center py-4">No records found.</td>
                </tr>

                <tr v-for="(item, index) in categories" :key="item.id" v-show="!loading">
                  <td class="text-center">
                    {{ index + 1 }}
                  </td>
                  <td> <img :src="item.image_preview" class="preview-image" /></td>
                  <td>
                    {{ getParentName(item.parent_id) }}
                  </td>

                  <td>
                    {{ item.name }}
                  </td>

                  <td>
                    {{ item.sort_order }}
                  </td>

                  <td>
                    <span v-if="item.status" class="badge bg-success"> Active </span>

                    <span v-else class="badge bg-secondary"> Inactive </span>
                  </td>

                  <td class="text-center">
                    <CButton color="warning" variant="outline" size="sm" class="me-2" @click="editCategory(item)">
                      <CIcon :icon="cilPencil" />
                    </CButton>

                    <CButton color="danger" variant="outline" size="sm" @click="deleteCategory(item.id)">
                      <CIcon :icon="cilTrash" />
                    </CButton>
                  </td>
                </tr>
              </tbody>
            </table>

            <!-- Loader Overlay -->

            <div v-if="loading" class="table-loader">
              <CSpinner />
            </div>
          </div>
        </CCardBody>
      </CCard>
    </CCol>
    <!-- ====================================================== -->
    <!-- FORM -->
    <!-- ====================================================== -->

    <CCol :lg="12" :md="12" :sm="12" ref="formSection">
      <CCard class="mb-4">
        <CCardHeader>
          <div class="d-flex justify-content-between align-items-center">
            <strong>
              {{ editMode ? 'Edit Category' : 'Add Category' }}
            </strong>

            <CButton v-if="editMode" color="secondary" variant="outline" size="sm" @click="addNew">
              <CIcon :icon="cilX" class="me-1" />

              New
            </CButton>
          </div>
        </CCardHeader>

        <CCardBody>
          <CForm class="row g-3 needs-validation" novalidate :validated="validated" @submit.prevent="saveCategory">
            <!-- Parent Category -->

            <CCol :md="12">
              <CFormLabel> Parent Category </CFormLabel>

              <select v-model="form.parent_id" class="form-select">
                <option :value="null">-- Root Category --</option>

                <option v-for="category in parentCategories" :key="category.id" :value="category.id">
                  {{ category.name }}
                </option>
              </select>
            </CCol>

            <!-- Name -->

            <CCol :md="12">
              <CFormLabel> Name </CFormLabel>

              <input
                id="formName"
                v-model.trim="form.name"
                type="text"
                required
                class="form-control"
                :class="{
                  'is-invalid': submitted && !form.name,
                }" />

              <CFormFeedback invalid> This field is required. </CFormFeedback>
            </CCol>
            <CCol md="12" class="mb-3">
              <!-- =========================================================
     PROFILE PHOTO
========================================================= -->

              <div class="document-upload-group">
                <div class="document-label">
                  <div>
                    <h6>Category Image</h6>
                    <span>JPG, JPEG WEBP or PNG · Max 5 MB</span>
                  </div>

                  <span v-if="previewUrl" class="uploaded-badge"> ✓ Uploaded </span>
                </div>

                <div class="profile-upload-box">
                  <!-- Photo Preview -->
                  <div class="profile-image-wrapper">
                    <img v-if="previewUrl" :src="previewUrl" alt="Category Image" class="profile-image" />
                    <div v-else class="profile-image-placeholder">
                      <!-- HTML Structure -->
                    <div class="placeholder-icon generic-box">
                    <svg xmlns="http://w3.org" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="icon-svg">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375’ .375 0 11-.75 0 .375 .375 0 01.75 0z" />
                    </svg>
                    <span>No Image</span>
                    </div>
                    </div>
                  </div>

                  <!-- Details -->
                  <div class="profile-upload-details">
                    <div v-if="file" class="selected-filename">
                      {{ file.name }}
                    </div>

                    <div v-else-if="previewUrl" class="selected-filename">Category Image</div>

                    <div v-else class="selected-filename">No category image selected</div>

                    <div class="selected-file-info">
                      {{
                        file
                          ? 'Photo selected successfully'
                          : previewUrl
                            ? 'Saved category photo'
                            : 'Upload a clear category photograph'
                      }}
                    </div>

                    <div class="file-actions">
                      <input
                        ref="CategoryFile"
                        type="file"
                        accept="image/jpeg,image/png,image/jpg,image/webp"
                        style="display: none"
                        @change="handleFileChange($event, ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'], 5)" />

                      <button type="button" class="action-primary" @click="triggerPhotoUpload">

                        <span>📤</span>

                        {{ previewUrl ? 'Change Photo' : 'Upload Photo' }}
                      </button>

                      <button v-if="previewUrl && !form.id" type="button" class="action-danger" @click="clearFile(CategoryFile)">
                        Remove
                      </button>
                    </div>
                  </div>
                </div>

                <div v-if="fileError" class="upload-error">
                  {{ fileError }}
                </div>
                <div v-if="submitted && !previewUrl" class="upload-error">
                  Image is required
                </div>
              </div>
            </CCol>

            <!-- Sort Order -->

            <CCol :md="12">
              <CFormLabel> Sort Order </CFormLabel>

              <input
                v-model.number="form.sort_order"
                type="number"
                min="0"
                required
                class="form-control"
                :class="{
                  'is-invalid': submitted && form.sort_order === null,
                }" />

              <CFormFeedback invalid> Please provide a Sort Order. </CFormFeedback>
            </CCol>

            <!-- Status -->

            <CCol :md="12">
              <CFormLabel> Status </CFormLabel>

              <select v-model="form.status" class="form-select">
                <option :value="true">Active</option>

                <option :value="false">Inactive</option>
              </select>
            </CCol>

            <!-- Buttons -->

            <CCol :xs="12">
              <div class="d-flex gap-2">
                <CButton type="submit" color="primary" :disabled="btnLoading">
                  <CSpinner v-if="btnLoading" size="sm" class="me-1" />

                  <CIcon v-else :icon="cilSave" class="me-1" />

                  {{ editMode ? 'Update' : 'Save' }}
                </CButton>

                <CButton type="button" color="secondary" variant="outline" :disabled="btnLoading" @click="resetForm">
                  <CIcon :icon="cilX" class="me-1" />

                  Clear
                </CButton>
              </div>
            </CCol>
          </CForm>
        </CCardBody>
      </CCard>
    </CCol>

  </CRow>
</template>
