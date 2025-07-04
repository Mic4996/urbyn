// assets/controllers/password_strength_controller.js
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    // Define os "alvos" que vamos manipular: o campo de senha e os itens da lista
    static targets = ["password", "length", "uppercase", "number"];

    // Classes de estilo para os estados válido e inválido
    validClass = 'text-green-600';
    invalidClass = 'text-gray-500';

    // Método que é chamado a cada tecla digitada no campo de senha
    check() {
        const password = this.passwordTarget.value;

        // Checa cada requisito e atualiza o estilo do item correspondente na lista
        this.validate(this.lengthTarget, password.length >= 8);
        this.validate(this.uppercaseTarget, /[A-Z]/.test(password));
        this.validate(this.numberTarget, /[0-9]/.test(password));
    }

    // Função auxiliar para aplicar as classes de estilo
    validate(target, isValid) {
        if (isValid) {
            target.classList.remove(this.invalidClass);
            target.classList.add(this.validClass);
        } else {
            target.classList.remove(this.validClass);
            target.classList.add(this.invalidClass);
        }
    }
}