<?php
// user/views/home.php
session_start();
$active_menu = 'home';
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home | Organic Food Shop Nepal</title>
    <link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/css/style.css">
    <style>
        :root {
            --green: #4CAF50;
            --brown: #795548;
            --cream: #FFF8E1;
        }
        body {
            background: var(--cream);
            margin: 0;
            font-family: 'Lato', 'Merriweather', Arial, sans-serif;
            color: #333;
        }
        /* Hero Section */
        .hero {
            background: linear-gradient(90deg, #4CAF50 60%, #FFF8E1 100%);
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            padding: 2.5rem 1rem 2rem 1rem;
            min-height: 320px;
        }
        .hero-content {
            flex: 1 1 350px;
            min-width: 280px;
            color: #fff;
            padding: 1rem 2rem;
        }
        .hero-content h1 {
            font-size: 2.7rem;
            font-family: 'Merriweather', serif;
            margin: 0 0 1rem 0;
            color: #FFF8E1;
            text-shadow: 0 2px 8px #0002;
        }
        .hero-content p {
            font-size: 1.3rem;
            color: #FFF8E1;
            margin-bottom: 1.5rem;
        }
        .hero-content .hero-btn {
            background: #FFF8E1;
            color: #4CAF50;
            border: none;
            padding: 0.8rem 2.2rem;
            border-radius: 6px;
            font-size: 1.1rem;
            font-weight: bold;
            cursor: pointer;
            transition: background 0.2s, color 0.2s;
            box-shadow: 0 2px 8px #0001;
        }
        .hero-content .hero-btn:hover {
            background: #388E3C;
            color: #FFF8E1;
        }
        .hero-img {
            flex: 1 1 320px;
            min-width: 220px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .hero-img img {
            max-width: 340px;
            width: 100%;
            border-radius: 18px;
            box-shadow: 0 4px 24px #4CAF5040;
            background: #fff;
        }
        /* Product Grid */
        section.products-section {
            max-width: 1200px;
            margin: 2.5rem auto;
            padding: 0 1rem;
        }
        .products-title {
            color: var(--green);
            font-family: 'Merriweather', serif;
            font-size: 2rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }
        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 2rem;
        }
        .product-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px #0001;
            padding: 1.2rem 1rem 1.5rem 1rem;
            text-align: center;
            transition: box-shadow 0.2s, transform 0.2s;
            position: relative;
        }
        .product-card:hover {
            box-shadow: 0 6px 24px #4CAF5040;
            transform: translateY(-6px) scale(1.03);
        }
        .product-card img {
            width: 100%;
            max-width: 140px;
            height: 110px;
            object-fit: cover;
            border-radius: 8px;
            margin-bottom: 0.7rem;
            background: #eee;
        }
        .product-name {
            font-weight: bold;
            color: var(--green);
            font-size: 1.1rem;
            margin: 0.5rem 0 0.2rem 0;
        }
        .product-desc {
            font-size: 0.98em;
            color: #795548;
            margin-bottom: 0.5rem;
        }
        .product-price {
            color: #E53935;
            font-size: 1.1em;
            margin: 0.5rem 0 0.7rem 0;
        }
        .add-cart-btn {
            background: var(--green);
            color: var(--cream);
            border: none;
            padding: 0.5rem 1.2rem;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
            font-size: 1em;
            transition: background 0.2s, color 0.2s;
        }
        .add-cart-btn:hover {
            background: #388E3C;
            color: #FFF8E1;
        }
        @media (max-width: 900px) {
            .hero { flex-direction: column; text-align: center; }
            .hero-content, .hero-img { padding: 0.5rem 0; }
            .products-section { padding: 0 0.2rem; }
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/partials/navbar.php'; ?>
    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-content">
            <h1>Fresh Organic Foods from Nepal</h1>
            <p>Eat healthy, live healthy. Sourced directly from Nepali farmers to your doorstep.</p>
            <a href="shop.php"><button class="hero-btn">Shop Now</button></a>
        </div>
        <div class="hero-img">
            <img src="https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=600&q=80" alt="Organic Food Nepal Hero">
        </div>
    </section>
    <!-- Products Grid Section -->
    <section class="products-section">
        <div class="products-title">Featured Organic Products</div>
        <div class="products-grid">
            <!-- Dummy Product Cards -->
            <div class="product-card">
                <img src="https://images.unsplash.com/photo-1465101046530-73398c7f28ca?auto=format&fit=crop&w=400&q=80" alt="Organic Tomato">
                <div class="product-name">Organic Tomato</div>
                <div class="product-desc">Juicy, fresh, and pesticide-free tomatoes from Chitwan.</div>
                <div class="product-price">रु 80.00 / kg</div>
                <button class="add-cart-btn">Add to Cart</button>
            </div>
            <div class="product-card">
                <img src="https://images.unsplash.com/photo-1502741338009-cac2772e18bc?auto=format&fit=crop&w=400&q=80" alt="Organic Carrot">
                <div class="product-name">Organic Carrot</div>
                <div class="product-desc">Crunchy carrots rich in vitamins, grown in Pokhara.</div>
                <div class="product-price">रु 60.00 / kg</div>
                <button class="add-cart-btn">Add to Cart</button>
            </div>
            <div class="product-card">
                <img src="https://images.unsplash.com/photo-1519864600265-abb23847ef2c?auto=format&fit=crop&w=400&q=80" alt="Organic Milk">
                <div class="product-name">Organic Milk</div>
                <div class="product-desc">Pure, fresh milk from grass-fed cows in Lalitpur.</div>
                <div class="product-price">रु 120.00 / L</div>
                <button class="add-cart-btn">Add to Cart</button>
            </div>
            <div class="product-card">
                <img src="https://images.unsplash.com/photo-1506089676908-3592f7389d4d?auto=format&fit=crop&w=400&q=80" alt="Organic Rice">
                <div class="product-name">Organic Rice</div>
                <div class="product-desc">Aromatic, long-grain rice grown in the Terai region.</div>
                <div class="product-price">रु 150.00 / kg</div>
                <button class="add-cart-btn">Add to Cart</button>
            </div>
            <div class="product-card">
                <img src="https://images.unsplash.com/photo-1464226184884-fa280b87c399?auto=format&fit=crop&w=400&q=80" alt="Organic Apple">
                <div class="product-name">Organic Apple</div>
                <div class="product-desc">Crisp, sweet apples handpicked from Mustang orchards.</div>
                <div class="product-price">रु 200.00 / kg</div>
                <button class="add-cart-btn">Add to Cart</button>
            </div>
            <div class="product-card">
                <img src="https://images.unsplash.com/photo-1505250469679-203ad9ced0cb?auto=format&fit=crop&w=400&q=80" alt="Organic Spinach">
                <div class="product-name">Organic Spinach</div>
                <div class="product-desc">Fresh, iron-rich spinach leaves from Kathmandu valley.</div>
                <div class="product-price">रु 50.00 / bunch</div>
                <button class="add-cart-btn">Add to Cart</button>
            </div>
        </div>
    </section>
    <!-- Minimal JS for button ripple effect (optional) -->
    <script>
    // Add a simple ripple effect to Add to Cart buttons
    document.querySelectorAll('.add-cart-btn').forEach(btn => {
        btn.addEventListener('click', function(e) {
            <?php if (!isset($_SESSION['user'])): ?>
            window.location.href = 'login.php';
            <?php else: ?>
            alert('Added to cart!'); // Replace with AJAX logic if using real products
            <?php endif; ?>
        });
    });
    </script>
</body>
</html> 