import api from '@/services/axios';

// Add product to cart
export const addCartItem = async (payload) => {
  const response = await api.post('/cart/add', {
    product_id: Number(payload.product_id),
    quantity: Number(payload.quantity || 1),
    variant_id: payload.variant_id ? Number(payload.variant_id) : null,
  });

  return response.data;
};

// Get cart listing
export const getCartItems = async () => {
  const response = await api.post('/cart');

  return response.data;
};
export const removeCartItem = async (payload) => {
  const response = await api.post('/cart/remove', { cart_id: payload?.cart_id });

  return response.data;
};
