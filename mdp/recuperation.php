<?php
// Toujours démarrer la session en premier
session_start();

if (isset($_SESSION["user_id"])) {
    header('Location: ../pannel.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Socoexim | Société de Construction et d'Expertise Immobilière</title>
    <link rel="icon" href="../img/icon.png" sizes="32x32">
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
        }

        body {
            background: linear-gradient(0deg,
                    rgba(148, 148, 148, 1) 0%,
                    rgba(255, 255, 255, 1) 52%,
                    rgba(235, 235, 235, 1) 100%);
            background-repeat: no-repeat;
            background-attachment: fixed;
            background-size: cover;
            overflow: hidden;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body>footer {
            text-align: center;
            color: #5c5c5c;
            font-size: 14px;
            position: fixed;
            bottom: 30px;
            width: 100%;

        }

        main {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
        }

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

        form {
            width: 100%;
            display: flex;
            flex-direction: column;
            height: auto;
            gap: 5px;
            padding: 25px;
            margin: 29% 0;
        }

        form>label {
            color: #656565;
        }

        form>label[for="password"] {
            margin-top: 9px;
        }

        form>img {
            width: 100px;
            margin: 0 auto;
        }

        form>p {
            text-align: start;
            color: #2f2f2fff;
            font-size: 13px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 3px;
        }

        form>p>img {
            width: 18px;
        }

        form>input {
            border: 1px solid rgba(0, 0, 0, 0);
            border-bottom-right-radius: 20px;
            border-bottom-left-radius: 20px;
            padding: 11px;
            box-shadow: 0px 0px 30px 0px #1c1c1c3f;
            outline: none;
        }

        form>input:focus {
            outline: none;
        }

        form>button[type='submit'] {
            padding: 11px;
            margin-top: 20px;
            color: white;
            background: #000000;
            background: linear-gradient(0deg, rgba(0, 0, 0, 1) 10%, rgba(46, 46, 46, 1) 65%, rgba(71, 71, 71, 1) 100%);
            border-right: 1px solid #ddd;
            box-shadow: 0px 30px 30px 0px #00000080;
            border-bottom-left-radius: 20px;
            border-bottom-right-radius: 20px;
            border: none;
        }

        /* ===== Flash modal (même que view_profil) ===== */
        .flash-overlay {
            position: fixed;
            inset: 0;
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        .flash-overlay.open {
            display: flex;
        }

        .flash-modal {
            width: 640px;
            max-width: 94vw;
            background: #fff;
            color: #111;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, .25);
            transform: translateY(6px) scale(.98);
            opacity: 0;
            animation: modalIn .2s ease forwards;
        }

        @keyframes modalIn {
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .flash-modal header {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 14px 16px;
            border-bottom: 1px solid #f0f0f0;
            font-weight: 700;
        }

        .flash-modal header .icon {
            width: 22px;
            height: 22px;
        }

        .flash-modal .content {
            padding: 16px;
            line-height: 1.55;
            color: #333;
        }

        .flash-modal .actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding: 0 16px 16px;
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
            background: linear-gradient(0deg, rgba(0, 0, 0, 1) 10%, rgba(46, 46, 46, 1) 65%, rgba(71, 71, 71, 1) 100%);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, .25), 0 6px 18px rgba(0, 0, 0, .18);
            backdrop-filter: blur(2px);
        }
    </style>
</head>

<body>

    <main id="view">
        <form id="loginForm" method="post">
            <p>
                <img src="../img/icon_back.png" alt="back" onclick="window.location.href='../connexion/connexion.php'">
                Retour
            </p>

            <img src="../img/logo.png" alt="scoexim">

            <!-- Libellé centré 13px -->
            <div style="text-align:center;font-size:15px;margin:8px 0;color:#0f0f0f;">Recupérer votre compte</div>

            <label for="email">Votre email</label>
            <input type="email" name="email" placeholder="example@gmail.com" autocomplete="off" required>

            <label for="code_secret">Code secret du compte</label>
            <input type="text" name="code_secret" placeholder="Ex: A1B2C3D4" autocomplete="off" required>

            <button type="submit">Récupérer mon compte</button>
        </form>

        <!-- FLASH overlay (copie view_profil) -->
        <div class="flash-overlay" id="flashOverlay" aria-hidden="true">
            <div class="flash-modal" role="dialog" aria-labelledby="flashTitle" aria-modal="true" tabindex="-1">
                <header>
                    <img class="icon" src="../img/icon_valide.png" alt="">
                    <div id="flashTitle">Information</div>
                    <button class="btn" style="margin-left:auto;padding:6px 10px" id="flashClose">×</button>
                </header>
                <div class="content" id="flashContent"></div>
                <div class="actions">
                    <button type="button" class="btn" id="flashCancel">Fermer</button>
                    <button type="button" style="display:none;" class="btn" id="flashOk">OK</button>
                </div>
            </div>
        </div>
    </main>

    <footer>&copy; Socoexim 2025</footer>

    <script>
        /* ===== Flash helpers (identiques view_profil) ===== */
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
                iconEl.src = type === 'success' ? '../img/icon_valide.png' : '../img/icon_annuler.png';
                titleEl.textContent = title;
                contentEl.innerHTML = html || '';
                if (!html) {
                    if (messages && messages.length) {
                        contentEl.innerHTML = (messages.length === 1) ?
                            '<p>' + messages[0] + '</p>' :
                            '<ul>' + messages.map(m => '<li>' + m + '</li>').join('') + '</ul>';
                    }
                }
                onOkCb = (typeof onOk === 'function') ? onOk : null;
                overlay.classList.add('open');
                overlay.setAttribute('aria-hidden', 'false');
            }

            function close() {
                overlay.classList.remove('open');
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

        /* ===== Envoi récupération (AJAX) ===== */
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            let formData = new FormData(this);

            fetch('controllers/recupmdp.php', {
                    method: 'POST',
                    body: formData
                })
                .then(async res => {
                    const ct = res.headers.get('content-type') || '';
                    const data = ct.includes('application/json') ? await res.json() : {
                        status: 'error',
                        message: await res.text()
                    };
                    if (!res.ok) throw new Error(data.message || 'Erreur réseau');
                    return data;
                })
                .then(data => {
                    FLASH.open({
                        type: data.status === 'success' ? 'success' : 'error',
                        title: data.status === 'success' ? 'Succès' : 'Information',
                        messages: [data.message || '']
                    });
                    if (data.status === 'success') {
                        // Un seul bouton suffit visuellement, laisse quand même OK/Fermer fonctionnels
                        setTimeout(() => {
                            if (data.redirect) window.location.href = data.redirect;
                        }, 1500);
                    }
                })
                .catch(() => {
                    FLASH.open({
                        type: 'error',
                        title: 'Erreur',
                        messages: ['Erreur de connexion au serveur']
                    });
                });
        });
    </script>

</body>

</html>