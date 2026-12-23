import { Controller } from '@hotwired/stimulus';

/*
 * Sélecteur de créneaux dynamique :
 * quand le patient choisit un jour, on demande au serveur les créneaux libres (JSON)
 * et on les affiche sous forme de boutons. Le créneau choisi va dans le champ caché "debut".
 */
export default class extends Controller {
    static targets = ['jour', 'liste', 'debut', 'bouton', 'resume'];
    // textes traduits, fournis par Twig
    static values = { url: String, chargement: String, aucun: String, choisi: String };

    async charger() {
        this.debutTarget.value = '';
        this.boutonTarget.disabled = true;
        this.resumeTarget.textContent = '';

        const jour = this.jourTarget.value;
        if (!jour) {
            this.listeTarget.innerHTML = '';
            return;
        }

        this.afficherMessage('span', 'text-muted', this.chargementValue);

        const reponse = await fetch(`${this.urlValue}?jour=${encodeURIComponent(jour)}`, {
            headers: { Accept: 'application/json' },
        });
        const donnees = await reponse.json();

        this.listeTarget.innerHTML = '';
        if (donnees.creneaux.length === 0) {
            this.afficherMessage('div', 'alert alert-warning mb-0', this.aucunValue);
            return;
        }

        donnees.creneaux.forEach((creneau) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'btn btn-outline-primary m-1';
            b.textContent = creneau.heure; // textContent : pas d'injection HTML
            b.addEventListener('click', () => this.choisir(b, creneau));
            this.listeTarget.appendChild(b);
        });
    }

    afficherMessage(balise, classes, texte) {
        const element = document.createElement(balise);
        element.className = classes;
        element.textContent = texte;
        this.listeTarget.replaceChildren(element);
    }

    choisir(bouton, creneau) {
        this.listeTarget.querySelectorAll('button').forEach((b) => b.classList.replace('btn-primary', 'btn-outline-primary'));
        bouton.classList.replace('btn-outline-primary', 'btn-primary');

        this.debutTarget.value = creneau.valeur;
        this.boutonTarget.disabled = false;
        this.resumeTarget.textContent = `${this.choisiValue} ${creneau.heure}`;
    }
}
