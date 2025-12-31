// assets/controllers/password_strength_controller.js
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    // Adicionamos os novos alvos
    static targets = [
        "password", 
        "length", 
        "uppercase", 
        "lowercase", // novo
        "number", 
        "special", // novo
        "showIcon", // novo
        "hideIcon"  // novo
    ];

    // Emerald do Tailwind
    validClass = ['text-emerald-600', 'dark:text-emerald-400', 'font-bold'];
    invalidClass = ['text-slate-400', 'dark:text-slate-500'];

    // O método connect() é chamado quando o controller é carregado.
    // Usamos para definir o estado inicial dos requisitos.
    connect() {
        this.check();
    }
    
    // Método que é chamado a cada tecla digitada no campo de senha
    check() {
        const password = this.passwordTarget.value;

        // Checa cada requisito e atualiza o estilo do item correspondente na lista
        this.validate(this.lengthTarget, password.length >= 8);
        this.validate(this.uppercaseTarget, /[A-Z]/.test(password));
        this.validate(this.lowercaseTarget, /[a-z]/.test(password));
        this.validate(this.numberTarget, /[0-9]/.test(password));
        this.validate(this.specialTarget, /[!@#$%^&*]+/.test(password));
    }

    // ícone circular (status-icon)
    validate(target, isValid) {
        const iconContainer = target.querySelector('.status-icon');
        
        if (isValid) {
            target.classList.remove(...this.invalidClass);
            target.classList.add(...this.validClass);
            
            // Ativa o círculo verde no ícone
            if (iconContainer) {
                iconContainer.classList.remove('bg-slate-200', 'dark:bg-slate-700');
                iconContainer.classList.add('bg-emerald-500');
            }
        } else {
            target.classList.remove(...this.validClass);
            target.classList.add(...this.invalidClass);
            
            // Volta para o círculo cinza neutro
            if (iconContainer) {
                iconContainer.classList.remove('bg-emerald-500');
                iconContainer.classList.add('bg-slate-200', 'dark:bg-slate-700');
            }
        }
    }

    /**
     * NOVO MÉTODO: Alterna a visibilidade da senha e dos ícones.
     */
    toggleVisibility() {
        if (this.passwordTarget.type === 'password') {
            // Mostra a senha
            this.passwordTarget.type = 'text';
            this.showIconTarget.classList.add('hidden');
            this.hideIconTarget.classList.remove('hidden');
        } else {
            // Esconde a senha
            this.passwordTarget.type = 'password';
            this.showIconTarget.classList.remove('hidden');
            this.hideIconTarget.classList.add('hidden');
        }
    }
}