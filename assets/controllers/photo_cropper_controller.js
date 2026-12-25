import { Controller } from '@hotwired/stimulus';
import Cropper from 'cropperjs';
import 'cropperjs/dist/cropper.min.css';

/*
 * Recadrage de la photo "comme sur Facebook" :
 * un cercle fixe s'affiche, on déplace et on zoome l'image dedans,
 * puis au moment d'enregistrer on envoie seulement la partie choisie (carré 400x400).
 * Le serveur revérifie quand même le fichier (type, taille).
 */
export default class extends Controller {
    static targets = ['input', 'zone', 'image'];

    connect() {
        this.cropper = null;
        this.pret = false;
    }

    disconnect() {
        this.cropper?.destroy();
    }

    choisir() {
        const fichier = this.inputTarget.files[0];
        if (!fichier || !fichier.type.startsWith('image/')) {
            return;
        }

        this.pret = false;
        this.cropper?.destroy();
        this.imageTarget.src = URL.createObjectURL(fichier);
        this.zoneTarget.classList.remove('d-none');

        this.cropper = new Cropper(this.imageTarget, {
            aspectRatio: 1,
            viewMode: 1,
            dragMode: 'move',          // on déplace l'image, pas le cercle
            autoCropArea: 0.9,
            cropBoxMovable: false,
            cropBoxResizable: false,
            toggleDragModeOnDblclick: false,
            guides: false,
            center: false,
            background: false,
        });
    }

    zoomer(event) {
        this.cropper?.zoom(parseFloat(event.params.pas));
    }

    envoyer(event) {
        // pas de nouvelle photo, ou photo déjà recadrée : envoi normal
        if (!this.cropper || this.pret) {
            return;
        }

        event.preventDefault();
        const formulaire = event.target;

        this.cropper
            .getCroppedCanvas({ width: 400, height: 400, fillColor: '#fff' })
            .toBlob((blob) => {
                const fichier = new File([blob], 'photo.jpg', { type: 'image/jpeg' });
                const transfert = new DataTransfer();
                transfert.items.add(fichier);
                this.inputTarget.files = transfert.files;

                this.pret = true;
                formulaire.requestSubmit();
            }, 'image/jpeg', 0.9);
    }
}
