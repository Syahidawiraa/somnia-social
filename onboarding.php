<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$hide_navbar = true;
$hide_footer = true;
require_once 'includes/header.php';

if ($has_seen_tour == 1) {
    // If they already saw it, they shouldn't be here.
    echo "<script>window.location.href='index.php';</script>";
    exit;
}
?>

<style>
.onboarding-container {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    background: #000;
    color: #fff;
    padding: 2rem;
    position: relative;
    overflow: hidden;
}

/* Starry background effect */
.onboarding-container::before {
    content: '';
    position: absolute;
    top:0; left:0; right:0; bottom:0;
    background-image: 
        radial-gradient(2px 2px at 20px 30px, #eee, rgba(0,0,0,0)),
        radial-gradient(2px 2px at 40px 70px, #fff, rgba(0,0,0,0)),
        radial-gradient(2px 2px at 50px 160px, #ddd, rgba(0,0,0,0)),
        radial-gradient(2px 2px at 90px 40px, #fff, rgba(0,0,0,0)),
        radial-gradient(2px 2px at 130px 80px, #fff, rgba(0,0,0,0));
    background-repeat: repeat;
    background-size: 200px 200px;
    opacity: 0.3;
    animation: stars 4s linear infinite;
}

@keyframes stars {
    0% { transform: translateY(0); }
    100% { transform: translateY(-200px); }
}

.slide {
    display: none;
    text-align: center;
    max-width: 600px;
    z-index: 10;
    animation: fadeIn 0.5s ease-out forwards;
}
.slide.active {
    display: block;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.slide-icon {
    font-size: 5rem;
    margin-bottom: 1.5rem;
    color: var(--color-primary);
}

.slide-title {
    font-size: 2.5rem;
    font-weight: 800;
    margin-bottom: 1rem;
    font-family: var(--font-main);
}

.slide-desc {
    font-size: 1.2rem;
    color: #888;
    line-height: 1.6;
    margin-bottom: 3rem;
}

.btn-onboarding {
    background: var(--color-primary);
    color: #000;
    font-weight: bold;
    font-size: 1.2rem;
    padding: 1rem 3rem;
    border: none;
    border-radius: 9999px;
    cursor: pointer;
    transition: transform 0.2s, background 0.2s;
}
.btn-onboarding:hover {
    transform: scale(1.05);
    background: #00e6b8;
}

.dots {
    display: flex;
    justify-content: center;
    gap: 0.5rem;
    margin-top: 2rem;
    z-index: 10;
}
.dot {
    width: 10px;
    height: 10px;
    border-radius: 50%;
    background: #333;
    transition: background 0.3s;
}
.dot.active {
    background: var(--color-primary);
}
</style>

<div class="onboarding-container">
    <div id="slide1" class="slide active">
        <div class="slide-icon">🌌</div>
        <h1 class="slide-title">Welcome to Somnia Social</h1>
        <p class="slide-desc">The ultimate platform for the Somnia ecosystem. Connect, trade, and predict the future all in one place.</p>
        <button class="btn-onboarding" onclick="nextSlide(2)">Next</button>
    </div>

    <div id="slide2" class="slide">
        <div class="slide-icon">📈</div>
        <h1 class="slide-title">Prediction Markets</h1>
        <p class="slide-desc">Put your knowledge to the test. Bet on real-world outcomes and crypto events within the ecosystem using Somnia testnet tokens.</p>
        <button class="btn-onboarding" onclick="nextSlide(3)">Next</button>
    </div>

    <div id="slide3" class="slide">
        <div class="slide-icon">🤖</div>
        <h1 class="slide-title">AI Agents</h1>
        <p class="slide-desc">Meet your personal assistant. The Somnia AI agent can help you summarize news, analyze markets, and guide you through the platform.</p>
        <button class="btn-onboarding" onclick="finishTour()">Get Started!</button>
    </div>

    <div class="dots" style="position:absolute; bottom: 3rem; width:100%;">
        <div id="dot1" class="dot active"></div>
        <div id="dot2" class="dot"></div>
        <div id="dot3" class="dot"></div>
    </div>
</div>

<script>
function nextSlide(step) {
    document.querySelectorAll('.slide').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.dot').forEach(el => el.classList.remove('active'));
    
    document.getElementById('slide' + step).classList.add('active');
    document.getElementById('dot' + step).classList.add('active');
}

function finishTour() {
    // Disable button to prevent multiple clicks
    const btn = document.querySelector('#slide3 .btn-onboarding');
    btn.innerHTML = "Loading...";
    btn.disabled = true;

    fetch('api/finish_tour.php', { method: 'POST' })
    .then(r => r.json())
    .then(data => {
        if (data.status === 'success') {
            window.location.href = 'index.php';
        } else {
            alert('Something went wrong. Please try again.');
            btn.innerHTML = "Get Started!";
            btn.disabled = false;
        }
    })
    .catch(e => {
        console.error(e);
        window.location.href = 'index.php';
    });
}
</script>

<?php require_once 'includes/footer.php'; ?>
