<?php

declare(strict_types=1);

// Vérifie session et donne $user minimal + $link
include('../php/verify_session.php'); // redirige si non connecté

$flash = null; // pour éviter un "Undefined variable: flash"

// Assure l'ID utilisé par la requête
$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0 && isset($user['id'])) {
    $userId = (int)$user['id'];
}

/* =======================
 * Lecture du profil (avec rôle)
 * ======================= */
$roleName = 'Utilisateur';

if ($userId > 0) {
    $sql = "SELECT u.*, r.name AS role_name
            FROM users u
            LEFT JOIN roles r ON r.id = u.role_id
            WHERE u.id = ? LIMIT 1";
    if ($stmt = mysqli_prepare($link, $sql)) {
        mysqli_stmt_bind_param($stmt, 'i', $userId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        if ($row) {
            $user = $row; // enrichit $user (photo, email, etc.)
        }
    }
    $roleName = $user['role_name'] ?? $roleName;
}

// Valeurs par défaut pour la vue si besoin
if (!$user) {
    $user = ['surnom' => '', 'nom' => '', 'email' => '', 'photo' => null];
}

// OBJET pour l'affichage + URL photo
$u = (object)$user;
$photoUrl = '../' . ($u->photo ?: 'photo/user.png');
?>


<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Socoexim | Mon profil</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="../img/icon.png" sizes="32x32">
    <style>
        /* Base */
        *,
        :before,
        :after {
            box-sizing: border-box
        }

        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            font-size: 11px;
            color: #1f2937;
            background: linear-gradient(0deg,
                    #ced0d3ff 0%,
                    #dee0e3ff 30%,
                    #f7f8fcff 65%,
                    #ffffff 100%);
            background-attachment: fixed;
            background-repeat: no-repeat;
            background-size: cover
        }

        a {
            color: #111;
            text-decoration: none
        }

        .wrap {
            max-width: 1200px;
            margin: 0 auto;
            padding: 18px 25px 40px
        }

        /* Header profil */
        .profile-head {
            display: flex;
            align-items: center;
            gap: 16px;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 14px;
            box-shadow: 0 12px 28px rgba(0, 0, 0, .06);
            margin: 14px 0
        }

        .avatar {
            width: 78px;
            height: 78px;
            border-radius: 999px;
            flex: 0 0 auto;
            background: #f1f5f9;
            overflow: hidden;
            border: 1px solid #e5e7eb
        }

        .avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block
        }

        .pinfo {
            display: flex;
            flex-direction: column;
            gap: 4px
        }

        .pinfo .name {
            font-weight: 800;
            font-size: 13px;
            color: #111
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 10px;
            border-radius: 999px;
            background: #eef2ff;
            color: #3730a3;
            border: 1px solid #e0e7ff;
            font-weight: 700
        }

        .change-photo {
            color: #0f172a;
            opacity: .7;
            cursor: pointer
        }

        .change-photo:hover {
            opacity: 1;
            text-decoration: underline
        }

        /* Card / Form */
        .card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            padding: 16px;
            box-shadow: 0 12px 28px rgba(0, 0, 0, .06)
        }

        .grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px
        }

        .field {
            display: flex;
            flex-direction: column;
            gap: 6px
        }

        label {
            color: #6b7280
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            width: 100%;
            border: 1px solid #e8e8e8;
            border-radius: .3rem;
            padding: 12px;
            background: #fff;
            outline: none;
            font-size: 11px
        }

        /* Boutons gradient sombre */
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
            backdrop-filter: blur(2px)
        }

        .actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
            margin-top: 12px
        }

        /* Modal Flash */
        .flash-overlay {
            position: fixed;
            inset: 0;
            display: none;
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

        .flash-modal {
            width: 640px;
            max-width: 94vw;
            background: #fff;
            color: #111;
            border: 1px solid #e5e7eb;
            border-radius: 16px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, .25);
            animation: modalIn .2s ease forwards;
            transform: translateY(6px) scale(.98);
            opacity: 0
        }

        @keyframes modalIn {
            to {
                opacity: 1;
                transform: translateY(0) scale(1)
            }
        }

        .flash-modal header {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 14px 16px;
            border-bottom: 1px solid #f0f0f0;
            font-weight: 700
        }

        .flash-modal header .icon {
            width: 22px;
            height: 22px
        }

        .flash-modal .content {
            padding: 16px;
            line-height: 1.55;
            color: #333
        }

        .flash-modal .actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding: 0 16px 16px
        }

        /* Zone drag/drop */
        .drop {
            margin: 14px;
            border: 2px dashed #cbd5e1;
            border-radius: 14px;
            padding: 18px;
            background: #f8fafc;
            text-align: center;
            color: #475569
        }

        .drop.highlight {
            background: #eef2ff;
            border-color: #93c5fd;
            color: #1e293b
        }

        .drop input {
            display: none
        }

        .preview {
            margin: 12px auto 0;
            width: 180px;
            height: 180px;
            border-radius: 999px;
            overflow: hidden;
            border: 1px solid #e5e7eb;
            background: #fff
        }

        .preview img {
            width: 100%;
            height: 100%;
            object-fit: cover
        }

        /* Password toggle */
        .pwd-wrap {
            position: relative
        }

        .pwd-wrap input {
            width: 100%;
            padding-right: 42px
        }

        .pwd-toggle {
            position: absolute;
            right: 8px;
            top: 50%;
            transform: translateY(-50%);
            width: 28px;
            height: 28px;
            display: grid;
            place-items: center;
            background: transparent;
            border: 0;
            cursor: pointer;
            opacity: .7
        }

        .pwd-toggle:hover {
            opacity: 1
        }

        .pwd-toggle img {
            width: 20px;
            height: 20px;
            pointer-events: none
        }

        @media (max-width:640px) {
            .grid {
                grid-template-columns: 1fr
            }
        }
    </style>
