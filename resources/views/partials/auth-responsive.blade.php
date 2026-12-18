<style>
    /* Responsif bersama halaman autentikasi */
    img {
        max-width: 100%;
        height: auto;
    }

    @media (max-width: 480px) {
        body.login-page,
        body.register-page,
        body.forgot-page {
            padding: 16px 12px;
            min-height: 100dvh;
            overflow-x: hidden;
        }

        .login-card,
        .register-card,
        .reset-card {
            padding: 24px 18px;
            border-radius: 20px;
        }

        .login-card h3,
        .register-card h3,
        .reset-card h3 {
            font-size: 1.15rem;
        }

        .form-control,
        input,
        select,
        textarea {
            font-size: 16px !important;
        }

        .btn,
        .btn-mic,
        button,
        .role-option {
            min-height: 44px;
        }

        .form-check-input {
            width: 20px !important;
            min-width: 20px;
        }

        .brand-logo-badge {
            border-radius: 20px;
            padding: 10px 14px;
        }

        .marquee-content {
            font-size: clamp(1.5rem, 8vw, 2.2rem);
        }

        .row > [class*="col-"] {
            flex: 0 0 100%;
            max-width: 100%;
        }
    }
</style>
