// JavaScript for simple interactivity on the eCommerce site

// Update total price in cart when quantity changes
function updateCartItemTotal(input) {
  const quantity = parseInt(input.value, 10);
  const price = parseFloat(input.dataset.price);
  const row = input.closest('tr');
  const totalCell = row.querySelector('.item-total');
  const newTotal = (quantity * price).toFixed(2);
  totalCell.textContent = newTotal;
  updateCartSummary();
}

// Recalculate cart summary (subtotal and grand total)
function updateCartSummary() {
  let subtotal = 0;
  document.querySelectorAll('.item-total').forEach(cell => {
    subtotal += parseFloat(cell.textContent);
  });
  document.getElementById('cart-subtotal').textContent = subtotal.toFixed(2);
  // In this example we ignore discounts and shipping for simplicity
  document.getElementById('cart-grand-total').textContent = subtotal.toFixed(2);
}

// Toggle wishlist state on product cards
function toggleWishlist(button) {
  button.classList.toggle('active');
  if (button.classList.contains('active')) {
    button.innerHTML = '<i class="fas fa-heart text-danger"></i>';
  } else {
    button.innerHTML = '<i class="far fa-heart"></i>';
  }
}