import { reactive } from 'vue';

import { addCartItem, getCartItems, removeCartItem } from '@/services/cartService';

// ==========================================
// GLOBAL CART STATE
// ==========================================

export const cartState = reactive({
  cartItems: [],
  cartCount: 0,
  totalUnits: 0,
  loading: false,
  fetching: false,
});

let pendingAdds = 0;

// ==========================================
// CART STORE
// ==========================================

export const useCartStore = () => {
  // ------------------------------------------
  // GET CART
  // ------------------------------------------

  const fetchCart = async () => {
    if (cartState.fetching) return;

    cartState.fetching = true;

    try {
      const response = await getCartItems();

      if (response?.status) {
        const items = Array.isArray(response.data) ? response.data : [];

        cartState.cartItems = items;

        // Number of distinct cart entries
        cartState.cartCount = Number(response.total_items ?? items.length);

        // Total quantity of all products
        cartState.totalUnits = items.reduce((total, item) => total + Number(item.quantity || 0), 0);
      }

      return response;
    } catch (error) {
      console.error('Fetch cart error:', error);
      throw error;
    } finally {
      cartState.fetching = false;
    }
  };

  // ------------------------------------------
  // FETCH CART COUNT
  // ------------------------------------------

  const fetchCartCount = async () => {
    return await fetchCart();
  };

  // ------------------------------------------
  // ADD TO CART
  // ------------------------------------------

  const addToCart = async (product) => {
    pendingAdds++;
    cartState.loading = true;

    try {
      const response = await addCartItem({
        product_id: product.product_id,
        quantity: product.quantity || 1,
        variant_id: product.variant_id || null,
      });

      if (!response?.status) {
        throw new Error(response?.message || 'Unable to add product.');
      }

      // Refresh global cart state
      await fetchCart();

      return response;
    } catch (error) {
      console.error('Add to cart error:', error);
      throw error;
    } finally {
      pendingAdds--;
      cartState.loading = pendingAdds > 0;
    }
  };

  // ------------------------------------------
  // REMOVE FROM CART
  // ------------------------------------------

  const removeFromCart = async (cartId) => {
    try {
      const response = await removeCartItem({
        cart_id: cartId,
      });

      if (!response?.status) {
        throw new Error(response?.message || 'Unable to remove product.');
      }

      // Refresh global cart state
      await fetchCart();

      return response;
    } catch (error) {
      console.error('Remove cart error:', error);
      throw error;
    }
  };

  return {
    cartState,
    addToCart,
    fetchCart,
    fetchCartCount,
    removeFromCart,
  };
};
