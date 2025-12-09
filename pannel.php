<?php
include('php/verify_session.php');
include('notifications/notif_counters.php');
?>

<?php
$photoUrl = 'photo/user.png'; // défaut
$userId = (int)($_SESSION['user_id'] ?? 0);

if ($userId > 0 && isset($link) && $link instanceof mysqli && !mysqli_connect_errno()) {
    if ($stmt = mysqli_prepare($link, "SELECT photo FROM users WHERE id = ? LIMIT 1")) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $photo);
        if (mysqli_stmt_fetch($stmt) && $photo) {
            $photoUrl = $photo;
        }
        mysqli_stmt_close($stmt);
    }
}

$SESSION_USER_ID = (int)($_SESSION['user_id'] ?? 0);

$USER_ROLE_LABEL = '';
if ($SESSION_USER_ID > 0) {
    $sqlRole = "
        SELECT 
            COALESCE(NULLIF(r.name, ''), CONCAT('Rôle #', r.id)) AS role_label
        FROM users u
        LEFT JOIN roles r ON r.id = u.role_id
        WHERE u.id = ?
        LIMIT 1
    ";
    if ($st = mysqli_prepare($link, $sqlRole)) {
        mysqli_stmt_bind_param($st, 'i', $SESSION_USER_ID);
        mysqli_stmt_execute($st);
        $res = mysqli_stmt_get_result($st);
        if ($res && ($row = mysqli_fetch_assoc($res))) {
            $USER_ROLE_LABEL = (string)($row['role_label'] ?? '');
        }
        mysqli_stmt_close($st);
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Socoexim | Tableau de Bord</title>
    <link rel="icon" href="img/icon.png" sizes="32x32">

    <div class="loading-screen">
        <div class="loader">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                <path d="M64 32C28.7 32 0 60.7 0 96v64c0 35.3 28.7 64 64 64H448c35.3 0 64-28.7 64-64V96c0-35.3-28.7-64-64-64H64zm280 72a24 24 0 1 1 0 48 24 24 0 1 1 0-48zm48 24a24 24 0 1 1 48 0 24 24 0 1 1 -48 0zM64 288c-35.3 0-64 28.7-64 64v64c0 35.3 28.7 64 64 64H448c35.3 0 64-28.7 64-64V352c0-35.3-28.7-64-64-64H64zm280 72a24 24 0 1 1 0 48 24 24 0 1 1 0-48zm56 24a24 24 0 1 1 48 0 24 24 0 1 1 -48 0z"></path>
            </svg>
            <span></span>
        </div>
    </div>

    <style>
        .loading-screen {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(204, 204, 204, 0.6);
            /* gris transparent */
            backdrop-filter: blur(12px) saturate(150%);
            /* effet luxe verre dépoli */
            display: flex;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            transition: opacity 0.8s ease;
        }

        .loading-screen.loaded {
            opacity: 0;
            pointer-events: none;
        }

        .loader {
            --color: #fff;
            --size: 60px;
            position: relative;
            width: var(--size);
            height: var(--size);
        }

        .loader span {
            width: 100%;
            height: 100%;
            position: absolute;
            top: 0;
            left: 0;
            border: 3px solid var(--color);
            border-bottom: 3px solid transparent;
            border-radius: 50%;
            animation: rotate 1s infinite linear;
        }

        .loader svg {
            width: 100%;
            height: 100%;
            padding: 25%;
            fill: var(--color);
            animation: blink 1s infinite ease-in-out;
        }

        @keyframes rotate {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }

        @keyframes blink {
            50% {
                opacity: 0.5;
            }
        }
    </style>

    <script>
        window.addEventListener('load', function() {
            var loadingScreen = document.querySelector('.loading-screen');

            // On force un minimum de 2.5 secondes d'affichage
            setTimeout(function() {
                loadingScreen.classList.add('loaded');
                setTimeout(function() {
                    loadingScreen.style.display = 'none';
                }, 800); // temps de transition
            }, 2500);
        });
    </script>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html,
        body {
            height: 100%;
            font-family: 'Segoe UI', sans-serif;
        }

        /* ===== Layout général ===== */
        body {
            display: grid;
            grid-template-rows: 64px 1fr;
            grid-template-columns: 280px 1fr;
            grid-template-areas:
                "header header"
                "aside main";
            height: 100vh;
            overflow: hidden;
        }

        /* ===== Header ===== */
        header {
            grid-area: header;
            background: #fff;
            border-bottom: 1px solid #ddd;
            display: flex;
            align-items: center;
            padding: 0 24px;
            font-weight: bold;
            color: #333;
            position: sticky;
            top: 0;
            z-index: 100;
            justify-content: space-between;
            border-bottom: 1px solid rgba(255, 255, 255, .35);
            box-shadow: 0 2px 60px rgba(0, 0, 0, 0.16);
        }

        .marge_logo {
            padding-left: 0px;
            display: flex;
            align-items: center;

        }

        .header-icons {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .icon {
            width: 24px;
            height: 24px;
            cursor: pointer;
        }

        .menu-btn img {
            display: none;
        }


        /* ===== Aside ===== */
        ::-webkit-scrollbar {
            background: #0f0f0f00;
            width: 0px;
        }


        ::-webkit-scrollbar-thumb {
            background-color: #0f0f0f00;

        }


        aside {
            grid-area: aside;
            background: #000000;
            background: linear-gradient(0deg, rgba(0, 0, 0, 1) 10%, rgba(46, 46, 46, 1) 65%, rgba(71, 71, 71, 1) 100%);
            border-right: 1px solid #ddd;
            padding: 16px;
            display: flex;
            flex-direction: column;
            gap: 6px;
            position: sticky;
            top: 64px;
            height: calc(100vh - 64px);
            overflow-y: auto;
            transition: transform 0.3s ease;
        }

        /* état caché (mobile) */
        aside.hidden {
            transform: translateX(-100%);
            position: fixed;
            z-index: 200;
            top: 64px;
            left: 0;
            width: 280px;
            height: calc(100vh - 64px);
            box-shadow: 4px 0 12px rgba(0, 0, 0, 0.2);
        }

        /* Footer fixé en bas dans l’aside */
        aside>footer {
            margin-top: auto;
            padding-top: 12px;
            border-top: 1px solid #2e2e2ee8;
            color: #a8a7a7ff;
            font-size: 14px;
        }

        /* Liens normaux */
        aside a {
            padding: 8px 12px;
            border-radius: 6px;
            text-decoration: none;
            display: flex;
            /* pour aligner icône + texte */
            align-items: center;
            /* centrage vertical */
            gap: 8px;
            /* espace entre icône et texte */
            transition: background 0.2s;
        }

        aside a:hover {
            background: #ffffffff;
        }

        /* Icônes dans aside */
        aside .icon {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }

        /* Items avec sous-menu */
        .menu-item {
            display: flex;
            flex-direction: column;
        }

        /* Zone parent : icône + texte à gauche, flèche à droite */
        .menu-parent {
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: #ffffffff;
            transition: background 0.2s;
        }

        /* Par défaut : icônes et flèche en blanc */
        .menu-parent .menu-parent-content img,
        .menu-parent .arrow img {
            filter: brightness(0) invert(1);
            /* blanc */
            transition: filter 0.2s ease;
        }


        /* Conteneur pour icône + texte dans menu-parent */
        .menu-parent-content {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .menu-parent:hover {
            background: #fffffff1;
            color: #333;
        }

        /* Au hover du parent : icônes et flèche en gris foncé */
        .menu-parent:hover .menu-parent-content img,
        .menu-parent:hover .arrow img {
            filter: brightness(0) invert(0.2);
            /* gris foncé proche de #333 */
        }


        /* Petite flèche */
        .arrow {
            display: flex;
            align-items: center;
            transition: transform 0.2s;
            font-size: 12px;
        }





        /* Sous-menu (caché par défaut) */
        .submenu {
            max-height: 0;
            overflow: hidden;
            margin-left: 12px;
            border-left: 2px solid transparent;
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            color: white;
        }

        .submenu>a>img {
            filter: brightness(0) invert(1);
        }



        /* Ouverture du sous-menu */
        .submenu.open {
            max-height: 500px;
            border-left: 1px solid #d8d8d8ff;
            padding-left: 6px;
        }

        .submenu a {
            padding: 6px 10px;
            font-size: 14px;
            border-radius: 4px;
            color: #ffffffff;
        }

        .submenu a:hover {
            background: #ffffffff;
            cursor: pointer;
            color: #333;
        }

        .submenu a:hover>img {
            filter: none !important;
        }

        /* Bouton unique dans aside */
        .deconnexion {
            color: white;
            cursor: pointer;
        }

        .deconnexion:hover {
            color: #333;
        }

        .deconnexion>img {
            filter: brightness(0) invert(1);
        }

        .deconnexion:hover>img {
            filter: none !important;
            color: white;
        }




        /* Rotation de la flèche quand ouvert */
        .menu-item.open .arrow {
            transform: rotate(90deg);
        }


        /* ===== Main ===== */
        main {
            grid-area: main;
            background: linear-gradient(0deg,
                    #ced0d3ff 0%,
                    #dee0e3ff 30%,
                    #f7f8fcff 65%,
                    #ffffff 100%);
            /* padding: 16px;
            padding-left: 27px;
            padding-right: 27px; */
            overflow-y: auto;
        }

        #titre {
            font-size: 21px;
        }


        /* ===== Animation simple pour le contenu ===== */
        #view {
            opacity: 0;
            transform: translateY(20px);
            animation: fadeInUp 0.6s ease forwards;
        }

        @keyframes fadeInUp {
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        #display_screens {
            width: 100%;
            height: 100vh;
            transition: opacity 0.3s ease-in-out;
            opacity: 1;
        }

        #display_screens.fade {
            opacity: 0.3;
        }

        /* ===== Responsive ===== */
        @media (max-width: 1400px) {
            body {
                grid-template-columns: 1fr;
                grid-template-areas:
                    "header"
                    "main";
            }

            .menu-btn img {
                display: inline;
                width: 24px;
                height: 24px;
            }

            .menu-btn {
                cursor: pointer;
                font-size: 24px;
            }

            aside {
                transform: translateX(-100%);
                position: fixed;
                z-index: 200;
                top: 64px;
                left: 0;
                width: 280px;
                height: calc(100vh - 64px);
                box-shadow: 4px 0 12px rgba(0, 0, 0, 0.2);
            }

            #titre {
                font-size: 15px;
                margin-top: 2.3rem;
            }

            aside.show {
                transform: translateX(0);
            }

            .marge_logo {
                gap: 10px;
            }

        }



        /* Badge de notification (rouge = demandes / validations en attente) */
        .badge-notif {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            margin-left: 6px;
            font-size: 10px;
            font-weight: 700;
            color: #ffffffff;
            border-radius: 100%;
            background: rgba(255, 81, 93, 0.52);
            /* rouge vif */
            border: 1px solid rgba(250, 24, 100, 0.45);
            box-shadow: 0 0 0 3px rgba(231, 51, 81, 0.16);
        }

        /* Badge soft (orange) pour stocks faibles / contrats expirés / assurances véhicule */
        .badge-notif-soft {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 18px;
            height: 18px;
            padding: 0 4px;
            margin-left: 6px;
            font-size: 10px;
            font-weight: 700;
            color: #ffffffff;
            border-radius: 100%;
            background: rgba(255, 81, 93, 0.52);
            /* rouge vif */
            border: 1px solid rgba(250, 24, 100, 0.45);
            box-shadow: 0 0 0 3px rgba(231, 51, 81, 0.16);
        }


        .badge-role-connecte {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            background: #eef2ff;
            color: #3730a3;
            border: 1px solid #d2dcffff;
            box-shadow:
                0 1px 0 rgba(255, 255, 255, .85) inset,
                0 4px 10px #0b51f559;
            white-space: nowrap;
        }
    </style>
</head>

<body>
    <header>
        <div class="marge_logo">
            <span class="menu-btn" id="menuBtn"><img src="img/icon_menu_barre.png"
                    alt="menu_barre"></span>
            <img style="width: 100px" src="img/logo.png" alt="logo">
        </div>
        <div class="header-icons">
            <!-- badge role connecté --->
            <span class="badge-role-connecte">
                <?= htmlspecialchars($USER_ROLE_LABEL !== '' ? $USER_ROLE_LABEL : '—', ENT_QUOTES, 'UTF-8'); ?>
            </span>


            <img id="0072" onclick="window.location.href='#'" data-section="PROFILS" style="border-radius: 50px;width:28px;height:28px;"
                class="icon" src="<?= htmlspecialchars($photoUrl) ?>">
        </div>
    </header>



    <aside id="aside">

        <!-- Gestion de stock -->
        <div class="menu-item" data-section="STOCK">
            <div class="menu-parent">
                <div class="menu-parent-content">
                    <img class="icon" src="img/icon_stock.png" alt="stock">
                    Gestion de stock
                </div>
                <span class="arrow">
                    <img class="icon" style="width: 8px;height: 8px;" src="img/icon_arrow_right.png" alt="arrow">
                </span>
            </div>
            <div class="submenu">
                <a id="0073" onclick="window.location.href='#'">
                    <img class="icon" src="img/bondecommande.png">Bon de commande
                    <?php if (!empty($NOTIF['bondecommande']['total'])): ?>
                        <span class="badge-notif"><?= $NOTIF['bondecommande']['total']; ?></span>
                    <?php endif; ?>
                </a>

                <a id="0074" onclick="window.location.href='#'">
                    <img class="icon" src="img/bondereception.png">Bon de réception
                    <?php if (!empty($NOTIF['bondereception']['total'])): ?>
                        <span class="badge-notif"><?= $NOTIF['bondereception']['total']; ?></span>
                    <?php endif; ?>
                </a>

                <a id="0075" onclick="window.location.href='#'">
                    <img class="icon" src="img/bondesortie.png">Bon de sortie
                </a>

                <a id="0076" onclick="window.location.href='#'">
                    <img class="icon" src="img/bonderetour.png">Bon de retour
                </a>

                <a id="0077" onclick="window.location.href='#'">
                    <img class="icon" src="img/icon_vehicule.png">Véhicule
                    <?php if (!empty($NOTIF['vehicules']['assurance_renouveler'])): ?>
                        <span class="badge-notif-soft"><?= $NOTIF['vehicules']['assurance_renouveler']; ?></span>
                    <?php endif; ?>
                </a>

                <a id="0078" onclick="window.location.href='#'">
                    <img class="icon" src="img/icon_bureau.png">Outil de bureau
                </a>
                <a id="0079" onclick="window.location.href='#'">
                    <img class="icon" src="img/icon_lismat.png">Matériel
                </a>
                <a id="00790" onclick="window.location.href='#'">
                    <img class="icon" src="img/icon_suivi.png">Stock épuisé
                    <?php if (!empty($NOTIF['stock']['epuise_0_20'])): ?>
                        <span class="badge-notif-soft"><?= $NOTIF['stock']['epuise_0_20']; ?></span>
                    <?php endif; ?>
                </a>


            </div>
        </div>


        <!-- Ressources humaines -->
        <div class="menu-item" data-section="RH">
            <div class="menu-parent">
                <div class="menu-parent-content">
                    <img class="icon" src="img/icon_rh.png">
                    Ressources humaines
                </div>
                <span class="arrow">
                    <img class="icon" style="width: 8px;height: 8px;" src="img/icon_arrow_right.png" alt="arrow">
                </span>
            </div>
            <div class="submenu">
                <a id="007100" onclick="window.location.href='#'"><img class="icon" src="img/icon_corpsdeta.png">Enregistrer Corps d'etat</a>
                <a id="00710" onclick="window.location.href='#'"><img class="icon" src="img/icon_fournisseur.png">Fournisseur</a>
                <a id="00711" onclick="window.location.href='#'"><img class="icon" src="img/icon_prestataire.png">Prestataire</a>
                <a id="00712" onclick="window.location.href='#'"><img class="icon" src="img/icon_ouvrier.png">Ouvrier</a>
                <a id="00713" onclick="window.location.href='#'"><img class="icon" src="img/icon_technicien.png">Technicien</a>
                <a id="00714" onclick="window.location.href='#'"><img class="icon" src="img/icon_architecte.png">Architecte</a>
                <a id="00715" onclick="window.location.href='#'"><img class="icon" src="img/icon_fc.png">Comptable</a>
                <a id="00716" onclick="window.location.href='#'"><img class="icon" src="img/icon_stock.png">Gestionnaire de stock</a>
                <a id="00717" onclick="window.location.href='#'"><img class="icon" src="img/icon_chauffeur.png">Chauffeur</a>
                <a id="00718" onclick="window.location.href='#'"><img class="icon" src="img/icon_assistant.png">Assistant de direction</a>
                <a id="00719" onclick="window.location.href='#'"><img class="icon" src="img/icon_informaticien.png">Informaticien</a>
            </div>
        </div>


        <!-- Finance & Comptabilité -->
        <div class="menu-item" data-section="FC">
            <div class="menu-parent">
                <div class="menu-parent-content">
                    <img class="icon" src="img/icon_fc.png">
                    Finance & Comptabilité
                </div>
                <span class="arrow">
                    <img class="icon" style="width: 8px;height: 8px;" src="img/icon_arrow_right.png" alt="arrow">
                </span>
            </div>
            <div class="submenu">
                <a id="007200" onclick="window.location.href='#'">
                    <img class="icon" src="img/bank.png">Enregistrer une banque
                </a>

                <a id="00720" onclick="window.location.href='#'">
                    <img class="icon" src="img/bondecaisse.png">Paiement en espèce
                    <?php if (!empty($NOTIF['bondecaisse']['total'])): ?>
                        <span class="badge-notif"><?= $NOTIF['bondecaisse']['total']; ?></span>
                    <?php endif; ?>
                </a>

                <a id="00721" onclick="window.location.href='#'">
                    <img class="icon" src="img/cheque.png">Paiement par Chèque
                    <?php if (!empty($NOTIF['cheque']['total'])): ?>
                        <span class="badge-notif"><?= $NOTIF['cheque']['total']; ?></span>
                    <?php endif; ?>
                </a>

                <a id="00722" onclick="window.location.href='#'">
                    <img class="icon" src="img/icon_contrat.png">Contrat
                    <?php if (!empty($NOTIF['contrat']['total'])): ?>
                        <!-- contrats en attente (validation) -->
                        <span class="badge-notif"><?= $NOTIF['contrat']['total']; ?></span>
                    <?php endif; ?>
                </a>


                <a id="007221" onclick="window.location.href='#'">
                    <img class="icon" src="img/icon_attente.png">Contrat expiré
                    <?php if (!empty($NOTIF['contrat']['expirer_total'])): ?>
                        <!-- contrats arrivés à expiration -->
                        <span class="badge-notif-soft"><?= $NOTIF['contrat']['expirer_total']; ?></span>
                    <?php endif; ?>
                </a>


                <a id="00723" onclick="window.location.href='#'">
                    <img class="icon" src="img/icon_suivi.png">Suivis des paiements
                </a>
            </div>
        </div>


        <!-- Chantier -->
        <div class="menu-item" data-section="CHANTIERS">
            <div class="menu-parent">
                <div class="menu-parent-content">
                    <img class="icon" src="img/icon_chantier.png">
                    Chantier
                </div>
                <span class="arrow">
                    <img class="icon" style="width: 8px;height: 8px;" src="img/icon_arrow_right.png" alt="arrow">
                </span>
            </div>
            <div class="submenu">
                <a id="00724" onclick="window.location.href='#'">
                    <img class="icon" src="img/icon_reglages.png">Dossier
                    <?php if (!empty($NOTIF['chantiers']['en_cours'])): ?>
                        <span class="badge-notif"><?= $NOTIF['chantiers']['en_cours']; ?></span>
                    <?php endif; ?>
                </a>

                <a id="00726" onclick="window.location.href='#'">
                    <img class="icon" src="img/icon_rappo.png">Rapports
                    <?php if (!empty($NOTIF['chantiers']['rapport_attente'])): ?>
                        <span class="badge-notif"><?= $NOTIF['chantiers']['rapport_attente']; ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>


        <!-- Paramètre -->
        <div class="menu-item" data-section="PARAMETRES">
            <div class="menu-parent">
                <div class="menu-parent-content">
                    <img class="icon" src="img/icon_parametre.png">
                    Paramètre
                </div>
                <span class="arrow">
                    <img class="icon" style="width: 8px;height: 8px;" src="img/icon_arrow_right.png" alt="arrow">
                </span>
            </div>
            <div class="submenu">
                <a id="00727" onclick="window.location.href='#'"><img class="icon" src="img/icon_reglages.png">Rôle</a>
                <a id="00730" onclick="window.location.href='#'"><img class="icon" src="img/icon_bloquer.png">Utilisateur</a>
            </div>
        </div>


        <!-- Administration -->
        <div class="menu-item" data-section="ADMINISTRATION">
            <div class="menu-parent">
                <div class="menu-parent-content">
                    <img class="icon" src="img/icon_app.png">
                    Administration
                </div>
                <span class="arrow">
                    <img class="icon" style="width: 8px;height: 8px;" src="img/icon_arrow_right.png" alt="arrow">
                </span>
            </div>
            <div class="submenu">
                <a id="00734" onclick="window.location.href='#'">
                    <img class="icon" src="img/icon_reglages.png">Département
                </a>

                <a id="00737" onclick="window.location.href='#'">
                    <img class="icon" src="img/icon_demande.png">Toute les demandes
                    <?php if (!empty($NOTIF['demande']['attente'])): ?>
                        <span class="badge-notif"><?= $NOTIF['demande']['attente']; ?></span>
                    <?php endif; ?>
                </a>

                <a id="00738" onclick="window.location.href='#'">
                    <img class="icon" src="img/icon_evaluation.png">Evaluation
                </a>
            </div>
        </div>


        <!-- Déconnexion -->
        <a href="php/logout.php" class="deconnexion">
            <img class="icon" src="img/icon_deco.png" alt="">Déconnexion
        </a>

        <!-- ---- marge ------  -->
        <a href="#" style="visibility: hidden;"><img class="icon" src="img/icon_deco.png" alt="marge">marge</a>
        <a href="#" style="visibility: hidden;"><img class="icon" src="img/icon_deco.png" alt="marge">marge</a>

        <footer>
            &copy; Socoexim 2025
        </footer>
    </aside>



    <main>
        <div id="view">

            <iframe id="display_screens" src="" frameborder="0"></iframe>

            <script>
                document.addEventListener("DOMContentLoaded", function() {
                    const iframe = document.getElementById("display_screens");
                    const titre = document.getElementById("titre");
                    const triggers = document.querySelectorAll("[id^='007']");

                    // Dictionnaire des ID vers les chemins
                    const pageMap = {

                        //profils
                        "0072": "profils/view_profil.php",

                        //gestion de stock
                        "0073": "fournisseurs/view_bondecommandemateriaux.php",
                        "0074": "fournisseurs/check_bondecommandemateriaux.php",
                        "0075": "ouvriers/check_bondesortie.php",
                        "0076": "ouvriers/check_bonderetour.php",
                        "0077": "vehicules/view_vehicule.php",
                        "0078": "outils/view_outil.php",
                        "0079": "materiaux/view_materiaux.php",
                        "00790": "stocks/view_suivistock.php",

                        //resoource humaine
                        "007100": "corpsdetat/view_corpsdetat.php",
                        "00710": "fournisseurs/view_fournisseur.php",
                        "00711": "prestataires/view_prestataire.php",
                        "00712": "ouvriers/view_ouvrier.php",
                        "00713": "techniciens/view_technicien.php",
                        "00714": "architectes/view_architecte.php",
                        "00715": "comptables/view_comptable.php",
                        "00716": "gestionnairedestocks/view_gestionnairedestock.php",
                        "00717": "chauffeurs/view_chauffeur.php",
                        "00718": "assistantdirections/view_assistantdirection.php",
                        "00719": "informaticiens/view_informaticien.php",

                        //finance et comptabilité
                        "007200": "banks/view_bank.php",
                        "00720": "ouvriers/view_bondecaisse.php",
                        "00721": "fournisseurs/view_cheque.php",
                        "00722": "techniciens/view_techniciencontrat.php",
                        "007221": "expirations/view_contratexpire.php",
                        "00723": "ouvriers/view_suividepaiement.php",


                        //chantier
                        "00724": "chantiers/view_chantier.php",
                        "00726": "chantiers/view_rapportchantier.php",


                        //paramètre
                        "00727": "parametres/view_role.php",
                        "00730": "parametres/view_bloquercompte.php",


                        //administration
                        "00734": "departements/view_departement.php",
                        "00737": "demandes/view_demande.php",
                        "00738": "evaluations/view_evaluer.php",


                    };

                    // Fonction pour charger une page dans l’iframe 
                    function loadPageById(id) {
                        const page = pageMap[id];

                        if (page) {
                            iframe.classList.add("fade");
                            setTimeout(() => {
                                iframe.src = page;
                                iframe.classList.remove("fade");
                            }, 150);
                        } else {
                            console.warn("Page non définie pour l’ID :", id);
                        }
                    }

                    // 🔥 Chargement automatique d’une page par défaut
                    const defaultId = "00790"; // ← change ici si tu veux une autre page par défaut
                    loadPageById(defaultId);

                    // 🔁 Écoute des clics sur tous les éléments avec ID chiffré
                    triggers.forEach(el => {
                        el.addEventListener("click", function(e) {
                            e.preventDefault();
                            loadPageById(this.id);
                        });
                    });
                });
            </script>

        </div>
    </main>

    <script>
        const aside = document.getElementById('aside');
        const menuBtn = document.getElementById('menuBtn');

        menuBtn.addEventListener('click', () => {
            // Sur mobile/tablette, toggle class 'show'
            aside.classList.toggle('show');
        });

        // Optionnel: clic hors de l'aside pour fermer sur mobile
        window.addEventListener('click', e => {
            if (window.innerWidth <= 960 && !aside.contains(e.target) && !menuBtn.contains(e.target)) {
                aside.classList.remove('show');
            }
        });

        document.querySelectorAll('.menu-parent').forEach(parent => {
            parent.addEventListener('click', () => {
                const item = parent.parentElement;
                const submenu = item.querySelector('.submenu');

                item.classList.toggle('open');
                submenu.classList.toggle('open');
            });
        });
    </script>

    <!-- /* =============================
     * 2) Badge notification
     * ============================= */ -->

    <script>
        // Rafraîchissement des badges de notifications dans le menu
        (function() {

            // Map pour les badges rouges (attente)
            const NOTIF_MAP_RED = {
                "0073": ["bondecommande", "total"], // Bon de commande
                "0074": ["bondereception", "total"], // Bon de réception
                "00720": ["bondecaisse", "total"], // Paiement en espèce
                "00721": ["cheque", "total"], // Paiement par Chèque
                "00722": ["contrat", "total"], // Contrat en attente
                "00724": ["chantiers", "en_cours"], // Dossier chantier
                "00726": ["chantiers", "rapport_attente"], // Rapports chantier
                "00737": ["demande", "attente"] // Toutes les demandes
            };

            // Map pour les badges orange soft (alertes « à suivre »)
            const NOTIF_MAP_SOFT = {
                "0077": ["vehicules", "assurance_renouveler"], // Assurances véhicule à renouveler
                "007221": ["contrat", "expirer_total"], // Contrats expirés
                "00790": ["stock", "epuise_0_20"] // Stocks épuisés (0 → 20)
            };

            function applyNotifCountsForMap(data, map, cssClass) {
                Object.entries(map).forEach(([id, path]) => {
                    const a = document.getElementById(id);
                    if (!a) return;

                    const [k1, k2] = path;
                    const count = (data[k1] && data[k1][k2]) ? parseInt(data[k1][k2], 10) : 0;

                    let badge = a.querySelector('.' + cssClass);

                    if (count > 0) {
                        if (!badge) {
                            badge = document.createElement('span');
                            badge.className = cssClass;
                            a.appendChild(badge);
                        }
                        badge.textContent = count;
                        badge.style.display = 'inline-flex';
                    } else {
                        if (badge) {
                            badge.remove();
                        }
                    }
                });
            }

            function applyNotifCounts(data) {
                // rouge
                applyNotifCountsForMap(data, NOTIF_MAP_RED, 'badge-notif');
                // orange soft
                applyNotifCountsForMap(data, NOTIF_MAP_SOFT, 'badge-notif-soft');
            }

            function refreshNotifBadges() {
                fetch('notifications/notif_counters_ajax.php', {
                        method: 'GET',
                        cache: 'no-store'
                    })
                    .then(r => r.json())
                    .then(j => {
                        if (!j || j.status !== 'success' || !j.data) return;
                        applyNotifCounts(j.data);
                    })
                    .catch(err => {
                        console.error('Erreur refresh notifications:', err);
                    });
            }

            // 1er chargement
            document.addEventListener('DOMContentLoaded', function() {
                refreshNotifBadges();
            });

            // Rafraîchissement périodique (toutes les 5 secondes)
            setInterval(refreshNotifBadges, 5000);

        })();
    </script>




    <!-- /* =============================
 * 2) Deconnexion avec confirmation
 * ============================= */ -->

    <!-- FLASH overlay -->
    <div class="flash-overlay" id="flashOverlay" aria-hidden="true" style="display:none;">
        <div class="flash-modal" role="dialog" aria-labelledby="flashTitle" aria-modal="true" tabindex="-1"
            style="width:640px;max-width:94vw;background:#fff;color:#111;border:1px solid #e5e7eb;border-radius:16px;box-shadow:0 24px 60px rgba(0,0,0,.25);transform:translateY(6px) scale(.98);opacity:0;animation:modalIn .2s ease forwards;">
            <header style="display:flex;align-items:center;gap:10px;padding:14px 16px;border-bottom:1px solid #f0f0f0;font-weight:700">
                <img class="icon" src="img/icon_valide.png" alt="" style="width:22px;height:22px">
                <div id="flashTitle">Information</div>
                <button class="btn" style="margin-left:auto;padding:6px 10px" id="flashClose">×</button>
            </header>
            <div class="content" id="flashContent" style="padding:16px;line-height:1.55;color:#333"></div>
            <div class="actions" style="display:flex;justify-content:flex-end;gap:10px;padding:0 16px 16px">
                <button type="button" class="btn" id="flashCancel">Fermer</button>
                <button type="button" class="btn" id="flashOk">OK</button>
            </div>
        </div>
    </div>

    <style>
        /* Anim et backdrop minimal (copie du style utilisé en profil) */
        .flash-overlay {
            position: fixed;
            inset: 0;
            align-items: center;
            justify-content: center;
            background: rgba(0, 0, 0, .45);
            backdrop-filter: blur(8px);
            -webkit-backdrop-filter: blur(8px);
            z-index: 1000
        }

        .flash-overlay.open {
            display: flex
        }

        @keyframes modalIn {
            to {
                opacity: 1;
                transform: translateY(0) scale(1)
            }
        }

        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            padding: 11px 14px;
            border: 0;
            border-radius: 14px;
            cursor: pointer;
            color: #fff;
            background: linear-gradient(0deg, #000 10%, #2e2e2e 65%, #474747 100%);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .25), 0 6px 18px rgba(0, 0, 0, .18);
            backdrop-filter: blur(2px)
        }
    </style>

    <script>
        // -------- Flash helpers (même logique que view_profil) --------
        const FLASH = (() => {
            const overlay = document.getElementById('flashOverlay');
            const titleEl = document.getElementById('flashTitle');
            const contentEl = document.getElementById('flashContent');
            const iconEl = overlay.querySelector('header img.icon');
            const btnOk = document.getElementById('flashOk');
            const btnCancel = document.getElementById('flashCancel');
            const btnClose = document.getElementById('flashClose');
            let onOkCb = null;

            function open({
                type = 'success',
                title = 'Information',
                html = '',
                messages = [],
                onOk = null
            } = {}) {
                iconEl.src = type === 'success' ? 'img/icon_valide.png' : 'img/icon_annuler.png';
                titleEl.textContent = title;
                contentEl.innerHTML = html || (messages.length ?
                    (messages.length === 1 ? `<p>${messages[0]}</p>` : `<ul>${messages.map(m=>`<li>${m}</li>`).join('')}</ul>`) :
                    '');
                onOkCb = (typeof onOk === 'function') ? onOk : null;
                overlay.classList.add('open');
                overlay.style.display = 'flex';
                overlay.setAttribute('aria-hidden', 'false');
            }

            function close() {
                overlay.classList.remove('open');
                overlay.style.display = 'none';
                overlay.setAttribute('aria-hidden', 'true');
                onOkCb = null;
            }

            btnOk.addEventListener('click', () => {
                if (onOkCb) {
                    const cb = onOkCb;
                    onOkCb = null;
                    cb(close);
                } else {
                    close();
                }
            });
            btnCancel.addEventListener('click', close);
            btnClose.addEventListener('click', close);
            overlay.addEventListener('click', (e) => {
                if (e.target === overlay) close();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') close();
            });

            return {
                open,
                close,
                btnOk,
                btnCancel
            };
        })();

        // -------- Confirmation avant déconnexion --------
        (() => {
            const link = document.querySelector('a.deconnexion');
            if (!link) return;

            link.addEventListener('click', (e) => {
                e.preventDefault();
                const url = link.getAttribute('href') || 'php/logout.php';

                // Ouvre la modale de confirmation
                FLASH.open({
                    type: 'error',
                    title: 'Déconnexion',
                    messages: ['Voulez-vous vraiment vous déconnecter ?'],
                    onOk: () => {
                        window.location.href = url;
                    } // confirme → redirection vers logout
                });

                // Libellés des boutons
                FLASH.btnOk.textContent = 'Oui, me déconnecter';
                FLASH.btnCancel.textContent = 'Annuler';
            });
        })();
    </script>

    <script>
        (function() {
            fetch('parametres/controllers/07_list_my_sections.php', {
                    method: 'POST'
                })
                .then(r => r.json())
                .then(d => {
                    if (!d || d.status !== 'success') return;
                    const allowed = new Set(d.codes || []);
                    document.querySelectorAll('[data-section]').forEach(el => {
                        const code = el.getAttribute('data-section');
                        el.style.display = allowed.has(code) ? '' : 'none';
                    });
                })
                .catch(() => {
                    /* silencieux */
                });
        })();
    </script>

</body>

</html>