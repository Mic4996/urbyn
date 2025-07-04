// assets/controllers/toast_controller.js
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    close() {
        // Adiciona uma classe para uma transição suave de desaparecimento
        this.element.classList.add('opacity-0', 'transition-opacity', 'duration-300');

        // Remove o elemento do DOM após a transição
        setTimeout(() => {
            this.element.remove();
        }, 350);
    }
}