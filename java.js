// ===============================
// GLOBAL VARIABLES & STATE
// ===============================
let cart = [];
let products = [];
let cartCount = 0;
let cartTotal = 0;

// ===============================
// DOM CONTENT LOADED
// ===============================
$(document).ready(function() {
    // Load HTML products first
    initializeProducts();
    initializeEventListeners();
    updateCartDisplay();
    updateProductStats();
    setupFilterButtons();

    // Load DB products
    loadProductsFromDB().done(function() {
        loadCartFromStorage();
        updateCartDisplay();
    });
});

// ===============================
// PRODUCT INITIALIZATION
// ===============================
function initializeProducts() {
    $('.product-card').each(function(index) {
        const $card = $(this);
        const product = {
            id: index + 1,
            element: $card,
            name: $card.find('h3').text(),
            category: $card.data('category'),
            price: parseFloat($card.find('.price').text().replace('$', '').replace(',', '')),
            specs: $card.find('.specs').text(),
            imgText: $card.find('.product-img').data('img') || 
                     $card.find('h3').text().split(' ').slice(0, 2).join(' '),
            colors: $card.find('.product-img').css('background-image')
        };
        products.push(product);

        // Add data-id attribute
        $card.attr('data-id', product.id);
    });
}

// ===============================
// LOAD PRODUCTS FROM DATABASE USING AJAX
// ===============================
function loadProductsFromDB() {
    return $.ajax({
        url: 'get_products.php',
        method: 'GET',
        dataType: 'json'
    })
    .done(function(data) {
        if (data && data.success && data.products.length > 0) {
            $.each(data.products, function(index, p) {
                addProductToGrid(p);
            });
            updateProductStats();
        }
    })
    .fail(function(jqXHR, textStatus, errorThrown) {
        console.warn('DB not available, using HTML products only', textStatus, errorThrown);
    });
}

function addProductToGrid(p) {
    // Create new product ID that doesn't conflict with existing ones
    const newId = products.length > 0 ? Math.max(...products.map(p => p.id)) + 1 : 1;
    
    const productCard = $('<div>', {
        class: 'product-card',
        'data-category': p.category,
        'data-id': newId
    });
    
    const productHTML = `
        <div class="product-img" data-img="${p.imgText}" style="background: linear-gradient(45deg, ${p.color1}, ${p.color2});">
            ${p.imgText}
        </div>
        <div class="product-info">
            <h3>${p.name}</h3>
            <p class="specs">${p.specs}</p>
            <div class="price">$${parseFloat(p.price).toFixed(2)}</div>
            <button class="add-cart">Add to Cart</button>
        </div>
    `;
    
    productCard.html(productHTML);
    $('#productGrid').append(productCard);

    // Add to products array
    const newProduct = {
        id: newId,
        element: productCard,
        name: p.name,
        category: p.category,
        price: parseFloat(p.price),
        specs: p.specs,
        imgText: p.imgText,
        colors: `linear-gradient(45deg, ${p.color1}, ${p.color2})`
    };
    products.push(newProduct);
}

