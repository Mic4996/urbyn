// assets/controllers/connect_controller.js
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    // Define os "valores" que o controller pode receber do HTML
    static values = {
        redirectUrl: String
    }

    // O método "connect" é chamado quando o controller é carregado
    connect() {
        // Verifica se o valor da URL de redirecionamento foi passado do Twig
        if (this.hasRedirectUrlValue) {
            // Agenda o redirecionamento para depois de 3 segundos
            setTimeout(() => {
                // O Turbo Drive cuidará de fazer a transição de forma suave
                window.location.href = this.redirectUrlValue;
            }, 3000);
        }
    }
}