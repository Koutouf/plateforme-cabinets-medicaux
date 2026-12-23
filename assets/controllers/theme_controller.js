import { Controller } from '@hotwired/stimulus';

/*
 * Bouton clair / sombre.
 * Le thème est posé sur <html data-bs-theme="..."> (système prévu par Bootstrap 5.3)
 * et mémorisé dans le navigateur. Au chargement, un petit script dans base.html.twig
 * le réapplique avant l'affichage, pour éviter un flash blanc.
 */
export default class extends Controller {
    basculer() {
        const racine = document.documentElement;
        const theme = racine.dataset.bsTheme === 'dark' ? 'light' : 'dark';

        racine.dataset.bsTheme = theme;
        try {
            localStorage.setItem('theme', theme);
        } catch {
            // stockage bloqué par le navigateur : le thème change quand même pour cette page
        }
        document.dispatchEvent(new CustomEvent('theme:change'));
    }
}
