document.addEventListener('DOMContentLoaded', function() {
    // Update cart count in navbar
    function updateCartCount(count) {
        const cartCountElements = document.querySelectorAll('.cart-count');
        cartCountElements.forEach(el => {
            el.textContent = count;
            el.style.display = count > 0 ? 'flex' : 'none';
        });
    }

    // Handle add to cart forms
    document.querySelectorAll('form[action="add-to-cart.php"]').forEach(form => {
        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const button = form.querySelector('button[type="submit"]');
            const originalText = button.textContent;
            
            // Disable button and show loading state
            button.disabled = true;
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Adding...';
            
            try {
                const formData = new FormData(form);
                const response = await fetch('add-to-cart.php', {
                    method: 'POST',
                    body: formData
                });
                
                // First get the response text
                const responseText = await response.text();
                let data;
                
                try {
                    data = JSON.parse(responseText);
                } catch (e) {
                    console.error('Invalid JSON:', responseText);
                    throw new Error('Server returned invalid response');
                }
                
                if (!data.success) {
                    throw new Error(data.message || 'Failed to add to cart');
                }
                
                // Update UI
                updateCartCount(data.count);
                button.innerHTML = '<i class="fas fa-check"></i> Added!';
                button.style.backgroundColor = '#4CAF50';
                
                // Reset button after 2 seconds
                setTimeout(() => {
                    button.textContent = originalText;
                    button.style.backgroundColor = '';
                    button.disabled = false;
                }, 2000);
                
            } catch (error) {
                console.error('Error:', error);
                
                // Show error state
                button.innerHTML = '<i class="fas fa-times"></i> Error';
                button.style.backgroundColor = '#F44336';
                
                // Show error message
                alert(error.message || 'Failed to add item to cart. Please try again.');
                
                // Reset button after 3 seconds
                setTimeout(() => {
                    button.textContent = originalText;
                    button.style.backgroundColor = '';
                    button.disabled = false;
                }, 3000);
            }
        });
    });
});