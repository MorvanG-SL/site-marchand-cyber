function verifierConnexion() {
    let login = document.getElementById("login").value;
    let password = document.getElementById("mdp").value;
    let checkconnexion = document.getElementById("connexion").checked;
    let domaine = document.getElementById("domaine").value;
    let message = document.getElementById("messageErreur");

    message.textContent = "";

    if (login.length < 7) {
        message.textContent = "Le login doit contenir au moins 7 caractères.";
    }
    else if (password === "") {
        message.textContent = "Le mot de passe ne peut pas être vide.";
    }
    else if (!checkconnexion) {
        message.textContent = "La case à cocher Connexion sécurisée doit être cochée";
    }
    else if (domaine === "") {
        message.textContent = "Un domaine doit être sélectionné";
    }
    else if (domaine !== "Tec19") {
        message.textContent = "Le domaine sélectionné doit être Tec19";
    }
    else {
        alert("Connexion réussie !");
        location.href = "admin.php";
    }
}

function verifierCoordonnees() {
    let pseudo = document.getElementById("pseudo").value.trim();
    let mdp = document.getElementById("mdp").value;
    let mdp2 = document.getElementById("mdp2").value;
    let nom = document.getElementById("nom").value.trim();
    let prenom = document.getElementById("prenom").value.trim();
    let email = document.getElementById("mail").value.trim();
    let telephone = document.getElementById("telephone").value.replace(/[\s.-]/g, "");

    const regexEmail = /^[a-zA-Z0-9._-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/;
    const regexTelephone = /^0[1-9]\d{8}$/;

    if (pseudo === "" || mdp === "" || nom === "" || prenom === "") {
        alert("Veuillez remplir tous les champs obligatoires (*).");
        return false;
    }

    if (mdp !== mdp2) {
        alert("Les deux mots de passe ne sont pas identiques.");
        return false;
    }

    // Si l'e-mail est renseigné, on vérifie son format
    if (email !== "" && !regexEmail.test(email)) {
        alert("L'adresse e-mail n'est pas valide (ex: nom@domaine.fr).");
        return false;
    }

    // Si le téléphone est renseigné, on vérifie qu'il contient 10 chiffres valides
    if (telephone !== "" && !regexTelephone.test(telephone)) {
        alert("Le numéro de téléphone doit contenir 10 chiffres valides (ex: 0612345678).");
        return false;
    }

    return true;
}

// --- CAPTCHA (Page de contact) ---
const canvas = document.getElementById('captchaCanvas');
if (canvas) {
    const ctx = canvas.getContext('2d');
    const refreshBtn = document.getElementById('refreshBtn');
    const validateBtn = document.getElementById('validateBtn');
    const userInput = document.getElementById('userInput');
    const message = document.getElementById('message');
    let currentCaptcha = '';

    function generateRandomText(length = 5) {
        // Sans caractères ambigus (0, O, 1, I, l)
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
        let result = '';
        for (let i = 0; i < length; i++) {
            result += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return result;
    }

    function drawCaptcha() {
        currentCaptcha = generateRandomText();

        // Fond
        ctx.fillStyle = '#f0f0f0';
        ctx.fillRect(0, 0, canvas.width, canvas.height);

        // Lignes de bruit aléatoires
        for (let i = 0; i < 4; i++) {
            ctx.strokeStyle = `rgb(${Math.random() * 150}, ${Math.random() * 150}, ${Math.random() * 150})`;
            ctx.beginPath();
            ctx.moveTo(Math.random() * canvas.width, Math.random() * canvas.height);
            ctx.lineTo(Math.random() * canvas.width, Math.random() * canvas.height);
            ctx.lineWidth = 1.5;
            ctx.stroke();
        }

        // Rendu caractère par caractère avec rotation et décalage
        const startX = 20;
        const spacing = 28;
        ctx.textBaseline = 'middle';
        for (let i = 0; i < currentCaptcha.length; i++) {
            const char = currentCaptcha[i];
            const x = startX + i * spacing;
            const y = canvas.height / 2 + (Math.random() * 10 - 5);
            const angle = (Math.random() * 40 - 20) * (Math.PI / 180);

            ctx.save();
            ctx.translate(x, y);
            ctx.rotate(angle);
            ctx.font = `bold ${26 + Math.floor(Math.random() * 6)}px sans-serif`;
            ctx.fillStyle = `rgb(${Math.random() * 100}, ${Math.random() * 100}, ${Math.random() * 100})`;
            ctx.fillText(char, 0, 0);
            ctx.restore();
        }
    }

    function validateCaptcha() {
        if (userInput.value.trim() === currentCaptcha) {
            message.textContent = 'Captcha valide !';
            message.style.color = 'lightgreen';
            document.getElementById('formLogin').submit();
            return true;
        } else {
            message.textContent = 'Captcha incorrect, réessayez.';
            message.style.color = 'red';
            userInput.value = '';
            drawCaptcha();
            return false;
        }
    }

    refreshBtn.addEventListener('click', () => {
        userInput.value = '';
        message.textContent = '';
        drawCaptcha();
    });

    validateBtn.addEventListener('click', validateCaptcha);

    drawCaptcha();
}