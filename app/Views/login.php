<?= $this->extend('layout/templ-home'); ?>

<?= $this->section('content'); ?>
<style>
    html, body {
        min-height: 100vh;
        margin: 0;
        background: linear-gradient(155deg, #ffffff 0%, #f1f8ff 45%, #d9efff 100%);
        overflow-x: clip;
    }

    /* Navbar menyatu dengan tema Frosted Tech Glass */
    .navbar {
        background: rgba(255, 255, 255, 0.72) !important;
        backdrop-filter: blur(16px) saturate(160%);
        -webkit-backdrop-filter: blur(16px) saturate(160%);
        border-bottom: 1px solid rgba(14, 116, 196, 0.12);
        box-shadow: 0 4px 20px rgba(2, 102, 179, 0.06) !important;
        margin-bottom: 0 !important;
    }

    .login-stage {
        position: relative;
        min-height: calc(100vh - 74px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 40px 16px;
        overflow: hidden;
    }

    /* Precision Tech Grid Background */
    .tech-grid-bg {
        position: absolute;
        inset: 0;
        pointer-events: none;
        z-index: 0;
        background-image:
            linear-gradient(to right, rgba(2, 132, 199, 0.06) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(2, 132, 199, 0.06) 1px, transparent 1px);
        background-size: 44px 44px;
        mask-image: radial-gradient(ellipse 75% 75% at 50% 50%, #000 35%, transparent 100%);
        -webkit-mask-image: radial-gradient(ellipse 75% 75% at 50% 50%, #000 35%, transparent 100%);
    }

    /* Architectural Light Prisms (Refraksi Liquid Glass tanpa bubble) */
    .tech-prism {
        position: absolute;
        pointer-events: none;
        z-index: 0;
    }
    .prism-top-right {
        top: -140px;
        right: -120px;
        width: 560px;
        height: 420px;
        background: linear-gradient(215deg, rgba(56, 189, 248, 0.26) 0%, rgba(186, 230, 253, 0.12) 55%, rgba(255, 255, 255, 0) 100%);
        transform: skewX(-18deg);
        filter: blur(28px);
    }
    .prism-bottom-left {
        bottom: -160px;
        left: -120px;
        width: 580px;
        height: 420px;
        background: linear-gradient(35deg, rgba(2, 132, 199, 0.20) 0%, rgba(125, 211, 252, 0.14) 55%, rgba(255, 255, 255, 0) 100%);
        transform: skewX(-18deg);
        filter: blur(30px);
    }

    /* SVG Circuit / Precision Lines */
    .tech-circuit-svg {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
        z-index: 1;
        opacity: 0.72;
    }

    .circuit-pulse {
        animation: pulseNode 3.6s ease-in-out infinite;
    }
    .circuit-pulse-delay {
        animation: pulseNode 4.4s ease-in-out 1.4s infinite;
    }

    @keyframes pulseNode {
        0%, 100% { opacity: 0.25; }
        50%      { opacity: 0.9; }
    }

    /* Kartu Liquid Glass Precision Tech */
    .liquid-glass-card {
        position: relative;
        z-index: 2;
        width: 100%;
        max-width: 440px;
        border-radius: 20px;
        padding: 38px 36px 32px;
        background: linear-gradient(155deg, rgba(255, 255, 255, 0.80) 0%, rgba(244, 250, 255, 0.62) 60%, rgba(228, 244, 255, 0.66) 100%);
        backdrop-filter: blur(22px) saturate(175%);
        -webkit-backdrop-filter: blur(22px) saturate(175%);
        border: 1px solid rgba(255, 255, 255, 0.92);
        box-shadow:
            0 24px 60px rgba(2, 86, 155, 0.12),
            0 4px 16px rgba(14, 165, 233, 0.08),
            inset 0 1px 0 rgba(255, 255, 255, 1),
            inset 0 -1px 0 rgba(56, 189, 248, 0.18);
        overflow: hidden;
    }

    /* Garis aksen optik tipis di bagian atas kartu */
    .liquid-glass-card::before {
        content: "";
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, rgba(56, 189, 248, 0) 0%, #38bdf8 30%, #0066b3 50%, #38bdf8 70%, rgba(56, 189, 248, 0) 100%);
    }

    /* Kilau kaca diagonal halus */
    .liquid-glass-card::after {
        content: "";
        position: absolute;
        top: -50%;
        left: -25%;
        width: 150%;
        height: 65%;
        background: linear-gradient(180deg, rgba(255, 255, 255, 0.52) 0%, rgba(255, 255, 255, 0) 100%);
        transform: rotate(-6deg);
        pointer-events: none;
        z-index: 0;
    }

    .liquid-glass-content {
        position: relative;
        z-index: 1;
    }

    .tech-status-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 0.68rem;
        font-weight: 700;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: #0369a1;
        background: rgba(224, 242, 254, 0.72);
        border: 1px solid rgba(125, 211, 252, 0.7);
        border-radius: 6px;
        padding: 4px 10px;
        margin-bottom: 16px;
    }
    .tech-status-dot {
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #0ea5e9;
        box-shadow: 0 0 8px rgba(14, 165, 233, 0.8);
    }

    .foxconn-logo-wrap {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 12px 20px;
        border-radius: 12px;
        background: rgba(255, 255, 255, 0.85);
        border: 1px solid rgba(186, 230, 253, 0.75);
        box-shadow: 0 4px 14px rgba(2, 102, 179, 0.06);
        margin: 0 auto 18px auto;
        width: fit-content;
    }

    .foxconn-logo-wrap img {
        max-width: 185px;
        height: auto;
        display: block;
    }

    .login-title {
        font-size: 1.35rem;
        font-weight: 700;
        color: #0c4a6e;
        letter-spacing: -0.02em;
        margin-bottom: 3px;
    }

    .login-subtitle {
        font-size: 0.83rem;
        color: #475569;
        margin-bottom: 24px;
    }

    /* Input Precision Glass */
    .glass-input-group {
        position: relative;
        margin-bottom: 15px;
        text-align: left;
    }

    .glass-input-group label {
        font-size: 0.76rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #0369a1;
        margin-bottom: 6px;
        margin-left: 2px;
        display: block;
    }

    .glass-input-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }

    .glass-input-icon {
        position: absolute;
        left: 15px;
        color: #0284c7;
        font-size: 0.92rem;
        pointer-events: none;
        z-index: 2;
    }

    .glass-input {
        width: 100%;
        padding: 12px 42px 12px 42px;
        border-radius: 12px;
        border: 1px solid rgba(148, 197, 235, 0.65);
        background: rgba(255, 255, 255, 0.72);
        backdrop-filter: blur(8px);
        -webkit-backdrop-filter: blur(8px);
        color: #0f172a;
        font-size: 0.94rem;
        transition: all 0.2s ease;
        box-shadow: inset 0 1px 3px rgba(2, 102, 179, 0.05);
        outline: none;
    }

    .glass-input::placeholder {
        color: #94a3b8;
    }

    .glass-input:focus {
        background: rgba(255, 255, 255, 0.96);
        border-color: #0284c7;
        box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.22);
    }

    .toggle-pwd-btn {
        position: absolute;
        right: 10px;
        border: none;
        background: transparent;
        color: #64748b;
        padding: 6px;
        cursor: pointer;
        border-radius: 8px;
        transition: color 0.2s ease;
        z-index: 2;
    }

    .toggle-pwd-btn:hover {
        color: #0284c7;
    }

    .login-hint {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.78rem;
        color: #0369a1;
        background: rgba(224, 242, 254, 0.65);
        border-left: 3px solid #0284c7;
        border-top: 1px solid rgba(186, 230, 253, 0.85);
        border-right: 1px solid rgba(186, 230, 253, 0.85);
        border-bottom: 1px solid rgba(186, 230, 253, 0.85);
        border-radius: 8px;
        padding: 9px 12px;
        margin-bottom: 18px;
        text-align: left;
    }

    .glass-alert {
        border-radius: 10px;
        background: rgba(254, 226, 226, 0.9);
        border: 1px solid rgba(252, 165, 165, 0.9);
        color: #991b1b;
        font-size: 0.84rem;
        padding: 10px 14px;
        margin-bottom: 16px;
        text-align: left;
    }

    .btn-liquid-login {
        width: 100%;
        padding: 12px 20px;
        border-radius: 12px;
        border: 1px solid rgba(255, 255, 255, 0.45);
        background: linear-gradient(135deg, #0ea5e9 0%, #0284c7 50%, #005fa3 100%);
        color: #ffffff;
        font-weight: 700;
        font-size: 0.96rem;
        letter-spacing: 0.03em;
        cursor: pointer;
        box-shadow:
            0 10px 22px rgba(2, 102, 179, 0.26),
            inset 0 1px 0 rgba(255, 255, 255, 0.45);
        transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
    }

    .btn-liquid-login:hover {
        transform: translateY(-1px);
        box-shadow:
            0 14px 28px rgba(2, 102, 179, 0.34),
            inset 0 1px 0 rgba(255, 255, 255, 0.65);
        filter: brightness(1.04);
    }

    .btn-liquid-login:active {
        transform: translateY(0);
    }

    .login-footer-text {
        margin-top: 22px;
        padding-top: 14px;
        border-top: 1px solid rgba(14, 116, 196, 0.10);
        font-size: 0.74rem;
        color: #64748b;
    }

    @media (max-width: 480px) {
        .liquid-glass-card {
            padding: 28px 22px 24px;
            border-radius: 16px;
        }
    }
</style>

<main>
    <?= $this->include('layout/navbar'); ?>

    <section class="login-stage">
        <!-- Tech Grid & Architectural Light Prisms -->
        <div class="tech-grid-bg"></div>
        <div class="tech-prism prism-top-right"></div>
        <div class="tech-prism prism-bottom-left"></div>

        <!-- Subtle Precision Circuit / Semiconductor Trace Lines -->
        <svg class="tech-circuit-svg" viewBox="0 0 1440 900" preserveAspectRatio="xMidYMid slice" fill="none" xmlns="http://www.w3.org/2000/svg">
            <!-- Left Circuit Traces -->
            <path d="M0 210 H170 L230 270 H360" stroke="#0284C7" stroke-opacity="0.18" stroke-width="1.5"/>
            <path d="M0 245 H140 L195 300 H290" stroke="#38BDF8" stroke-opacity="0.22" stroke-width="1.2"/>
            <path d="M0 640 H210 L270 580 H410" stroke="#0284C7" stroke-opacity="0.16" stroke-width="1.5"/>
            <path d="M90 900 V730 L150 670 H260" stroke="#0EA5E9" stroke-opacity="0.16" stroke-width="1.2"/>
            <circle cx="360" cy="270" r="4" fill="#0284C7" class="circuit-pulse"/>
            <circle cx="290" cy="300" r="3" fill="#38BDF8" class="circuit-pulse-delay"/>
            <circle cx="410" cy="580" r="4" fill="#0284C7" class="circuit-pulse-delay"/>
            <circle cx="260" cy="670" r="3" fill="#0EA5E9" class="circuit-pulse"/>

            <!-- Right Circuit Traces -->
            <path d="M1440 240 H1250 L1190 300 H1060" stroke="#0284C7" stroke-opacity="0.18" stroke-width="1.5"/>
            <path d="M1440 280 H1285 L1230 335 H1140" stroke="#38BDF8" stroke-opacity="0.22" stroke-width="1.2"/>
            <path d="M1440 660 H1220 L1160 600 H1020" stroke="#0284C7" stroke-opacity="0.16" stroke-width="1.5"/>
            <path d="M1320 0 V150 L1255 215 H1145" stroke="#0EA5E9" stroke-opacity="0.15" stroke-width="1.2"/>
            <circle cx="1060" cy="300" r="4" fill="#0284C7" class="circuit-pulse-delay"/>
            <circle cx="1140" cy="335" r="3" fill="#38BDF8" class="circuit-pulse"/>
            <circle cx="1020" cy="600" r="4" fill="#0284C7" class="circuit-pulse"/>
            <circle cx="1145" cy="215" r="3" fill="#0EA5E9" class="circuit-pulse-delay"/>

            <!-- Subtle Geometric Corner Frames -->
            <rect x="44" y="44" width="64" height="64" stroke="#0284C7" stroke-opacity="0.10" stroke-width="1"/>
            <rect x="1332" y="792" width="64" height="64" stroke="#0284C7" stroke-opacity="0.10" stroke-width="1"/>
        </svg>

        <div class="liquid-glass-card">
            <div class="liquid-glass-content text-center">
                <div class="tech-status-pill">
                    <span class="tech-status-dot"></span>
                    <span>Manufacturing Digital System</span>
                </div>

                <!-- Logo Foxconn -->
                <div class="foxconn-logo-wrap">
                    <img src="<?= base_url('assets/img/foxconn-logo.png') ?>" alt="FOXCONN Logo">
                </div>

                <h1 class="login-title">Checksheet Management</h1>
                <p class="login-subtitle">PT. Foxconn Technologies Indonesia</p>

                <?php if (session()->getFlashdata('message')) : ?>
                    <div class="glass-alert" role="alert">
                        <i class="fas fa-exclamation-circle me-1"></i>
                        <?= esc(session()->getFlashdata('message')); ?>
                    </div>
                <?php endif; ?>

                <form name="login" action="<?= base_url('login') ?>" method="POST" autocomplete="off">
                    <?= csrf_field(); ?>

                    <div class="glass-input-group">
                        <label for="empid">Employee ID</label>
                        <div class="glass-input-wrap">
                            <i class="fas fa-id-badge glass-input-icon"></i>
                            <input
                                type="text"
                                id="empid"
                                name="empid"
                                class="glass-input"
                                placeholder="Masukkan Employee ID"
                                required
                                autofocus
                            />
                        </div>
                    </div>

                    <div class="glass-input-group">
                        <label for="password">Password</label>
                        <div class="glass-input-wrap">
                            <i class="fas fa-lock glass-input-icon"></i>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                class="glass-input"
                                placeholder="Masukkan Password"
                                required
                            />
                            <button type="button" class="toggle-pwd-btn" id="togglePwd" title="Tampilkan / Sembunyikan Password">
                                <i class="fas fa-eye" id="togglePwdIcon"></i>
                            </button>
                        </div>
                    </div>

                    <div class="login-hint">
                        <i class="fas fa-info-circle"></i>
                        <span>Untuk password, sementara masih sama dengan <strong>Emp ID</strong>.</span>
                    </div>

                    <button class="btn-liquid-login" type="submit">
                        <i class="fas fa-sign-in-alt me-2"></i>Masuk ke Sistem
                    </button>
                </form>

                <div class="login-footer-text">
                    &copy; <?= date('Y') ?> PT. Foxconn Technologies Indonesia
                </div>
            </div>
        </div>
    </section>
</main>

<script>
    window.PWA_AUTO_PROMPT_LOGIN = true;
    (function () {
        var btn = document.getElementById('togglePwd');
        var input = document.getElementById('password');
        var icon = document.getElementById('togglePwdIcon');
        if (btn && input && icon) {
            btn.addEventListener('click', function () {
                var isPwd = input.type === 'password';
                input.type = isPwd ? 'text' : 'password';
                icon.className = isPwd ? 'fas fa-eye-slash' : 'fas fa-eye';
            });
        }
    })();
</script>
<?= $this->endSection(); ?>