</head>

<body>

    <div class="wrap">
        <div style="margin-bottom:1.5rem;">
            <h2 style="margin:0"><b>Profil</b></h2>
            <div style="font-size:12px;">Changer vos informations ou le mot de passe du compte</div>
        </div>

        <!-- En-tête profil -->
        <section class="profile-head">
            <div class="avatar" id="avatarBox">
                <img id="avatarImg" src="<?= htmlspecialchars($photoUrl) ?>" alt="Photo de profil">
            </div>

            <div class="pinfo">
                <div class="name"><?= htmlspecialchars($u->surnom ?: ($u->nom ?: 'Utilisateur')) ?></div>
                <a class="change-photo" id="openUpload" style="display: none;">Modifier la photo profil</a>
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
                    <span class="badge" title="Rôle"><?= htmlspecialchars($roleName ?: 'Utilisateur') ?></span>
                </div>
            </div>
        </section>

        <!-- Formulaire -->
        <section class="card">
            <form id="profileForm" method="POST" action="" autocomplete="off" style="display:flex;flex-direction:column;gap:12px">
                <div class="grid">
                    <div class="field">
                        <label for="surnom">Surnom</label>
                        <input type="text" id="surnom" name="surnom" value="<?= htmlspecialchars($u->surnom ?? '') ?>" required>
                    </div>
                    <div class="field">
                        <label for="nom">Nom</label>
                        <input type="text" id="nom" name="nom" value="<?= htmlspecialchars($u->nom ?? '') ?>" required>
                    </div>
                    <div class="field">
                        <label for="email">Adresse email</label>
                        <input type="email" id="email" name="email" value="<?= htmlspecialchars($u->email ?? '') ?>" required>
                    </div>
                    <div class="field">
                        <label for="password">Nouveau mot de passe (optionnel)</label>
                        <div class="pwd-wrap">
                            <input type="password" id="password" name="password" placeholder="********" autocomplete="new-password">
                            <button type="button" class="pwd-toggle" aria-label="Afficher le mot de passe" aria-pressed="false" title="Afficher le mot de passe">
                                <img src="../img/eye.png" alt="">
                            </button>
                        </div>
                    </div>
                </div>
                <div class="actions">
                    <button type="submit" class="btn" name="save_profile" value="1" id="saveBtn">Enregistrer</button>
                </div>
            </form>
        </section>
    </div>

    <!-- FLASH overlay -->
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
                <button type="button" class="btn" id="flashOk">OK</button>
            </div>
        </div>
    </div>

    <!-- Template contenu drag/drop -->
    <template id="photoTpl">
        <div>
            <div class="drop" id="dropZone">
                <input type="file" id="fileInput" accept="image/*">
                <div>Glissez-déposez une image ici, ou <a href="#" id="pickFile">parcourez</a></div>
                <div class="preview" id="preview" style="display:none"><img id="previewImg" alt=""></div>
            </div>
        </div>
    </template>

    <script>
        // -------- Flash helpers --------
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
                ok = 'OK',
                cancel = 'Fermer',
                onOk = null
            } = {}) {
                iconEl.src = type === 'success' ? '../img/icon_valide.png' : '../img/icon_annuler.png';
                titleEl.textContent = title;
                contentEl.innerHTML = html || '';
                if (!html) {
                    if (messages && messages.length) {
                        if (messages.length === 1) contentEl.innerHTML = '<p>' + messages[0] + '</p>';
                        else contentEl.innerHTML = '<ul>' + messages.map(m => '<li>' + m + '</li>').join('') + '</ul>';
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
                    const c = onOkCb;
                    onOkCb = null;
                    c(close);
                } else close();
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
                contentEl,
                btnOk
            };
        })();

        // -------- Afficher flash si PHP a préparé $flash --------
        <?php if (!empty($flash) && is_array($flash)): ?>
            FLASH.open({
                type: <?= json_encode($flash['type'] ?? 'success') ?>,
                title: <?= json_encode(($flash['type'] ?? '') === 'success' ? 'Opération réussie' : 'Erreur') ?>,
                messages: <?= json_encode($flash['messages'] ?? []) ?>
            });
        <?php endif; ?>

        // -------- Upload photo dans le flash --------
        const openUpload = document.getElementById('openUpload');
        const avatarImg = document.getElementById('avatarImg');

        openUpload?.addEventListener('click', (e) => {
            e.preventDefault();

            FLASH.btnOk.style.display = ''; // montrer à nouveau
            FLASH.btnOk.textContent = 'Enregistrer'; // libellé normal

            FLASH.open({
                type: 'success',
                title: 'Modifier la photo de profil',
                html: ''
            });
            FLASH.contentEl.innerHTML = '';
            FLASH.contentEl.appendChild(document.getElementById('photoTpl').content.cloneNode(true));

            const dropZone = FLASH.contentEl.querySelector('#dropZone');
            const fileInput = FLASH.contentEl.querySelector('#fileInput');
            const pickFile = FLASH.contentEl.querySelector('#pickFile');
            const preview = FLASH.contentEl.querySelector('#preview');
            const previewImg = FLASH.contentEl.querySelector('#previewImg');

            let pickedFile = null;

            function setPreview(file) {
                const reader = new FileReader();
                reader.onload = e => {
                    previewImg.src = e.target.result;
                    preview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            }

            function clearPreview() {
                preview.style.display = 'none';
                previewImg.src = '';
                fileInput.value = '';
                pickedFile = null;
            }

            pickFile.addEventListener('click', (ev) => {
                ev.preventDefault();
                fileInput.click();
            });
            fileInput.addEventListener('change', (ev) => {
                const f = ev.target.files?.[0];
                if (!f) return;
                pickedFile = f;
                setPreview(f);
            });

            ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(ev => {
                dropZone.addEventListener(ev, e => {
                    e.preventDefault();
                    e.stopPropagation();
                });
            });
            ['dragenter', 'dragover'].forEach(ev => dropZone.addEventListener(ev, () => dropZone.classList.add('highlight')));
            ['dragleave', 'drop'].forEach(ev => dropZone.addEventListener(ev, () => dropZone.classList.remove('highlight')));
            dropZone.addEventListener('drop', e => {
                const f = e.dataTransfer?.files?.[0];
                if (!f) return;
                pickedFile = f;
                setPreview(f);
            });

            FLASH.btnOk.textContent = 'Enregistrer';
            FLASH.btnOk.onclick = async () => {
                if (!pickedFile) {
                    FLASH.open({
                        type: 'error',
                        title: 'Erreur',
                        messages: ['Aucune image sélectionnée.']
                    });
                    return;
                }
                FLASH.btnOk.disabled = true;
                try {
                    const fd = new FormData();
                    fd.append('action', 'upload_photo');
                    fd.append('photo', pickedFile);

                    const res = await fetch('controllers/recup_profil.php', {
                        method: 'POST',
                        body: fd
                    });

                    if (!res.ok) {
                        const txt = await res.text();
                        throw new Error('HTTP ' + res.status + ' – ' + txt.slice(0, 120));
                    }

                    let data, ct = res.headers.get('content-type') || '';
                    if (ct.includes('application/json')) {
                        data = await res.json();
                    } else {
                        const txt = await res.text();
                        throw new Error(txt || 'Réponse inattendue.');
                    }

                    if (data.status !== 'success') {
                        FLASH.open({
                            type: 'error',
                            title: 'Erreur',
                            messages: [data.message || 'Échec de l’envoi.']
                        });
                    } else {
                        if (data.url) avatarImg.src = data.url + '?t=' + Date.now();
                        FLASH.open({
                            type: 'success',
                            title: 'Opération réussie',
                            messages: ['Photo mise à jour.']
                        });
                        FLASH.btnOk.style.display = 'none';
                    }
                } catch (e) {
                    FLASH.open({
                        type: 'error',
                        title: 'Erreur',
                        messages: ['Erreur réseau.']
                    });
                } finally {
                    FLASH.btnOk.disabled = false;
                }
            };
        });

        // -------- Toggle mot de passe --------
        (function() {
            const input = document.getElementById('password');
            const btn = document.querySelector('.pwd-toggle');
            const img = btn.querySelector('img');
            const showSrc = '../img/eye.png';
            const hideSrc = '../img/eye.png'; // même visuel

            function toggle() {
                const shown = input.type === 'text';
                if (shown) {
                    input.type = 'password';
                    btn.setAttribute('aria-pressed', 'false');
                    btn.title = 'Afficher le mot de passe';
                    img.src = showSrc;
                } else {
                    input.type = 'text';
                    btn.setAttribute('aria-pressed', 'true');
                    btn.title = 'Masquer le mot de passe';
                    img.src = hideSrc;
                }
                input.focus({
                    preventScroll: true
                });
            }
            btn.addEventListener('click', toggle);
            btn.addEventListener('mousedown', e => e.preventDefault());
        })();
    </script>

      <script>
        // ⚑ code de cette section (doit correspondre à controllers/03_lister_sections.php)
        const SECTION_CODE = 'PROFILS';

        // Chemin vers le contrôleur (ajuste le ../ selon l’emplacement de la vue)
        const ACCESS_URL = '../parametres/controllers/06_can_access.php';

        (function guard() {
            const bodyHtml = document.body.innerHTML;
            fetch(ACCESS_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
                    },
                    body: new URLSearchParams({
                        section: SECTION_CODE
                    }).toString()
                })
                .then(r => r.json())
                .then(d => {
                    if (!d || d.status !== 'success' || d.allowed !== 1) {
                        // Vue bloquée proprement (aucune alerte)
                        document.body.innerHTML =
                            '<div style="min-height:100vh;display:flex;align-items:center;justify-content:center;background:#fff">' +
                            '<div style="text-align:center">' +
                            '<img src="../img/icon_annuler.png" style="width:42px;height:42px;opacity:.7">' +
                            '<div style="margin-top:8px;font-weight:800;font-size:14px">Accès interdit</div>' +
                            '<div style="color:#6b7280;margin-top:4px">Vous n’avez pas les permissions pour cette section.</div>' +
                            '</div>' +
                            '</div>';
                    }
                })
                .catch(() => {
                    /* en cas d’erreur réseau : on ne casse pas la page */ });
        })();
    </script>
</body>

</html>