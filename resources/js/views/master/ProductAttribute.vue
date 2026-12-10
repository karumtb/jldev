<script setup>
import { ref, reactive, onMounted, computed, nextTick, watch } from 'vue';

import api from '@/services/adminAxios';
import { loadingStore } from '@/services/loading';
import { useBreadcrumb } from '@/services/useBreadcrumb';
import { useFormBuilder } from '@/form/useFormBuilder';

import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Tag from 'primevue/tag';
import Select from 'primevue/select';
import {
  CRow,
  CCol,
  CCard,
  CCardHeader,
  CCardBody,
  CForm,
  CFormLabel,
  CFormFeedback,
  CFormSelect,
  CButton,
  CSpinner,
  CChip,
} from '@coreui/vue';

import CIcon from '@coreui/icons-vue';

import { cilPencil, cilTrash, cilPlus, cilSave, cilX, cilSearch, cilReload } from '@coreui/icons';

import Swal from 'sweetalert2';
import { useToast } from 'vue-toastification';

const toast = useToast();
const { breadcrumbs } = useBreadcrumb();

// --------------------------------------------------
// STATE
// --------------------------------------------------

const masters = ref([]);
const product_type_lists = ref([]);

const loading = computed(() => loadingStore.loading);

const btnLoading = ref(false);
const submitted = ref(false);
const validated = ref(false);

const editMode = ref(false);
const editingId = ref(null);

const formSection = ref(null);
const totalRecords = ref(0);

// --------------------------------------------------
// FORM
// --------------------------------------------------

const { form, errors, validate, validateField, isInvalid, reset, patchValue } = useFormBuilder({
  id: {
    default: null,
    required: false,
  },

  product_type_id: {
    default: null,
    required: true,
    message: 'Product Type is required',
  },

  name: {
    default: '',
    required: true,
    message: 'Attribute Name is required',
  },

  attribute_type: {
    default: null,
    required: true,
    message: 'Attribute Type is required',
  },

  sort_order: {
    default: 0,
    required: true,
    message: 'Sort Order is required',
  },

  attribute_values: {
    default: [],
    required: () => form.attribute_type === 'options',
  },
});

// --------------------------------------------------
// ATTRIBUTE OPTIONS
// --------------------------------------------------

const options = ref([]);

const emptyOption = () => ({
  value: '',
});

const addOption = () => {
  options.value.push(emptyOption());
};

const removeOption = (index) => {
  options.value.splice(index, 1);
};

// --------------------------------------------------
// ATTRIBUTE TYPE CHANGE
// --------------------------------------------------

const handleAttributeTypeChange = () => {
  if (form.attribute_type === 'options') {
    if (!options.value.length) {
      addOption();
    }
  } else {
    options.value = [];
    form.attribute_values = [];
  }

  validateField('attribute_type');
};

// --------------------------------------------------
// SYNC OPTIONS WITH FORM
// --------------------------------------------------

watch(
  options,
  (newOptions) => {
    if (form.attribute_type === 'options') {
      form.attribute_values = newOptions.map((option) => option.value?.trim() ?? '');
    }
  },
  {
    deep: true,
  }
);

// --------------------------------------------------
// FILTERS
// --------------------------------------------------

const defaultFilters = {
  product_type_id: null,
  attribute_type: null,
  keyword: null,
};

const filters = reactive({
  ...defaultFilters,
});

const lazyParams = ref({
  first: 0,
  rows: 10,
  page: 0,
});

// --------------------------------------------------
// GET PRODUCT TYPES
// API: POST /master/list
// Request: { type: 'product_type' }
// --------------------------------------------------

const getProductTypes = async () => {
  try {
    const response = await api.post('/master/list', {
      type: 'product_type',
    });

    const data = response.data;

    // Supports the product_type_lists response
    // in the root or inside data.

    product_type_lists.value =
      data.product_type_lists ||
      data.data?.product_type_lists ||
      data.data?.data?.product_type_lists ||
      (Array.isArray(data.data) ? data.data : []) ||
      [];
  } catch (error) {
    console.error('Product Type API Error:', error);

    product_type_lists.value = [];

    toast.error(error.response?.data?.message || 'Unable to load Product Types.');
  }
};

