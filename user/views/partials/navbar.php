<!--
  Responsive Organic Food Shop Navbar
  - Sticky, collapsible, dropdowns, animated
  - Colors: #4CAF50 (green), #795548 (brown), #FFF8E1 (cream)
-->
<?php
// Navbar partial with active menu support
if (!isset($active_menu)) $active_menu = 'home';
require_once __DIR__ . '/../../../common/session.php';
require_once __DIR__ . '/../../../common/db.php';
$cart_count = 0;
if (isset($_SESSION['user'])) {
    $user_id = $_SESSION['user']['id'];
    $cart = $pdo->prepare('SELECT id FROM cart WHERE user_id=? AND status="active"');
    $cart->execute([$user_id]);
    $cart_row = $cart->fetch();
    if ($cart_row) {
        $cart_id = $cart_row['id'];
        $cart_count = $pdo->query('SELECT SUM(quantity) FROM cart_item WHERE cart_id = ' . intval($cart_id))->fetchColumn();
        $cart_count = $cart_count ? $cart_count : 0;
    }
}
?>
<nav class="navbar">
  <div class="navbar-container">
    <!-- Brand/Logo -->
    <a href="./home.php" class="navbar-brand">Organic Food Shop Nepal</a>
    <!-- Hamburger Icon for Mobile -->
    <button class="navbar-toggle" aria-label="Toggle navigation">
      <span class="bar"></span>
      <span class="bar"></span>
      <span class="bar"></span>
    </button>
    <!-- Nav Links -->
    <ul class="navbar-links">
      <li><a href="./home.php" class="<?= $active_menu=='home'?'active':'' ?>">Home</a></li>
      <li><a href="./shop.php" class="<?= $active_menu=='shop'?'active':'' ?>">Shop</a></li>
      <li style="margin-left: 1.2em; margin-right: 1.2em;">
        <a href="./cart.php" class="cart-link <?= $active_menu=='cart'?'active':'' ?>">
          <span class="cart-icon">
            <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#795548" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
            <span class="cart-badge"><?= $cart_count ?></span>
          </span>
        </a>
      </li>
      <?php if (isset($_SESSION['user'])): ?>
      <li class="dropdown">
        <a href="#" class="profile-link">
          <span class="profile-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#4CAF50" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="7" r="4"/><path d="M5.5 21h13a2 2 0 0 0 2-2v-1a7 7 0 0 0-14 0v1a2 2 0 0 0 2 2z"/></svg>
          </span>
          <span class="profile-name"><?= htmlspecialchars($_SESSION['user']['name']) ?></span>
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#4CAF50" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
        </a>
        <ul class="dropdown-menu">
          <li><a href="profile.php">Profile</a></li>
          <li><a href="orders.php">Orders</a></li>
          <li><a href="logout.php">Logout</a></li>
        </ul>
      </li>
      <?php else: ?>
      <li style="margin-left: 1.2em;"><a href="./login.php" class="<?= $active_menu=='login'?'active':'' ?>">Login</a></li>
      <li><a href="./register.php" class="<?= $active_menu=='register'?'active':'' ?>">Register</a></li>
      <?php endif; ?>
    </ul>
  </div>
</nav>

<style>
:root {
  --green: #4CAF50;
  --brown: #795548;
  --cream: #FFF8E1;
}

