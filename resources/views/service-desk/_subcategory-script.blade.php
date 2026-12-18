<script>
    (() => {
        const category = document.getElementById('service_category_id');
        const subcategory = document.getElementById('service_subcategory_id');

        function filterSubcategories() {
            Array.from(subcategory.options).slice(1).forEach(option => {
                const matches = option.dataset.categoryId === category.value;
                option.hidden = !matches;
                option.disabled = !matches;
            });
            if (subcategory.selectedOptions[0]?.disabled) {
                subcategory.value = '';
            }
            subcategory.disabled = !category.value;
        }

        category.addEventListener('change', filterSubcategories);
        filterSubcategories();
    })();
</script>
