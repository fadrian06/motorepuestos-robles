window.purchaseForm = function () {
  const data = JSON.parse(
    document.getElementById('purchase-form-data').textContent,
  );

  return {
    submitting: false,
    suppliersList: data.suppliers,
    productsList: data.products,
    items: data.items,
    productFuse: null,
    init() {
      this.productFuse = new Fuse(this.productsList, {
        keys: [
          { name: 'name', weight: 0.7 },
          { name: 'category', weight: 0.3 },
        ],
        threshold: 0.35,
        ignoreLocation: true,
      });

      this.items.forEach((item) => {
        const product = this.productsList.find(
          (product) => product.id == item.product_id,
        );

        if (product) {
          item.product_name = product.name;
          item.product_search = this.productLabel(product);
        }
      });
    },
    addItem() {
      this.items.push({
        product_id: '',
        product_name: '',
        product_search: '',
        searchOpen: false,
        quantity: '',
        cost: '',
        price: '',
      });
    },
    removeItem(index) {
      if (this.items.length > 1) {
        this.items.splice(index, 1);
      }
    },
    searchProducts(item) {
      if (!this.productFuse || !item.product_search.trim()) {
        return this.productsList.slice(0, 20);
      }

      return this.productFuse
        .search(item.product_search.trim(), { limit: 20 })
        .map((result) => result.item);
    },
    productLabel(product) {
      return product.name + ' — ' + product.category;
    },
    canCreateProduct(item) {
      const name = item.product_search.trim().toLowerCase();

      return (
        name !== '' &&
        !this.productsList.some(
          (product) => product.name.toLowerCase() === name,
        )
      );
    },
    onProductSearch(item, event) {
      item.product_id = '';
      item.product_name = event.target.value.trim();
      item.searchOpen = true;
    },
    prepareNewProduct(item) {
      item.product_id = '';
      item.product_name = item.product_search.trim();
      item.searchOpen = false;
    },
    selectProduct(item, product) {
      item.product_id = product.id;
      item.product_name = product.name;
      item.product_search = this.productLabel(product);
      item.price = product.price;
      item.searchOpen = false;
    },
  };
};