.navbar {
  position: sticky;
  top: 0;
  width: 100%;
  background: var(--cream);
  box-shadow: 0 2px 8px #0001;
  z-index: 1000;
  transition: box-shadow 0.2s;
}
.navbar-container {
  display: flex;
  align-items: center;
  justify-content: space-between;
  max-width: 1200px;
  margin: 0 auto;
  padding: 0.5rem 1.5rem;
}
.navbar-brand {
  font-family: 'Merriweather', serif;
  font-size: 1.6rem;
  color: var(--green);
  text-decoration: none;
  font-weight: bold;
  letter-spacing: 1px;
  margin-right: 2.5em;
}
.navbar-toggle {
  display: none;
  flex-direction: column;
  justify-content: center;
  width: 38px;
  height: 38px;
  background: none;
  border: none;
  cursor: pointer;
  z-index: 1100;
}
.navbar-toggle .bar {
  height: 4px;
  width: 100%;
  background: var(--brown);
  margin: 4px 0;
  border-radius: 2px;
  transition: all 0.3s;
}
.navbar-links {
  display: flex;
  align-items: center;
  list-style: none;
  margin: 0;
  padding: 0;
  gap: 0.7em;
}
.navbar-links li {
  position: relative;
}
.navbar-links a {
  display: block;
  padding: 0.7rem 1.3rem;
  color: var(--brown);
  text-decoration: none;
  font-weight: 500;
  font-size: 1.08rem;
  border-radius: 4px;
  transition: color 0.2s;
  margin: 0 0.2em;
  position: relative;
}
.navbar-links a::after {
  content: '';
  display: block;
  position: absolute;
  left: 20%;
  right: 20%;
  bottom: 0.18em;
  height: 3px;
  background: transparent;
  border-radius: 2px;
  transition: background 0.2s, width 0.2s, left 0.2s, right 0.2s;
  width: 60%;
  margin: 0 auto;
}
.navbar-links a:hover::after,
.navbar-links .dropdown:hover > .dropdown-toggle::after {
  background: #388E3C;
}
.navbar-links a.active::after {
  background: #4CAF50;
}
.navbar-links a:hover, .navbar-links .dropdown:hover > .dropdown-toggle {
  color: #388E3C;
  font-weight: bold;
}
.navbar-links a.active {
  color: #4CAF50 !important;
  font-weight: bold;
}
.cart-link {
  position: relative;
  display: flex;
  align-items: center;
  padding-right: 0.2em;
}
.cart-icon {
  position: relative;
  display: inline-flex;
  vertical-align: middle;
}
.cart-badge {
  position: absolute;
  top: -8px;
  right: -16px;
  background: transparent;
  color: #4CAF50;
  font-size: 1.15em;
  padding: 0 2px;
  font-weight: bold;
  min-width: 0;
  text-align: center;
  box-shadow: none;
  z-index: 2;
  border: none;
}
.profile-icon {
  font-size: 1.3em;
  vertical-align: middle;
  color: var(--brown);
}
/* Hamburger Responsive */
@media (max-width: 900px) {
  .navbar-container {
    flex-wrap: wrap;
    padding: 0.5rem 0.7rem;
  }
  .navbar-links {
    position: fixed;
    top: 64px;
    left: 0;
    width: 100vw;
    background: var(--cream);
    flex-direction: column;
    align-items: flex-start;
    max-height: 0;
    overflow: hidden;
    box-shadow: 0 8px 24px #0002;
    transition: max-height 0.35s cubic-bezier(0.4,0,0.2,1);
    z-index: 1000;
    gap: 0;
  }
  .navbar-links.open {
    max-height: 500px;
    padding-bottom: 1rem;
  }
  .navbar-links li {
    width: 100%;
  }
  .navbar-links a {
    width: 100%;
    padding: 1rem 1.5rem;
    font-size: 1.1rem;
    margin: 0;
  }
  .navbar-toggle {
    display: flex;
  }
  .dropdown-menu {
    position: static;
    min-width: 100%;
    box-shadow: none;
    border-radius: 0 0 8px 8px;
    background: var(--cream);
    opacity: 1;
    transform: none;
    pointer-events: auto;
    display: none;
    transition: none;
  }
  .dropdown.open > .dropdown-menu {
    display: block;
  }
}
.dropdown { position: relative; }
.dropdown-menu { display: none; position: absolute; right: 0; top: 100%; background: #fff; box-shadow: 0 2px 8px #0002; border-radius: 8px; min-width: 160px; z-index: 100; padding: 0.5em 0; }
.dropdown:hover .dropdown-menu, .dropdown:focus-within .dropdown-menu { display: block; }
.dropdown-menu li { list-style: none; }
.dropdown-menu a { display: block; padding: 0.7em 1.2em; color: #4CAF50; text-decoration: none; border-radius: 6px; transition: background 0.2s; }
.dropdown-menu a:hover { background: #F1F8E9; }
.profile-link {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 0.2em;
  cursor: pointer;
  min-width: 120px;
}
.profile-icon {
  display: flex;
  align-items: center;
  justify-content: center;
}
.profile-name {
  margin: 0;
  font-weight: 600;
  color: #795548;
  text-align: center;
}
</style>

<!-- Navbar JS: Hamburger & Dropdowns -->
<script>
// Hamburger toggle
const toggleBtn = document.querySelector('.navbar-toggle');
const navLinks = document.querySelector('.navbar-links');
toggleBtn.addEventListener('click', function() {
  navLinks.classList.toggle('open');
  toggleBtn.classList.toggle('open');
});
// Dropdowns: open on hover (desktop), tap (mobile)
document.querySelectorAll('.dropdown').forEach(function(drop) {
  // For mobile: toggle on click
  drop.querySelector('.dropdown-toggle').addEventListener('click', function(e) {
    if (window.innerWidth <= 900) {
      e.preventDefault();
      drop.classList.toggle('open');
    }
  });
  // For desktop: close dropdown on mouseleave
  drop.addEventListener('mouseleave', function() {
    if (window.innerWidth > 900) {
      drop.classList.remove('open');
    }
  });
});
// Close nav on link click (mobile)
document.querySelectorAll('.navbar-links a').forEach(function(link) {
  link.addEventListener('click', function() {
    if (window.innerWidth <= 900) {
      navLinks.classList.remove('open');
      toggleBtn.classList.remove('open');
    }
  });
});
</script> 