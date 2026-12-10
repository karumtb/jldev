import { reactive } from 'vue';

import { addCartItem, getCartItems } from '@/services/cartService';

export const cartState = reactive({
  cartItems: [],
  cartCount: 0,
  loading: false,
  fetching: false,
});

export const useCartStore = () => {
  // ------------------------------------------
  // GET CART
  // ------------------------------------------

  const fetchCart = async () => {
    cartState.fetching = true;

    try {
      const response = await getCartItems();

      if (response.status) {
        cartState.cartItems = response.data || [];
        cartState.cartCount = Number(response.total_items || 0);
      }

      return response;
    } finally {
      cartState.fetching = false;
    }
  };

  // ------------------------------------------
  // ADD TO CART
  // ------------------------------------------

  const addToCart = async (product) => {
    if (cartState.loading) return;

    cartState.loading = true;

    try {
      const response = await addCartItem({
        product_id: product.product_id,
        quantity: product.quantity || 1,
        variant_id: product.variant_id || null,
      });

      if (!response.status) {
        throw new Error(response.message || 'Unable to add product.');
      }

      // Refresh cart from database
      await fetchCart();

      return response;
    } finally {
      cartState.loading = false;
    }
  };

  return {
    cartState,
    addToCart,
    fetchCart,
  };
};
