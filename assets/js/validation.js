
function validerPseudo(pseudo) {
    return /^[a-zA-Z]+$/.test(pseudo.trim());
}

function validerMotDePasse(mdp) {
    return /^[a-zA-Z0-9]{7,}[\$#]$/.test(mdp);
}

function validerCIN(cin) {
    return /^\d{8}$/.test(cin.trim());
}

function validerEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.trim());
}

function afficherErreur(champId, erreurId, message) {
    var champ = document.getElementById(champId);
    var span  = document.getElementById(erreurId);
    if (!champ || !span) return;
    if (message) {
        champ.classList.add('is-invalid');
        champ.classList.remove('is-valid');
        span.textContent = message;
    } else {
        champ.classList.remove('is-invalid');
        champ.classList.add('is-valid');
        span.textContent = '';
    }
}

function toggleMdp(id) {
    var champ = document.getElementById(id);
    if (!champ) return;
    champ.type = champ.type === 'password' ? 'text' : 'password';
}

// Validation temps réel au chargement de la page
document.addEventListener('DOMContentLoaded', function() {

    // CIN : chiffres uniquement, max 8
    var champsCIN = document.querySelectorAll('input[name="cin"]');
    for (var i = 0; i < champsCIN.length; i++) {
        champsCIN[i].addEventListener('keypress', function(e) {
            if (!/\d/.test(e.key) && e.key !== 'Backspace' && e.key !== 'Tab' && e.key !== 'Delete') {
                e.preventDefault();
            }
        });
        champsCIN[i].addEventListener('input', function() {
            this.value = this.value.replace(/\D/g, '').slice(0, 8);
            var errId = 'err-' + this.id;
            if (this.value.length > 0 && !validerCIN(this.value)) {
                afficherErreur(this.id, errId, "Le CIN doit contenir exactement 8 chiffres.");
            } else if (this.value.length === 8) {
                afficherErreur(this.id, errId, '');
            }
        });
    }

    // Pseudo : lettres uniquement
    var champsPseudo = document.querySelectorAll('input[name="pseudo"]');
    for (var j = 0; j < champsPseudo.length; j++) {
        champsPseudo[j].addEventListener('input', function() {
            var errId = 'err-' + this.id;
            if (this.value && !validerPseudo(this.value)) {
                afficherErreur(this.id, errId, "Le pseudo doit contenir uniquement des lettres.");
            } else {
                afficherErreur(this.id, errId, '');
            }
        });
    }

    // Mot de passe : format
    var champMdp = document.getElementById('mot_de_passe');
    if (champMdp) {
        champMdp.addEventListener('input', function() {
            if (this.value.length > 0 && !validerMotDePasse(this.value)) {
                afficherErreur('mot_de_passe', 'err-mdp', "Min. 8 caractères (lettres/chiffres) finissant par $ ou #.");
            } else if (validerMotDePasse(this.value)) {
                afficherErreur('mot_de_passe', 'err-mdp', '');
            }
        });
    }

    // Confirmation mot de passe
    var champMdp2 = document.getElementById('mot_de_passe2');
    if (champMdp2) {
        champMdp2.addEventListener('input', function() {
            var mdp1 = document.getElementById('mot_de_passe');
            if (mdp1 && this.value !== mdp1.value) {
                afficherErreur('mot_de_passe2', 'err-mdp2', "Les mots de passe ne correspondent pas.");
            } else {
                afficherErreur('mot_de_passe2', 'err-mdp2', '');
            }
        });
    }

    // Date fin > date début
    var champFin = document.getElementById('date_fin');
    if (champFin) {
        champFin.addEventListener('change', function() {
            var debut = document.getElementById('date_debut');
            if (debut && this.value && debut.value && this.value <= debut.value) {
                afficherErreur('date_fin', 'err-fin', "La date de fin doit être après la date de début.");
            } else {
                afficherErreur('date_fin', 'err-fin', '');
            }
        });
    }

    // Date limite < date début
    var champLimite = document.getElementById('date_limite_postul');
    if (champLimite) {
        champLimite.addEventListener('change', function() {
            var debut = document.getElementById('date_debut');
            if (debut && this.value && debut.value && this.value >= debut.value) {
                afficherErreur('date_limite_postul', 'err-limite', "La date limite doit être avant la date de début.");
            } else {
                afficherErreur('date_limite_postul', 'err-limite', '');
            }
        });
    }

});