// --------------------------------------------------
// PRODUCT TYPE NAME
// --------------------------------------------------

const getProductTypeName = (item) => {
  if (item.product_type?.name) {
    return item.product_type.name;
  }

  if (item.product_type_name) {
    return item.product_type_name;
  }

  const productType = product_type_lists.value.find((type) => Number(type.id) === Number(item.product_type_id));

  return productType?.name || '-';
};

// --------------------------------------------------
// GET PRODUCT ATTRIBUTE LIST
// --------------------------------------------------

const getMasters = async () => {
  try {
    const page = lazyParams.value.page + 1;

    const response = await api.post('/product-attribite/index', {
      page,

      per_page: lazyParams.value.rows,

      ...filters,
    });

    const result = response.data.data || {};

    // Laravel paginator response

    masters.value = Array.isArray(result.data) ? result.data : [];

    totalRecords.value = result.total || 0;
  } catch (error) {
    console.error('Product Attribute List Error:', error);

    masters.value = [];
    totalRecords.value = 0;

    toast.error(error.response?.data?.message || 'Unable to load Product Attributes.');
  }
};

// --------------------------------------------------
// PAGINATION
// --------------------------------------------------

const onPage = (event) => {
  lazyParams.value = {
    first: event.first,

    rows: event.rows,

    page: event.page,
  };

  getMasters();
};

// --------------------------------------------------
// SEARCH
// --------------------------------------------------

const searchFilters = () => {
  lazyParams.value.page = 0;
  lazyParams.value.first = 0;

  getMasters();
};

// --------------------------------------------------
// RESET FILTERS
// --------------------------------------------------

const resetFilters = () => {
  lazyParams.value.page = 0;
  lazyParams.value.first = 0;

  Object.assign(filters, defaultFilters);

  getMasters();
};

// --------------------------------------------------
// RESET FORM
// --------------------------------------------------

const resetForm = () => {
  reset();

  options.value = [];

  editingId.value = null;

  editMode.value = false;

  submitted.value = false;

  validated.value = false;
};

// --------------------------------------------------
// ADD NEW
// --------------------------------------------------

const addNew = () => {
  resetForm();

  nextTick(() => {
    formSection.value?.$el?.scrollIntoView({
      behavior: 'smooth',
      block: 'start',
    });
  });
};

// --------------------------------------------------
// EDIT PRODUCT ATTRIBUTE
// --------------------------------------------------

const editMaster = (item) => {
  // Populate form fields

  patchValue({
    ...item,

    product_type_id: item.product_type_id ? Number(item.product_type_id) : null,
  });

  // Load existing attribute values

  let existingValues = [];

  if (Array.isArray(item.attribute_values)) {
    existingValues = item.attribute_values;
  } else if (typeof item.attribute_values === 'string') {
    try {
      const decoded = JSON.parse(item.attribute_values);

      if (Array.isArray(decoded)) {
        existingValues = decoded;
      } else if (item.attribute_values.trim()) {
        existingValues = [item.attribute_values];
      }
    } catch (error) {
      console.error('Unable to parse attribute_values', error);

      if (item.attribute_values.trim()) {
        existingValues = [item.attribute_values];
      }
    }
  }

  // Populate options

  if (item.attribute_type === 'options') {
    options.value = existingValues.length
      ? existingValues.map((value) => ({
          value: value ?? '',
        }))
      : [emptyOption()];
  } else {
    options.value = [];
  }

  form.attribute_values = existingValues;

  editingId.value = item.id;

  editMode.value = true;

  submitted.value = false;

  validated.value = false;

  nextTick(() => {
    formSection.value?.$el?.scrollIntoView({
      behavior: 'smooth',
      block: 'start',
    });
  });
};

// --------------------------------------------------
// VALIDATION
// --------------------------------------------------

