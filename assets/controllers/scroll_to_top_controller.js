// assets/controllers/scroll_to_top_controller.js
import { Controller } from '@hotwired/stimulus';

export default class extends Controller {
    // O método "connect" do Stimulus é chamado quando o controller é carregado na página
    connect() {
        // Adiciona um listener para o evento de scroll da janela
        window.addEventListener('scroll', this.toggleVisibility.bind(this));
        // Chama uma vez para definir o estado inicial do botão
        this.toggleVisibility(); 
    }

    // O método "disconnect" é chamado quando o elemento sai da página
    disconnect() {
        window.removeEventListener('scroll', this.toggleVisibility.bind(this));
    }

    // Mostra ou esconde o botão baseado na posição do scroll
    toggleVisibility() {
        if (window.scrollY > 300) { // Mostra o botão após rolar 300px
            this.element.classList.remove('opacity-0', 'pointer-events-none');
            this.element.classList.add('opacity-100');
        } else {
            this.element.classList.remove('opacity-100');
            this.element.classList.add('opacity-0', 'pointer-events-none');
        }
    }

    // Ação que é chamada quando o botão é clicado
    scrollToTop() {
        window.scrollTo({
            top: 0,
            behavior: 'smooth' // Rola suavemente para o topo
        });
    }
}