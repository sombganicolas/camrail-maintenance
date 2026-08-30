document.getElementById('formConnexion').addEventListener('submit', async function (e) {
    e.preventDefault();

    const btn = document.getElementById('btnConnexion');
    const alerte = document.getElementById('alerteErreur');
    alerte.classList.remove('visible');

    const identifiant = document.getElementById('identifiant').value.trim();
    const mot_de_passe = document.getElementById('mot_de_passe').value;

    btn.disabled = true;
    btn.textContent = 'Connexion en cours...';

    try {
        const reponse = await fetch('api/login.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ identifiant, mot_de_passe }),
        });
        const resultat = await reponse.json();

        if (resultat.success) {
            window.location.href = 'dashboard.php';
        } else {
            alerte.textContent = resultat.message || 'Identifiant ou mot de passe incorrect.';
            alerte.classList.add('visible');
            btn.disabled = false;
            btn.textContent = 'Se connecter';
        }
    } catch (err) {
        alerte.textContent = 'Erreur de connexion au serveur. Vérifiez que XAMPP (Apache + MySQL) est démarré.';
        alerte.classList.add('visible');
        btn.disabled = false;
        btn.textContent = 'Se connecter';
    }
});
