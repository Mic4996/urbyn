// assets/controllers/toast_controller.js
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    static values = {
        timeout: { type: Number, default: 5000 } // tempo padrão: 5 segundos
    }

    connect() {
        setTimeout(() => this.close(), this.timeoutValue);
    }

    close() {
        this.element.classList.add('opacity-0', 'transition-opacity', 'duration-300', 'ease-in-out');

        // Espera a transição antes de remover
        setTimeout(() => {
            this.element.remove();
        }, 350);
    }
}
