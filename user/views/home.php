<?php
// user/views/home.php
session_start();
$active_menu = 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Home | Prakritik Aahar</title>

<link href="https://fonts.googleapis.com/css?family=Lato:400,700|Merriweather:400,700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../assets/css/style.css">

<!-- Font Awesome for Social Icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
:root{
    --green:#4CAF50;
    --dark-green:#2e7d32;
    --cream:#FFF8E1;
}
body{
    margin:0;
    font-family:'Lato',Arial,sans-serif;
    background:var(--cream);
}

/* HERO (ORIGINAL) */
.hero{
    background:linear-gradient(90deg,var(--green) 60%,var(--cream));
    display:flex;
    flex-wrap:wrap;
    align-items:center;
    justify-content:center;
    padding:3rem 1rem;
}
.hero-content{
    flex:1 1 350px;
    color:#FFF8E1;
    padding:1rem 2rem;
}
.hero-content h1{
    font-family:'Merriweather',serif;
    font-size:2.7rem;
}
.hero-content p{
    font-size:1.3rem;
}
.hero-btn{
    background:#FFF8E1;
    color:var(--green);
    border:none;
    padding:.8rem 2rem;
    border-radius:6px;
    font-weight:bold;
    cursor:pointer;
}
.hero-img img{
    max-width:340px;
    border-radius:18px;
    box-shadow:0 6px 24px rgba(0,0,0,.25);
}

/* FULL SCREEN HERO SLIDER */
.hero-slider {
    position: relative;
    width: 100%;
    height: 90vh;
    overflow: hidden;
    margin-top: 2rem;
    border-radius:18px;
}
.hero-slides{
    width:100%;
    height:100%;
    position: relative;
}
.hero-slide{
    position:absolute;
    inset:0;
    background-size:cover;
    background-position:center;
    opacity:0;
    transform:scale(1.05);
    transition: opacity 1.2s ease, transform 1.2s ease;
}
.hero-slide.active{
    opacity:1;
    transform:scale(1);
    z-index:2;
}
.hero-overlay{
    position:absolute;
    inset:0;
    background:linear-gradient(90deg,rgba(0,0,0,.6),rgba(0,0,0,.2));
}
.hero-slide .hero-content{
    position:absolute;
    top:50%;
    left:10%;
    transform:translateY(-50%);
    color:#FFF8E1;
    max-width:600px;
}
.hero-slide h1{
    font-family:'Merriweather',serif;
    font-size:3rem;
    margin-bottom:1rem;
}
.hero-slide p{
    font-size:1.2rem;
    margin-bottom:2rem;
}
.hero-cta{
    background:var(--green);
    color:#fff;
    padding:.9rem 2.5rem;
    border-radius:50px;
    font-size:1.1rem;
    font-weight:bold;
    text-decoration:none;
    box-shadow:0 10px 25px rgba(0,0,0,.3);
    transition:transform .3s,background .3s;
}
.hero-cta:hover{
    background:#388E3C;
    transform:translateY(-3px);
}

/* ABOUT US */
.about-us{
    background:#fff;
    margin:4rem auto;
    max-width:1100px;
    border-radius:20px;
    box-shadow:0 12px 35px rgba(0,0,0,.12);
    padding:3rem 2rem;
    text-align:center;
}
.about-us h2{
    font-family:'Merriweather',serif;
    color:var(--green);
    font-size:2.4rem;
}
.about-grid{
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(240px,1fr));
    gap:2rem;
    margin-top:2rem;
}
.about-card{
    background:var(--cream);
    padding:2rem;
    border-radius:16px;
    transition:transform .3s, box-shadow .3s;
}
.about-card:hover{
    transform:translateY(-6px);
    box-shadow:0 12px 25px rgba(0,0,0,.15);
}
.about-card i{
    font-size:2.5rem;
    color:var(--green);
    margin-bottom:1rem;
}
.about-card h3{
    margin-bottom:.5rem;
}