const validateProductAttributeForm = (event) => {
  submitted.value = true;

  if (!validate()) {
    event?.preventDefault?.();
    event?.stopPropagation?.();

    nextTick(() => {
      const formElement = event?.currentTarget;

      const firstErrorEl = formElement?.querySelector('.is-invalid, :invalid') || document.querySelector('.is-invalid, :invalid');

      firstErrorEl?.scrollIntoView({
        behavior: 'smooth',
        block: 'center',
      });
    });

    return false;
  }

  // Validate option values

  if (form.attribute_type === 'options') {
    const hasEmptyOption = options.value.some((option) => !option.value?.trim());

    if (!options.value.length || hasEmptyOption) {
      toast.error('Please enter all attribute options.');

      return false;
    }
  }

  return true;
};

// --------------------------------------------------
// SAVE / UPDATE
// --------------------------------------------------

const saveMaster = async (event) => {
  submitted.value = true;

  if (!validateProductAttributeForm(event)) {
    return;
  }

  validated.value = true;

  btnLoading.value = true;

  try {
    const payload = {
      ...form,

      product_type_id: Number(form.product_type_id),

      attribute_values: form.attribute_type === 'options' ? options.value.map((option) => option.value.trim()) : [],
    };

    const response = await api.post('/product-attribite/save', payload);

    if (response.data.status) {
      toast.success(response.data.message || 'Saved successfully.');

      resetForm();

      await getMasters();
    } else {
      toast.error(response.data.message || 'Unable to save Product Attribute.');
    }
  } catch (error) {
    console.error('Save Product Attribute Error:', error);

    toast.error(error.response?.data?.message || 'Something went wrong.');
  } finally {
    btnLoading.value = false;
  }
};

// --------------------------------------------------
// DELETE
// --------------------------------------------------

const deleteMaster = (id) => {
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
      const response = await api.post('/product-attribite/destroy', {
        id: id,
      });

      if (response.data.status) {
        toast.success(response.data.message || 'Deleted successfully.');

        if (editingId.value === id) {
          resetForm();
        }

        await getMasters();
      } else {
        toast.error(response.data.message || 'Unable to delete record.');
      }
    } catch (error) {
      console.error('Delete Error:', error);

      toast.error(error.response?.data?.message || 'Unable to delete data.');
    }
  });
};

// --------------------------------------------------
// MOUNTED
// --------------------------------------------------

onMounted(async () => {
  breadcrumbs.value = ['Product Attribute'];

  await Promise.all([getProductTypes(), getMasters()]);
});
</script>

