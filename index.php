<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Socoexim | Société de Construction et d'Expertise Immobilière</title>
    <link rel="icon" href="img/icon.png" sizes="32x32" />

    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box
        }

        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0
        }

        body {
            background: linear-gradient(0deg, rgba(148, 148, 148, 1) 0%, rgba(255, 255, 255, 1) 52%, rgba(235, 235, 235, 1) 100%);
            background-repeat: no-repeat;
            background-attachment: fixed;
            background-size: cover;
            overflow: hidden;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #111;
        }

        body>footer {
            text-align: center;
            color: #5c5c5c;
            font-size: 14px;
            position: fixed;
            bottom: 30px;
            width: 100%
        }


        main {
            width: 100%;
            max-width: 980px;
            margin: 0 auto;
            padding: 20px
        }

        #view {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp .6s ease forwards
        }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0)
            }
        }

        .top-link {
            display: flex;
            align-items: center;
            gap: 6px;
            color: #656565;
            font-size: 13px;
            margin: 22px 0 10px
        }

        .top-link img {
            width: 18px;
            cursor: pointer
        }

        /* Bloc central */
        .hero {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            margin: 28vh 0 0;
            text-align: center;
        }

        .hero img.logo {
            width: 110px;
            margin-bottom: 3rem
        }


        .hero p.subtitle {
            max-width: 760px;
            margin: 0 auto 22px;
            color: #444;
            font-size: clamp(14px, 2.2vw, 18px)
        }

        /* Barre de CTA façon maquette : grosse pastille sombre */
        .cta-bar {
            display: inline-flex;
            align-items: center;
            gap: 18px;
            background: #12121200;
            /* sombre, pas de vert */
            border: 1px solid #1f1f1f;
            border-radius: 999px;
            padding: 10px 12px;
            box-shadow: 0 18px 40px rgba(0, 0, 0, .25);
        }

        .btn-primary {
            appearance: none;
            border: 0;
            cursor: pointer;
            padding: 12px 22px;
            border-radius: 999px;
            background: linear-gradient(0deg, #000 10%, #2e2e2e 65%, #474747 100%);
            color: #fff;
            font-weight: 700;
            letter-spacing: .2px;
            box-shadow: 0 16px 32px rgba(0, 0, 0, .35), inset 0 0 0 1px rgba(255, 255, 255, .06);
            transition: transform .15s ease, box-shadow .15s ease, opacity .15s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 22px 42px rgba(0, 0, 0, .45)
        }

        .btn-primary:active {
            transform: translateY(0)
        }

        .btn-ghost {
            color: #1b1b1b;
            text-decoration: none;
            font-weight: 600;
            opacity: .9;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 10px;
            border-radius: 12px;
            transition: opacity .15s ease, transform .15s ease, background .15s ease;
            cursor: pointer;
        }

        .btn-ghost:hover {
            opacity: 1;
            transform: translateX(1px);
            background: rgba(255, 255, 255, .05)
        }

        .btn-ghost svg {
            width: 16px;
            height: 16px;
            stroke: #1b1b1b
        }

        /* ---- Mobile: compacter les textes & CTAs ---- */
        @media (max-width: 520px) {
            .top-link {
                font-size: 12px
            }

            .hero {
                margin: 20vh 0 0
            }

            .hero p.subtitle {
                font-size: 12px;
                margin: 0 auto 16px;
            }

            .cta-bar {
                gap: 12px;
                padding: 8px 10px;
            }

            .btn-primary {
                padding: 10px 18px;
                font-size: 12px;
            }

            .btn-ghost {
                padding: 6px 8px;
                font-size: 12px;
                gap: 6px;
            }
        }
    </style>
</head>

<body>

    <main id="view">

        <section class="hero">
            <img class="logo" src="img/logo.png" alt="Socoexim">

            <p class="subtitle">
                Société de Construction et d’Expertise Immobilière
                Depuis plus de 20 ans, nous réalisons vos projets immobiliers avec rigueur, maîtrise des coûts et
                respect des délais. Achat, vente, location, rénovation ou construction : notre équipe vous accompagne
                avec des solutions sur-mesure et des conseils professionnels.
            </p>

            <div class="cta-bar">
                <a class="btn-primary">
                    Administration
                </a>
                <a class="btn-ghost" onclick="window.location.href='connexion/connexion.php'">
                    Accéder à la plateforme
                    <svg viewBox="0 0 24 24" fill="none">
                        <path d="M5 12h14M13 5l7 7-7 7" stroke-width="2" stroke-linecap="round"
                            stroke-linejoin="round" />
                    </svg>
                </a>
            </div>

        </section>
    </main>

    <footer>&copy; Socoexim 2025</footer>

</body>

</html>