/* FOOTER */
.footer{
    background:var(--dark-green);
    color:#FFF8E1;
}
.footer-container{
    display:flex;
    flex-wrap:wrap;
    justify-content:space-around;
    padding:2.5rem 1rem;
    text-align:center;
}
.footer-box h3{
    font-family:'Merriweather',serif;
}
.social-icons a{
    font-size:1.5rem;
    color:#FFF8E1;
    margin:.5rem;
    display:inline-block;
    transition:.3s;
}
.social-icons a:hover{
    color:#c8e6c9;
    transform:scale(1.2);
}
.footer-bottom{
    background:#1b5e20;
    text-align:center;
    padding:1rem;
}

/* MOBILE */
@media(max-width:768px){
    .hero-slide .hero-content{
        left:5%;
        right:5%;
        text-align:center;
    }
    .hero-slide h1{
        font-size:2rem;
    }
}
</style>
</head>
<body>

<?php include __DIR__.'/partials/navbar.php'; ?>

<!-- ORIGINAL HERO -->
<section class="hero">
    <div class="hero-content">
        <h1>Fresh Organic Foods from Nepal</h1>
        <p>Healthy, chemical-free food directly from Nepali farmers.</p>
        <a href="shop.php"><button class="hero-btn">Shop Now</button></a>
    </div>
    <div class="hero-img">
        <img src="https://images.unsplash.com/photo-1504674900247-0877df9cc836?auto=format&fit=crop&w=600&q=80">
    </div>
</section>

<!-- FULL WIDTH HERO SLIDER -->
<section class="hero-slider">
    <div class="hero-slides">

        <div class="hero-slide active" style="background-image:url('../../assets/images/farmer.jpg');">
            <div class="hero-overlay"></div>
            <div class="hero-content">
                <h1>Fresh Organic Vegetables</h1>
                <p>Directly from trusted Nepali farmers</p>
                
            </div>
        </div>

        <div class="hero-slide" style="background-image:url('../../assets/images/farmer2.jpg');">
            <div class="hero-overlay"></div>
            <div class="hero-content">
                <h1>Pure Organic Dairy</h1>
                <p>Healthy milk for your family</p>
              
            </div>
        </div>

        <div class="hero-slide" style="background-image:url('../../assets/images/honey.jpg');">
            <div class="hero-overlay"></div>
            <div class="hero-content">
                <h1>Seasonal Organic Fruits</h1>
                <p>Naturally grown in Nepal</p>
              
            </div>
        </div>

    </div>
</section>

<!-- ABOUT US -->
<section class="about-us">
    <h2>Why Prakritik Aahar?</h2>
    <div class="about-grid">
        <div class="about-card">
            <i class="fa-solid fa-leaf"></i>
            <h3>100% Organic</h3>
            <p>No chemicals, no compromise on health.</p>
        </div>
        <div class="about-card">
            <i class="fa-solid fa-tractor"></i>
            <h3>Support Farmers</h3>
            <p>Directly sourced from Nepali farmers.</p>
        </div>
        <div class="about-card">
            <i class="fa-solid fa-heart-pulse"></i>
            <h3>Healthy Living</h3>
            <p>Eat clean, live naturally.</p>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer class="footer">
    <div class="footer-container">
        <div class="footer-box">
            <h3>Contact</h3>
            <p>📞 +977 98XXXXXXXX</p>
            <p>📍 Kathmandu, Nepal</p>
        </div>
        <div class="footer-box">
            <h3>Follow Us</h3>
            <div class="social-icons">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-facebook-messenger"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
            </div>
        </div>
        <div class="footer-box">
            <h3>Prakritik Aahar</h3>
            <p>Eat Healthy. Live Naturally.</p>
        </div>
    </div>
    <div class="footer-bottom">
        © <?php echo date('Y'); ?> Prakritik Aahar. All Rights Reserved.
    </div>
</footer>

<!-- SLIDER JS -->
<script>
const heroSlides=document.querySelectorAll('.hero-slide');
let heroIndex=0;
setInterval(()=>{
    heroSlides.forEach(slide=>slide.classList.remove('active'));
    heroIndex=(heroIndex+1)%heroSlides.length;
    heroSlides[heroIndex].classList.add('active');
},5000);
</script>

</body>
</html>