<template>
  <CRow>
    <!-- ================================================== -->
    <!-- PRODUCT ATTRIBUTE LISTING -->
    <!-- ================================================== -->

    <CCol :lg="12" :md="12" :sm="12">
      <CCard class="mb-4">
        <CCardHeader>
          <div class="d-flex justify-content-between align-items-center">
            <strong>Product Attribute Lists</strong>

            <CButton color="primary" @click="addNew">
              <CIcon :icon="cilPlus" class="me-1" />
              Add New
            </CButton>
          </div>
        </CCardHeader>

        <CCardBody>
          <!-- FILTERS -->

          <CCard class="filter-card mb-4">
            <CCardBody class="py-4">
              <div class="row g-3 align-items-end">
                <!-- PRODUCT TYPE FILTER -->

                <div class="col-lg-3 col-md-6">
                  <label class="form-label"> Product Type </label>

                  <Select
                    v-model="filters.product_type_id"
                    :options="product_type_lists"
                    optionLabel="name"
                    optionValue="id"
                    placeholder="All Product Types"
                    showClear
                    filter
                    class="w-100" />
                </div>

                <!-- KEYWORD -->

                <div class="col-lg-3 col-md-6">
                  <label class="form-label"> Search </label>

                  <input
                    type="text"
                    class="form-control"
                    v-model="filters.keyword"
                    placeholder="Search by keyword"
                    @keyup.enter="searchFilters" />
                </div>

                <!-- ATTRIBUTE TYPE -->

                <div class="col-lg-2 col-md-6">
                  <label class="form-label"> Attribute Type </label>

                  <CFormSelect v-model="filters.attribute_type">
                    <option :value="null">All Types</option>

                    <option value="text">Text</option>

                    <option value="options">Options</option>
                  </CFormSelect>
                </div>

                <!-- SEARCH -->

                <div class="col-lg-2 col-md-6">
                  <CButton color="primary" class="w-100 py-2" @click="searchFilters">
                    <CIcon :icon="cilSearch" class="me-2" />

                    Search
                  </CButton>
                </div>

                <!-- RESET -->

                <div class="col-lg-2 col-md-6">
                  <CButton color="light" class="w-100 py-2 border" @click="resetFilters">
                    <CIcon :icon="cilReload" class="me-2" />

                    Reset
                  </CButton>
                </div>
              </div>
            </CCardBody>
          </CCard>

          <!-- DATA TABLE -->

          <div class="card">
            <DataTable
              :value="masters"
              dataKey="id"
              lazy
              paginator
              :first="lazyParams.first"
              :rows="lazyParams.rows"
              :totalRecords="totalRecords"
              :loading="loading"
              :rowsPerPageOptions="[10, 25, 50, 100]"
              paginatorTemplate="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink RowsPerPageDropdown CurrentPageReport"
              currentPageReportTemplate="Showing {first} to {last} of {totalRecords} records"
              responsiveLayout="scroll"
              @page="onPage">
              <template #empty>
                <div class="text-center py-4">No records found.</div>
              </template>

              <template #loading>
                <CSpinner />
              </template>

              <!-- SERIAL NUMBER -->

              <Column header="#" style="width: 70px">
                <template #body="{ index }">
                  {{ lazyParams.first + index + 1 }}
                </template>
              </Column>

              <!-- PRODUCT TYPE -->

              <Column header="Product Type" style="min-width: 160px">
                <template #body="{ data }">
                  {{ getProductTypeName(data) }}
                </template>
              </Column>

              <!-- ATTRIBUTE NAME -->

              <Column header="Attribute Name" field="name" style="min-width: 180px" />

              <!-- ATTRIBUTE TYPE -->

              <Column header="Type">
                <template #body="{ data }">
                  <Tag
                    :severity="data.attribute_type === 'options' ? 'primary' : 'secondary'"
                    :value="data.attribute_type === 'options' ? 'Options' : 'Text'" />
                </template>
              </Column>

              <!-- OPTIONS -->

              <Column header="Options" style="min-width: 300px; max-width: 400px">
                <template #body="{ data }">
                  <div v-if="data.attribute_type === 'options'" class="attribute-options">
                    <template v-if="Array.isArray(data.attribute_values)">
                      <CChip
                        v-for="(option, idx) in data.attribute_values"
                        :key="idx"
                        variant="outline"
                        color="primary"
                        class="attribute-option-chip">
                        {{ option }}
                      </CChip>
                    </template>

                    <span v-else-if="data.attribute_values" class="attribute-option-text">
                      {{ data.attribute_values }}
                    </span>

                    <span v-else class="text-muted"> - </span>
                  </div>

                  <span v-else class="text-muted"> - </span>
                </template>
              </Column>

              <!-- SORT ORDER -->

              <Column header="Sort Order" field="sort_order" style="width: 110px" />

              <!-- ACTION -->

              <Column header="Action" style="min-width: 120px">
                <template #body="{ data }">
                  <CButton color="warning" variant="outline" size="sm" class="me-2" @click="editMaster(data)">
                    <CIcon :icon="cilPencil" />
                  </CButton>

                  <CButton color="danger" variant="outline" size="sm" @click="deleteMaster(data.id)">
                    <CIcon :icon="cilTrash" />
                  </CButton>
                </template>
              </Column>
            </DataTable>
          </div>
        </CCardBody>
      </CCard>
    </CCol>

    <!-- ================================================== -->
    <!-- ADD / EDIT FORM -->
    <!-- ================================================== -->

    <CCol :lg="12" :md="12" :sm="12" ref="formSection">
      <CCard class="mb-4">
        <CCardHeader>
          <div class="d-flex justify-content-between align-items-center">
            <strong>
              {{ editMode ? 'Edit Product Attribute' : 'Add Product Attribute' }}
            </strong>

            <CButton v-if="editMode" color="secondary" variant="outline" size="sm" @click="addNew">
              <CIcon :icon="cilX" class="me-1" />

              New
            </CButton>
          </div>
        </CCardHeader>

        <CCardBody>
          <CForm class="row g-3 needs-validation" novalidate :validated="validated" @submit.prevent="saveMaster">
            <!-- ====================================== -->
            <!-- PRODUCT TYPE -->
            <!-- ====================================== -->

            <CCol :md="12">
              <CFormLabel>
                Product Type

                <span class="text-danger">*</span>
              </CFormLabel>

              <Select
                v-model="form.product_type_id"
                :options="product_type_lists"
                optionLabel="name"
                optionValue="id"
                placeholder="Select Product Type"
                class="w-100"
                :class="{
                  'p-invalid': submitted && isInvalid('product_type_id'),
                }"
                @change="validateField('product_type_id')" />

              <CFormFeedback v-if="submitted && isInvalid('product_type_id')" invalid> Please select Product Type. </CFormFeedback>
            </CCol>

            <!-- ====================================== -->
            <!-- ATTRIBUTE NAME -->
            <!-- ====================================== -->

            <CCol :md="12">
              <CFormLabel>
                Attribute Name

                <span class="text-danger">*</span>
              </CFormLabel>

              <input
                v-model.trim="form.name"
                type="text"
                class="form-control"
                :class="{
                  'is-invalid': submitted && isInvalid('name'),
                }"
                @input="validateField('name')" />

              <CFormFeedback invalid> Please provide Attribute Name. </CFormFeedback>
            </CCol>

            <!-- ====================================== -->
            <!-- ATTRIBUTE TYPE -->
            <!-- ====================================== -->

            <CCol :md="12">
              <CFormLabel>
                Attribute Type

                <span class="text-danger">*</span>
              </CFormLabel>

              <select
                v-model="form.attribute_type"
                class="form-select"
                :class="{
                  'is-invalid': submitted && isInvalid('attribute_type'),
                }"
                @change="handleAttributeTypeChange">
                <option :value="null">Select Attribute Type</option>

                <option value="text">Text</option>

                <option value="options">Options</option>
              </select>

              <CFormFeedback invalid> Please select Attribute Type. </CFormFeedback>
            </CCol>

            <!-- ====================================== -->
            <!-- ATTRIBUTE OPTIONS -->
            <!-- ====================================== -->

            <CCol v-if="form.attribute_type === 'options'" :md="12">
              <div class="border rounded p-3 bg-light">
                <!-- OPTIONS HEADER -->

                <div class="d-flex justify-content-between align-items-center mb-3">
                  <div>
                    <strong> Attribute Options </strong>

                    <div class="small text-muted">Add all available values for this attribute.</div>
                  </div>

                  <CButton type="button" color="primary" size="sm" @click="addOption">
                    <CIcon :icon="cilPlus" class="me-1" />

                    Add Option
                  </CButton>
                </div>

                <!-- OPTIONS LIST -->

                <div v-for="(option, index) in options" :key="index" class="mb-2">
                  <div class="input-group">
                    <span class="input-group-text">
                      {{ index + 1 }}
                    </span>

                    <input
                      v-model.trim="option.value"
                      type="text"
                      class="form-control"
                      :class="{
                        'is-invalid': submitted && !option.value?.trim(),
                      }"
                      required
                      :placeholder="`Enter option ${index + 1}`" />

                    <button v-if="options.length > 1" type="button" class="btn btn-outline-danger" @click="removeOption(index)">
                      <CIcon :icon="cilTrash" />
                    </button>
                  </div>

                  <div v-if="submitted && !option.value?.trim()" class="text-danger small mt-1">This field is required.</div>
                </div>

                <!-- EMPTY OPTIONS -->

                <div v-if="!options.length" class="text-center text-muted py-2">No options added.</div>
              </div>
            </CCol>

            <!-- ====================================== -->
            <!-- SORT ORDER -->
            <!-- ====================================== -->

            <CCol :md="12">
              <CFormLabel>
                Sort Order

                <span class="text-danger">*</span>
              </CFormLabel>

              <input
                v-model.number="form.sort_order"
                type="number"
                min="0"
                class="form-control"
                :class="{
                  'is-invalid': submitted && isInvalid('sort_order'),
                }"
                @input="validateField('sort_order')"
                required />

              <CFormFeedback invalid> Please provide a Sort Order. </CFormFeedback>
            </CCol>

            <!-- ====================================== -->
            <!-- BUTTONS -->
            <!-- ====================================== -->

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
