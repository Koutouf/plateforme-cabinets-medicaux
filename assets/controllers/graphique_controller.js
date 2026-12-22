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
                plugins: { legend: { display: this.typeValue !== 'bar' } },
                scales: this.typeValue === 'bar' ? { y: { beginAtZero: true, ticks: { precision: 0 } } } : {},
            },
        });
    }

    disconnect() {
        this.graphique?.destroy();
    }
}
