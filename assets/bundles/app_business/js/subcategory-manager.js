document.addEventListener('DOMContentLoaded', function () {
    const categorySelect = document.querySelector('.form_category');
    const subcategorySelect = document.querySelector('.form_subcategory');

    if (!categorySelect || !subcategorySelect) {
        //console.warn('Subcategories dynamic JS: Selects de categoria/subcategoria não encontrados.');
        return;
    }

    // Para evitar URLs fixas no JS, pegamos a rota da API de um atributo data-* no HTML.
    const apiEndpoint = categorySelect.dataset.subcategoriesUrl;
    if (!apiEndpoint) {
        console.error('O atributo data-subcategories-url não foi definido no select de categoria.');
        return;
    }

    // Função para carregar subcategorias
    async function loadSubcategories(selectedCategory, initialSubcategoryValue = null) {
        subcategorySelect.innerHTML = '<option value="">Carregando...</option>';
        subcategorySelect.disabled = true;

        if (!selectedCategory) {
            subcategorySelect.innerHTML = '<option value="">Selecione uma categoria primeiro</option>';
            return;
        }

        try {
            const response = await fetch(`${apiEndpoint}/${selectedCategory}`);
            const subcategories = await response.json();

            subcategorySelect.innerHTML = '<option value="">Selecione uma subcategoria...</option>';
            subcategories.forEach(item => {
                const option = document.createElement('option');
                option.value = item.value;
                option.textContent = item.label;
                if (initialSubcategoryValue && item.value === initialSubcategoryValue) {
                    option.selected = true;
                }
                subcategorySelect.appendChild(option);
            });

            subcategorySelect.disabled = false;
        } catch (error) {
            subcategorySelect.innerHTML = '<option value="">Erro ao carregar subcategorias</option>';
            console.error('Erro ao buscar subcategorias:', error);
        }
    }

    // Inicializa subcategorias se uma categoria já estiver selecionada (para edição)
    const initialCategoryValue = categorySelect.value;
    const initialSubcategoryValue = subcategorySelect.value; // Pega o valor inicial da subcategoria
    if (initialCategoryValue) {
        loadSubcategories(initialCategoryValue, initialSubcategoryValue);
    } else {
        subcategorySelect.innerHTML = '<option value="">Selecione uma categoria primeiro</option>';
        subcategorySelect.disabled = true;
    }

    categorySelect.addEventListener('change', function () {
        loadSubcategories(this.value);
    });
});