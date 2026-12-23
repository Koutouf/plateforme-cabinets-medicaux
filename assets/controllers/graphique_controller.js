import { Controller } from '@hotwired/stimulus';
import Chart from 'chart.js/auto';

/*
 * Affiche un graphique Chart.js à partir des données passées par Twig :
 *   data-controller="graphique"
 *   data-graphique-type-value="bar"            (bar, doughnut, line...)
 *   data-graphique-labels-value='["a","b"]'
 *   data-graphique-valeurs-value='[1,2]'
 *   data-graphique-couleurs-value='["#ffc107","#198754"]'   (facultatif)
 */
export default class extends Controller {
    static values = { type: String, labels: Array, valeurs: Array, titre: String, couleurs: Array };

    connect() {
        this.dessiner();
        // le bouton clair / sombre envoie "theme:change" : on redessine avec les bonnes couleurs
        this.redessiner = () => {
            this.graphique.destroy();
            this.dessiner();
        };
        document.addEventListener('theme:change', this.redessiner);
    }

    dessiner() {
        const styles = getComputedStyle(document.documentElement);
        const texte = styles.getPropertyValue('--default-color').trim();
        const grille = styles.getPropertyValue('--bs-border-color').trim();
        const police = getComputedStyle(this.element).fontFamily;

        this.graphique = new Chart(this.element, {
            type: this.typeValue,
            data: {
                labels: this.labelsValue,
                datasets: [{
                    label: this.titreValue,
                    data: this.valeursValue,
                    // couleurs imposées (ex. celles des badges) si data-graphique-couleurs-value est fourni
                    ...(this.couleursValue.length ? { backgroundColor: this.couleursValue } : {}),
                }],
            },
            options: {
                responsive: true,
                color: texte,
                font: { family: police },
                plugins: { legend: { display: this.typeValue !== 'bar', labels: { color: texte } } },
                scales: this.typeValue === 'bar' ? {
                    x: { ticks: { color: texte }, grid: { color: grille } },
                    y: { beginAtZero: true, ticks: { precision: 0, color: texte }, grid: { color: grille } },
                } : {},
            },
        });
    }

    disconnect() {
        document.removeEventListener('theme:change', this.redessiner);
        this.graphique?.destroy();
    }
}