// ===============================
// EVENT LISTENERS SETUP WITH JQUERY
// ===============================
function initializeEventListeners() {
    // Filter buttons
    $('.filter-btn').on('click', function() {
        filterProducts($(this).data('filter'));
        updateActiveFilter($(this));
    });
    
    // Add to Cart buttons (event delegation)
    $('#productGrid').on('click', '.add-cart', function(e) {
        e.stopPropagation();
        const $productCard = $(this).closest('.product-card');
        addToCart($productCard);
    });
    
    // Cart buttons
    $('#openCart').on('click', openCart);
    $('#closeCart').on('click', closeCart);
    $('#clearCart').on('click', clearCart);
    
    // Buy cart button
    $('#buyCart').on('click', function() {
        if (cart.length === 0) {
            alert('🛒 Your cart is empty!');
            return;
        }
        
        const total = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        
        // Collect customer information
        const name = prompt('Enter your name:');
        if (!name) return;
        
        const location = prompt('Enter your location:');
        if (!location) return;
        
        const phone = prompt('Enter your phone number:');
        if (!phone) return;
        
        // Prepare order data
        const orderData = {
            customer_name: name,
            customer_location: location,
            customer_phone: phone,
            items: cart,
            total: total
        };
        
        // Send order to server using AJAX
        $.ajax({
            url: 'process_order.php',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(orderData),
            dataType: 'json'
        })
        .done(function(data) {
            if (data.success) {
                alert(`✅ Order placed successfully!\nOrder ID: ${data.order_id}\n\nThank you for your purchase, ${name}!`);
                cart = [];
                updateCartDisplay();
                saveCartToStorage();
                closeCart();
            } else {
                alert('❌ Failed to place order: ' + data.message);
            }
        })
        .fail(function() {
            alert('❌ Network error. Please try again.');
        });
    });
    
    // Admin login button
    $('#openLogin').on('click', function() {
        $('#loginModal').css('display', 'block');
        $('body').css('overflow', 'hidden');
    });
    
    // Close modal buttons
    $('.close-modal').on('click', function() {
        $(this).closest('.modal').css('display', 'none');
        $('body').css('overflow', 'auto');
    });
    
    // Modal close on outside click
    $(window).on('click', function(e) {
        if ($(e.target).hasClass('modal')) {
            $(e.target).css('display', 'none');
            $('body').css('overflow', 'auto');
        }
    });
    
    // Login form
    $('#loginForm').on('submit', function(e) {
        e.preventDefault();
        handleLogin();
    });
    
    // Admin panel buttons
    $('#addProductBtn').on('click', function() {
        $('#loginModal').css('display', 'none');
        $('#addProductModal').css('display', 'block');
    });
    
    $('#refreshProductsBtn').on('click', function() {
        location.reload();
    });
    
    $('#logoutBtn').on('click', logoutAdmin);
    
    // Add product form
    const addProductForm = $('#addProductForm');
    if (addProductForm.length) {
        // Live preview updates
        const previewFields = ['productName', 'productSpecs', 'productPrice', 'color1', 'color2', 'productImageText'];
        previewFields.forEach(fieldId => {
            const $field = $('#' + fieldId);
            if ($field.length) {
                $field.on('input', updateProductPreview);
            }
        });
        
        // Form submission
        addProductForm.on('submit', function(e) {
            e.preventDefault();
            addNewProduct();
        });
    }
    
    // NAVIGATION LINKS
    $('nav a').on('click', function(e) {
        e.preventDefault();
        const href = $(this).attr('href');
        
        // Handle cart link
        if (href === '#cart') {
            openCart();
            return;
        }
        
        // Handle home link
        if (href === '#home') {
            $('html, body').animate({ scrollTop: 0 }, 600);
            return;
        }
        
        // Handle category links
        const categoryMap = {
            '#cpus': 'cpu',
            '#gpus': 'gpu',
            '#mobo': 'mobo',
            '#ram': 'ram',
            '#ssd': 'ssd',
            '#psu': 'psu',
            '#cases': 'case',
            '#laptops': 'laptop',
            '#monitors': 'monitor'
        };
        
        if (categoryMap[href]) {
            const category = categoryMap[href];
            filterProducts(category);
            
            const $filterBtn = $(`.filter-btn[data-filter="${category}"]`);
            if ($filterBtn.length) {
                updateActiveFilter($filterBtn);
            }
            
            const $productsSection = $('.products');
            if ($productsSection.length) {
                $('html, body').animate({
                    scrollTop: $productsSection.offset().top - 80
                }, 600);
            }
        }
    });
}

// ===============================
// PRODUCT FILTERING
// ===============================
function setupFilterButtons() {
    $('.filter-btn').on('click', function() {
        filterProducts($(this).data('filter'));
        updateActiveFilter($(this));
    });
}

function filterProducts(category) {
    // Remove active class from all buttons
    $('.filter-btn').removeClass('active');
    
    // Add active class to the correct filter button
    $(`.filter-btn[data-filter="${category}"]`).addClass('active');
    
    // Show/hide products based on filter
    $('.product-card').each(function() {
        const $card = $(this);
        if (category === 'all' || $card.data('category') === category) {
            $card.css({
                display: 'block',
                opacity: '1'
            });
        } else {
            $card.css({
                display: 'none',
                opacity: '0'
            });
        }
    });
}

function updateActiveFilter($activeBtn) {
    $('.filter-btn').removeClass('active');
    $activeBtn.addClass('active');
}

