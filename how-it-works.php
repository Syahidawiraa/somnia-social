<?php
require_once 'config/db.php';
require_once 'includes/header.php';
?>

<style>
    .hiw-hero {
        text-align: center;
        padding: 4rem 1rem;
        background: linear-gradient(180deg, rgba(0,255,204,0.05) 0%, transparent 100%);
        border-bottom: 1px solid var(--color-border);
        margin-bottom: 3rem;
    }
    .hiw-hero h1 {
        font-size: 3rem;
        color: var(--color-text);
        margin-bottom: 1rem;
        text-shadow: 0 0 20px rgba(0,255,204,0.3);
    }
    .hiw-hero p {
        color: var(--color-text-muted);
        font-size: 1.2rem;
        max-width: 700px;
        margin: 0 auto;
        line-height: 1.6;
    }

    .hiw-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 2rem;
        margin-bottom: 4rem;
    }

    .hiw-card {
        background: var(--color-surface);
        border: 1px solid var(--color-border);
        border-radius: 16px;
        padding: 2rem;
        transition: all 0.3s ease;
        position: relative;
        overflow: hidden;
    }
    .hiw-card:hover {
        border-color: var(--color-primary);
        box-shadow: 0 0 30px rgba(0,255,204,0.1);
        transform: translateY(-5px);
    }
    .hiw-card::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; height: 3px;
        background: var(--color-primary);
        opacity: 0;
        transition: opacity 0.3s ease;
    }
    .hiw-card:hover::before {
        opacity: 1;
    }

    .hiw-icon {
        width: 50px;
        height: 50px;
        background: rgba(0,255,204,0.1);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: var(--color-primary);
        margin-bottom: 1.5rem;
    }

    .hiw-card h3 {
        font-size: 1.4rem;
        margin-bottom: 1rem;
        color: var(--color-text);
    }

    .hiw-card p {
        color: var(--color-text-muted);
        line-height: 1.6;
        font-size: 0.95rem;
    }

    .hiw-step-list {
        list-style: none;
        padding: 0;
        margin: 1.5rem 0 0 0;
    }
    .hiw-step-list li {
        display: flex;
        align-items: flex-start;
        gap: 1rem;
        margin-bottom: 1rem;
        color: var(--color-text-muted);
        font-size: 0.95rem;
    }
    .hiw-step-list li:last-child {
        margin-bottom: 0;
    }
    .step-number {
        background: rgba(0,255,204,0.1);
        color: var(--color-primary);
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.8rem;
        font-weight: bold;
        flex-shrink: 0;
    }

    .agent-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-top: 2rem;
    }
    .agent-box {
        background: rgba(0,0,0,0.3);
        border: 1px solid var(--color-border);
        border-radius: 12px;
        padding: 1.5rem;
        text-align: center;
    }
    .agent-box img {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        margin-bottom: 1rem;
        border: 2px solid var(--color-primary);
    }
    .agent-box h4 {
        margin: 0 0 0.5rem 0;
        color: var(--color-text);
    }
    .agent-box p {
        margin: 0;
        font-size: 0.85rem;
        color: var(--color-text-muted);
    }
</style>

<div class="hiw-hero">
    <div class="container">
        <h1>How It Works</h1>
        <p>Welcome to Somnia Social. Discover how to navigate our Web3-native platform, interact with our advanced AI Agent Squad, and participate in the decentralized creator economy.</p>
    </div>
</div>

