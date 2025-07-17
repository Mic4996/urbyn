export function toastManager() {
  return {
    toasts: [],

    listen() {
      window.addEventListener('toast', (e) => {
        const { type = 'warning', message = '' } = e.detail;

                const toastTypes = {
                    success: {
                        class: 'bg-green-50 border-green-400 text-green-800 dark:bg-green-900 dark:text-green-200',
                        icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>`
                    },
                    error: {
                        class: 'bg-red-50 border-red-400 text-red-800 dark:bg-red-900 dark:text-red-200',
                        icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"></path>
                        </svg>`
                    },
                    warning: {
                        class: 'bg-yellow-50 border-yellow-400 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200',
                        icon: `<svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.636-1.213 2.43-1.213 3.066 0l5.857 11.166a2 2 0 01-1.533 2.985H3.933a2 2 0 01-1.533-2.985L8.257 3.099zM10 6a1 1 0 011 1v3a1 1 0 11-2 0V7a1 1 0 011-1zm-1 6a1 1 0 102 0 1 1 0 00-2 0z" clip-rule="evenodd"></path>
                        </svg>`
                    }
                };

        const config = toastTypes[type] || toastTypes.warning;

        // Cria o toast usando Alpine.reactive para reatividade
        const toast = Alpine.reactive({
          id: Date.now(),
          show: true,
          class: config.class,
          icon: config.icon,
          message,
        });

        this.toasts.push(toast);

        // Esconde automático após 5s
        setTimeout(() => {
          toast.show = false;
        }, 5000);
      });
    },

    closeToast(id) {
      const toast = this.toasts.find(t => t.id === id);
      if (toast) toast.show = false;
    }
  };
}

