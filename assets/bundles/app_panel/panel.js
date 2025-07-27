import { Alpine } from '../../base.js';

window.Alpine = Alpine;
Alpine.start();

document.addEventListener('DOMContentLoaded', () => {

    (function () {
        const container = document.getElementById('metadata-container');
        const addButton = document.getElementById('add-metadata');
        if(!container || !addButton){
            return;
        }
        let index = container.children.length;

        // Função para adicionar um novo par de metadados
        addButton.addEventListener('click', () => {
            // Cria um novo wrapper para o grupo de inputs
            const newEntry = document.createElement('div');
            newEntry.className = 'flex items-center space-x-2 mb-2 metadata-entry';
            // Substitui o __name__ pelo índice atual
            let prototypeHtml = container.dataset.prototype.replace(/__name__/g, index);
            newEntry.innerHTML = `
                <div class="flex-1">
                    ${getInputField(prototypeHtml, '[key]', 'relative block w-full appearance-none rounded-md border border-gray-300 px-3 py-2 text-gray-900 disabled:opacity-50 placeholder-gray-500 focus:z-10 focus:border-indigo-500 focus:outline-none focus:ring-indigo-500 sm:text-sm')}
                </div>
                <div class="flex-1">
                    ${getInputField(prototypeHtml, '[value]', 'relative block w-full appearance-none rounded-md border border-gray-300 px-3 py-2 text-gray-900 disabled:opacity-50 placeholder-gray-500 focus:z-10 focus:border-indigo-500 focus:outline-none focus:ring-indigo-500 sm:text-sm')}
                </div>
                <div class="w-auto flex items-center">
                    <button type="button" class="remove-entry p-2 cursor-pointer text-gray-400 hover:text-red-600 dark:hover:text-red-400 transition-colors duration-200 focus:outline-none rounded-full" title="Remover Metadado">
                        <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 12 12" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M1.249 1.249a.85.85 0 0 1 1.202 0L6 4.798l3.549-3.549a.85.85 0 1 1 1.202 1.202L7.202 6l3.549 3.549a.85.85 0 1 1-1.202 1.202L6 7.202l-3.549 3.549a.85.85 0 1 1-1.202-1.202L4.798 6l-3.55-3.549a.85.85 0 0 1 0-1.202Z"></path></svg>
                    </button>
                </div>
            `;

            container.appendChild(newEntry);
            index++;
        });

        // Função para remover um par de metadados
        container.addEventListener('click', function (e) {
            // Verifica se o clique foi no botão de remover
            if (e.target.closest('.remove-entry')) {
                e.target.closest('.metadata-entry').remove();
            }
        });

        /**
         * Extrai o HTML do input do protótipo e adiciona classes Tailwind.
         * @param {string} prototypeHtml O HTML do protótipo.
         * @param {string} namePart A parte do nome do input para identificar (ex: '[key]').
         * @param {string} classesToAdd As classes Tailwind a serem adicionadas.
         * @returns {string} O HTML do input com as classes adicionadas.
         */
        function getInputField(prototypeHtml, namePart, classesToAdd) {
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = prototypeHtml;
            const inputs = tempDiv.querySelectorAll('input');

            for (const input of inputs) {
                if (input.name.includes(namePart)) {
                    // Adiciona as classes Tailwind ao input
                    input.className = classesToAdd;
                    return input.outerHTML;
                }
            }

            return '';
        }

        // Remover para itens existentes ao carregar a página
        // Isso é útil se você estiver editando e já houver metadados pré-carregados
        document.querySelectorAll('.metadata-entry .remove-entry').forEach(button => {
            button.addEventListener('click', (e) => {
                e.target.closest('.metadata-entry').remove();
            });
        });

    })();

});