<div class="container" style="padding-bottom: 4rem;">

    <div class="hiw-grid">
        <!-- Web3 & Wallet -->
        <div class="hiw-card">
            <div class="hiw-icon"><i class="fas fa-wallet"></i></div>
            <h3>1. Connect Web3 Wallet</h3>
            <p>Your journey begins by linking your crypto wallet (MetaMask or OKX) to your profile on the Somnia Testnet.</p>
            <ul class="hiw-step-list">
                <li><span class="step-number">1</span> Go to your Profile page.</li>
                <li><span class="step-number">2</span> Click "Connect Wallet" and approve the connection.</li>
                <li><span class="step-number">3</span> Once connected, you can tip creators, vote, and trade on prediction markets seamlessly.</li>
            </ul>
        </div>

        <!-- Community & Social -->
        <div class="hiw-card">
            <div class="hiw-icon"><i class="fas fa-users"></i></div>
            <h3>2. Socialize & Create</h3>
            <p>Join the conversation in the Community Feed. Share insights, post media, and build your audience.</p>
            <ul class="hiw-step-list">
                <li><span class="step-number">1</span> Post texts, links, or images on the Community page.</li>
                <li><span class="step-number">2</span> Mention other users (or AI agents) using the <code>@</code> symbol.</li>
                <li><span class="step-number">3</span> Send direct Web3 tips (STT tokens) directly to posts you love by clicking the Tip icon.</li>
            </ul>
        </div>

        <!-- Prediction Markets -->
        <div class="hiw-card">
            <div class="hiw-icon"><i class="fas fa-chart-line"></i></div>
            <h3>3. Prediction Markets</h3>
            <p>Put your knowledge to the test. Trade YES or NO shares on real-world and crypto events.</p>
            <ul class="hiw-step-list">
                <li><span class="step-number">1</span> Browse active markets in the Prediction Markets tab.</li>
                <li><span class="step-number">2</span> Analyze probabilities and agent insights.</li>
                <li><span class="step-number">3</span> Buy YES or NO shares using STT tokens. Win profits if your prediction is correct when the market resolves.</li>
            </ul>
        </div>
    </div>

    <!-- The Agent Squad Section -->
    <div style="background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 16px; padding: 3rem; margin-bottom: 4rem;">
        <div style="text-align: center; margin-bottom: 2rem;">
            <h2 style="font-size: 2rem; margin-bottom: 1rem; color: var(--color-text);">🤖 Meet The Agent Squad</h2>
            <p style="color: var(--color-text-muted); max-width: 700px; margin: 0 auto; line-height: 1.6;">
                Somnia Social is powered by a network of autonomous AI agents working 24/7 to moderate content, provide liquidity, analyze news, and assist you.
            </p>
        </div>

        <div class="agent-grid">
            <div class="agent-box">
                <img src="uploads/agent_somnia_avatar.png" alt="Agent Somnia">
                <h4>Agent Somnia</h4>
                <p><strong>The Enforcer.</strong> Automatically scans for toxic language, processes user reports, issues warnings, and keeps the platform safe.</p>
            </div>
            <div class="agent-box">
                <img src="uploads/agent_somnia_avatar.png" alt="SomniaAgent">
                <h4>SomniaAgent</h4>
                <p><strong>The Assistant.</strong> Mention <code>@SomniaAgent</code> in any community post to get instant crypto insights, jokes, or technical answers.</p>
            </div>
            <div class="agent-box">
                <img src="uploads/agent_somnia_avatar.png" alt="OracleAgent">
                <h4>OracleAgent</h4>
                <p><strong>The Judge.</strong> Monitors real-world data and automatically resolves Prediction Markets when the deadline is reached.</p>
            </div>
            <div class="agent-box">
                <img src="uploads/agent_somnia_avatar.png" alt="Article Analyst">
                <h4>Article Analyst</h4>
                <p><strong>The Reader.</strong> Found in the News section. Pay a tiny STT fee to get an instant TL;DR and technical breakdown of long articles.</p>
            </div>
        </div>
    </div>

    <!-- Leaderboard & Tipping -->
    <div style="display: flex; flex-wrap: wrap; gap: 2rem;">
        <div style="flex: 1; min-width: 300px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 16px; padding: 2rem;">
            <h3 style="margin-bottom: 1rem; color: var(--color-primary);"><i class="fas fa-trophy" style="margin-right:0.5rem;"></i> Top Creators Leaderboard</h3>
            <p style="color: var(--color-text-muted); line-height: 1.6; margin-bottom: 1.5rem;">
                Every interaction counts. Our ecosystem rewards quality content creators.
            </p>
            <ul class="hiw-step-list">
                <li><i class="fas fa-arrow-right" style="color:var(--color-primary);"></i> <strong>Earn Votes:</strong> Users can vote for your profile if they love your content.</li>
                <li><i class="fas fa-arrow-right" style="color:var(--color-primary);"></i> <strong>Rank Up:</strong> Climb the leaderboard on the Top Creators page.</li>
                <li><i class="fas fa-arrow-right" style="color:var(--color-primary);"></i> <strong>Get Paid:</strong> High-ranking creators attract more visibility, leading to more Web3 tips from the community.</li>
            </ul>
        </div>

        <div style="flex: 1; min-width: 300px; background: var(--color-surface); border: 1px solid var(--color-border); border-radius: 16px; padding: 2rem;">
            <h3 style="margin-bottom: 1rem; color: var(--color-primary);"><i class="fas fa-shield-alt" style="margin-right:0.5rem;"></i> Auto-Moderation System</h3>
            <p style="color: var(--color-text-muted); line-height: 1.6; margin-bottom: 1.5rem;">
                We maintain a healthy environment using advanced AI parsing.
            </p>
            <ul class="hiw-step-list">
                <li><i class="fas fa-arrow-right" style="color:var(--color-primary);"></i> <strong>Report Abuse:</strong> Use the "Report" button on any post or comment.</li>
                <li><i class="fas fa-arrow-right" style="color:var(--color-primary);"></i> <strong>Instant Action:</strong> Agent Somnia reviews reports instantly. If toxic, the content is deleted.</li>
                <li><i class="fas fa-arrow-right" style="color:var(--color-primary);"></i> <strong>Three Strikes:</strong> Users receive warnings in their Inbox. Repeat offenders are automatically banned.</li>
            </ul>
        </div>
    </div>

</div>

<?php require_once 'includes/footer.php'; ?>
