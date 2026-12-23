
import { Controller } from '@hotwired/stimulus';

/*
 * Ajoute un bouton "œil" à côté de chaque champ mot de passe
 * contenu dans l'élément qui porte data-controller="password-visibility".
 * Un clic affiche le mot de passe en clair, un deuxième clic le masque.
 *
 * - Copier / couper est interdit dans tous les champs mot de passe
 *   (même quand le mot de passe est affiché en clair).
 * - Coller est interdit dans les champs qui ont l'attribut data-pas-de-collage
 *   (la confirmation du mot de passe doit être retapée à la main).
 */
export default class extends Controller {
    // textes traduits, fournis par Twig
    static values = {
        afficher: { type: String, default: 'Afficher le mot de passe' },
        masquer: { type: String, default: 'Masquer le mot de passe' },
    };

    connect() {
        this.element.querySelectorAll('input[type="password"]').forEach((input) => {
            if (input.dataset.oeilAjoute) {
                return;
            }
            input.dataset.oeilAjoute = '1';

            // interdit de copier ou couper le mot de passe
            ['copy', 'cut'].forEach((evenement) => {
                input.addEventListener(evenement, (e) => e.preventDefault());
            });

            // interdit de coller (ou glisser-déposer) dans la confirmation
            if (input.hasAttribute('data-pas-de-collage')) {
                ['paste', 'drop'].forEach((evenement) => {
                    input.addEventListener(evenement, (e) => e.preventDefault());
                });
            }

            // on entoure le champ d'un "input-group" Bootstrap
            const groupe = document.createElement('div');
            groupe.className = 'input-group';
            // garde le message d'erreur rouge visible sous le champ
            if (input.classList.contains('is-invalid')) {
                groupe.classList.add('is-invalid', 'has-validation');
            }
            input.parentNode.insertBefore(groupe, input);
            groupe.appendChild(input);

            const bouton = document.createElement('button');
            bouton.type = 'button';
            bouton.className = 'btn btn-outline-secondary';
            bouton.setAttribute('aria-label', this.afficherValue);
            bouton.innerHTML = '<i class="bi bi-eye"></i>';
            groupe.appendChild(bouton);

            bouton.addEventListener('click', () => {
                const masque = input.type === 'password';
                input.type = masque ? 'text' : 'password';
                bouton.setAttribute('aria-label', masque ? this.masquerValue : this.afficherValue);
                bouton.querySelector('i').className = masque ? 'bi bi-eye-slash' : 'bi bi-eye';
            });
        });
    }
}