// ===============================
// CART FUNCTIONALITY
// ===============================
function addToCart($productCard) {
    const productId = parseInt($productCard.data('id'));
    const product = products.find(p => p.id === productId);
    
    if (!product) return;
    
    const existingItem = cart.find(item => item.id === productId);
    
    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({
            ...product,
            quantity: 1
        });
    }
    
    updateCartDisplay();
    saveCartToStorage();
    alert(`${product.name} added to cart!`);
    animateCartButton();
}

function removeFromCart(productId) {
    cart = cart.filter(item => item.id !== productId);
    updateCartDisplay();
    saveCartToStorage();
    alert('Item removed from cart');
}

function updateCartDisplay() {
    cartCount = cart.reduce((total, item) => total + item.quantity, 0);
    cartTotal = cart.reduce((total, item) => total + (item.price * item.quantity), 0);
    
    // Update cart UI
    $('#cartLink').text(`Cart (${cartCount})`);
    $('#openCart').text(`🛒 Open Cart (${cartCount})`);
    $('#cartItemCount').text(`${cartCount} ${cartCount === 1 ? 'item' : 'items'}`);
    $('#cartSubtotal').text(`$${cartTotal.toFixed(2)}`);
    $('#cartTotal').html(`<strong>$${cartTotal.toFixed(2)}</strong>`);
    
    // Update cart items list
    const $cartItemsContainer = $('#cartItems');
    if (!$cartItemsContainer.length) return;
    
    $cartItemsContainer.empty();
    
    if (cart.length === 0) {
        $cartItemsContainer.html('<li class="empty-cart">Your cart is empty</li>');
        return;
    }
    
    cart.forEach(item => {
        const $li = $('<li>', { class: 'cart-item' });
        $li.html(`
            <div class="cart-item-info">
                <div class="cart-item-name">${item.name}</div>
                <div class="cart-item-specs">${item.specs}</div>
                <div class="cart-item-price">$${item.price.toFixed(2)} × ${item.quantity}</div>
            </div>
            <div class="cart-item-actions">
                <button class="cart-item-remove" data-id="${item.id}">×</button>
            </div>
        `);
        $cartItemsContainer.append($li);
    });
    
    // Add event listeners to remove buttons
    $('.cart-item-remove').on('click', function() {
        const productId = parseInt($(this).data('id'));
        removeFromCart(productId);
    });
}

function openCart() {
    $('#cartSidebar').css('right', '0');
    $('body').css('overflow', 'hidden');
}

function closeCart() {
    $('#cartSidebar').css('right', '-400px');
    $('body').css('overflow', 'auto');
}

function clearCart() {
    if (cart.length === 0) {
        alert('Cart is already empty!');
        return;
    }
    
    if (confirm('Are you sure you want to clear your cart?')) {
        cart = [];
        updateCartDisplay();
        saveCartToStorage();
        alert('Cart cleared successfully!');
    }
}

// ===============================
// ADMIN FUNCTIONALITY
// ===============================
function handleLogin() {
    const username = $('#username').val();
    const password = $('#password').val();
    
    if (username === 'admin' && password === 'admin123') {
        $('#loginForm').css('display', 'none');
        $('#adminPanel').css('display', 'block');
        
        localStorage.setItem('adminLoggedIn', 'true');
        
        alert('Admin login successful!');
        
        setTimeout(() => {
            $('#loginModal').css('display', 'none');
            $('body').css('overflow', 'auto');
        }, 1500);
    } else {
        alert('Invalid username or password!');
    }
}

function logoutAdmin() {
    localStorage.removeItem('adminLoggedIn');
    $('#loginForm').css('display', 'block');
    $('#adminPanel').css('display', 'none');
    
    $('#username').val('');
    $('#password').val('');
    
    alert('Logged out successfully');
}

function updateProductPreview() {
    const name = $('#productName').val() || 'Product Name';
    const specs = $('#productSpecs').val() || 'Specifications';
    const price = $('#productPrice').val() || '0.00';
    const color1 = $('#color1').val();
    const color2 = $('#color2').val();
    const imgText = $('#productImageText').val() || name.split(' ').slice(0, 2).join(' ');
    
    // Update preview
    $('#previewName').text(name);
    $('#previewSpecs').text(specs);
    $('#previewPrice').text(`$${parseFloat(price).toFixed(2)}`);
    
    // Update preview image
    const $previewImg = $('#previewImg');
    if ($previewImg.length) {
        $previewImg.css('background', `linear-gradient(45deg, ${color1}, ${color2})`);
        $previewImg.text(imgText);
    }
}

