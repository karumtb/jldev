<template>
  <div class="filter_box">
    <!-- FILTER HEADER -->
    <div class="filter_text">
      <h6>FILTERS</h6>
      <button type="button" @click="clearFilters">Clear All</button>
    </div>

    <!-- LOADING -->
    <div v-if="loading" class="filter-loading"><CSpinner /></div>

    <!-- ERROR -->
    <div v-else-if="errorMessage" class="filter-error">
      {{ errorMessage }}
      <button type="button" @click="fetchFilters" class="theme-btn mw-auto">Retry</button>
    </div>

    <!-- DYNAMIC ATTRIBUTES -->
    <template v-else>
      <div v-for="attribute in attributes" :key="attribute.attribute_id" class="priceList">
        <h4>{{ attribute.attribute_name }}</h4>

        <div v-for="value in attribute.attribute_values" :key="value">
          <label class="check_box">
            <input
              type="checkbox"
              class="checkBox"
              :value="value"
              :checked="isSelected(attribute.attribute_id, value)"
              @change="toggleAttribute(attribute, value, $event.target.checked)" />

            <span>{{ value }}</span>
          </label>
        </div>
      </div>

      <div v-if="attributes.length === 0" class="no-filters mt-4">No filters available.</div>
    </template>
  </div>
</template>

<script setup>
import { ref, watch, computed } from 'vue';
import { useRoute } from 'vue-router';
import api from '@/services/axios';
import { loadingStore } from '@/services/loading';

const emit = defineEmits(['attribute-change', 'clear']);

const route = useRoute();

const attributes = ref([]);
const loading = computed(() => loadingStore.loading);
const errorMessage = ref('');

const selectedAttributes = ref({});

let requestId = 0;

// Build request payload from URL
const buildPayload = () => {
  if (route.query.category) {
    return {
      search_field: 'category_id',
      slug: String(route.query.category),
    };
  }

  if (route.query.brand) {
    return {
      search_field: 'brand_id',
      slug: String(route.query.brand),
    };
  }

  return {};
};

// Fetch dynamic filters
const fetchFilters = async () => {
  const currentRequest = ++requestId;

  errorMessage.value = '';

  try {
    const payload = buildPayload();

    const response = await api.post('/product/variant', payload);

    if (currentRequest !== requestId) return;

    if (response.data.status) {
      attributes.value = response.data.data?.attributes || [];
    } else {
      attributes.value = [];
      errorMessage.value = response.data.message || 'Unable to load filters.';
    }
  } catch (error) {
    if (currentRequest !== requestId) return;

    console.error('Filter API Error:', error);

    attributes.value = [];

    errorMessage.value = error.response?.data?.message || 'Unable to load product filters.';
  }
};

// Check selected value
const isSelected = (attributeId, value) => {
  return (selectedAttributes.value[attributeId] || []).includes(value);
};

// Select / unselect attribute value
const toggleAttribute = (attribute, value, checked) => {
  const attributeId = attribute.attribute_id;

  const currentValues = [...(selectedAttributes.value[attributeId] || [])];

  if (checked) {
    if (!currentValues.includes(value)) {
      currentValues.push(value);
    }
  } else {
    const index = currentValues.indexOf(value);

    if (index !== -1) {
      currentValues.splice(index, 1);
    }
  }

  const updated = {
    ...selectedAttributes.value,
  };

  if (currentValues.length) {
    updated[attributeId] = currentValues;
  } else {
    delete updated[attributeId];
  }

  selectedAttributes.value = updated;

  emitAttributeChange();
};

// Emit selected filters
const emitAttributeChange = () => {
  emit('attribute-change', {
    attributes: Object.entries(selectedAttributes.value).map(([attributeId, values]) => ({
      attribute_id: Number(attributeId),
      values,
    })),
  });
};

// Clear all filters
const clearFilters = () => {
  selectedAttributes.value = {};

  emit('clear');
  emitAttributeChange();
};

// Reload when category or brand changes
watch(
  () => [route.query.category, route.query.brand],
  () => {
    selectedAttributes.value = {};
    fetchFilters();
  },
  { immediate: true }
);
</script>