function addNewProduct() {
    const name = $('#productName').val();
    const category = $('#productCategory').val();
    const price = parseFloat($('#productPrice').val());
    const specs = $('#productSpecs').val();
    const color1 = $('#color1').val();
    const color2 = $('#color2').val();
    const imgText = $('#productImageText').val() || name.split(' ').slice(0, 2).join(' ');
    
    if (!name || !category || !price || !specs) {
        alert('Please fill all required fields!');
        return;
    }
    
    // Create new product
    const newId = products.length > 0 ? Math.max(...products.map(p => p.id)) + 1 : 1;
    
    const $productCard = $('<div>', {
        class: 'product-card',
        'data-category': category,
        'data-id': newId
    });
    
    $productCard.html(`
        <div class="product-img" data-img="${imgText}" style="background: linear-gradient(45deg, ${color1}, ${color2});">
            ${imgText}
        </div>
        <div class="product-info">
            <h3>${name}</h3>
            <p class="specs">${specs}</p>
            <div class="price">$${price.toFixed(2)}</div>
            <button class="add-cart">Add to Cart</button>
        </div>
    `);
    
    $('#productGrid').append($productCard);
    
    const newProduct = {
        id: newId,
        element: $productCard,
        name: name,
        category: category,
        price: price,
        specs: specs,
        imgText: imgText,
        colors: `linear-gradient(45deg, ${color1}, ${color2})`
    };
    products.push(newProduct);
    
    // Save to database using AJAX
    $.ajax({
        url: 'save_product.php',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({
            name: name,
            category: category,
            price: price,
            specs: specs,
            imgText: imgText,
            color1: color1,
            color2: color2
        }),
        dataType: 'json'
    })
    .done(function(data) {
        if (!data.success) {
            console.error('DB save error:', data.error);
        }
    })
    .fail(function(jqXHR, textStatus, errorThrown) {
        console.error('Save failed:', textStatus, errorThrown);
    });
    
    $('#addProductForm')[0].reset();
    updateProductPreview();
    updateProductStats();
    alert(`${name} added successfully!`);
    
    $('#addProductModal').css('display', 'none');
    $('body').css('overflow', 'auto');
}

// ===============================
// HELPER FUNCTIONS
// ===============================
function updateProductStats() {
    const categories = ['cpu', 'gpu', 'mobo', 'ram', 'ssd', 'psu', 'case', 'laptop', 'monitor'];
    const stats = {};
    
    categories.forEach(cat => {
        stats[cat] = $(`.product-card[data-category="${cat}"]`).length;
    });
    
    const $statsContainer = $('.stats');
    if ($statsContainer.length) {
        const $statDivs = $statsContainer.find('div');
        if ($statDivs.length >= 4) {
            $statDivs.eq(0).text(`${stats.cpu || 0} CPUs`);
            $statDivs.eq(1).text(`${stats.gpu || 0} GPUs`);
            $statDivs.eq(2).text(`${stats.mobo || 0} Mobos`);
            $statDivs.eq(3).text(`${(stats.ram || 0) + (stats.ssd || 0) + (stats.psu || 0) + (stats.case || 0) + (stats.laptop || 0) + (stats.monitor || 0)} Extras`);
        }
    }
}

function loadCartFromStorage() {
    const savedCart = localStorage.getItem('pcPartsCart');
    if (!savedCart) return;

    try {
        const parsedCart = JSON.parse(savedCart);
        parsedCart.forEach(savedItem => {
            const product = products.find(p => p.id === savedItem.id);
            if (product) {
                cart.push({...product, quantity: savedItem.quantity || 1});
            }
        });
    } catch(e) {
        console.error('Error loading cart:', e);
    }
}

function saveCartToStorage() {
    const cartToSave = cart.map(item => ({
        id: item.id,
        quantity: item.quantity
    }));
    localStorage.setItem('pcPartsCart', JSON.stringify(cartToSave));
}

function animateCartButton() {
    const $cartBtn = $('#openCart');
    if ($cartBtn.length) {
        
        
        setTimeout(() => {
            
        }, 300);
    }
}

// ===============================
// CHECK FOR EXISTING ADMIN LOGIN
// ===============================
$(window).on('load', function() {
    if (localStorage.getItem('adminLoggedIn') === 'true') {
        $('#loginForm').css('display', 'none');
        $('#adminPanel').css('display', 'block');
    }
});

