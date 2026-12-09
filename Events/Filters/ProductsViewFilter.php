<?php 

// View context for the /products listing sidebar and filter form. The listing
// itself (paginate) stays in ShopModule; providers fill categories, merchants,
// price bounds and sort labels so another module can extend the form without
// editing the controller.
class ProductsViewFilter{

    public array $request = [];
    public array $categories = [];
    public array $illustratedCategories = [];
    public array $merchants = [];
    public array $priceRange = [];
    public array $sortOptions = [];

    public function __construct(array $request = []){
        $this->request = $request;
    }

    public function setCategories(array $categories){
        $this->categories = $categories;
        return $this;
    }

    public function setIllustratedCategories(array $illustratedCategories){
        $this->illustratedCategories = $illustratedCategories;
        return $this;
    }

    public function setMerchants(array $merchants){
        $this->merchants = $merchants;
        return $this;
    }

    public function setPriceRange(array $priceRange){
        $this->priceRange = $priceRange;
        return $this;
    }

    public function setSortOptions(array $sortOptions){
        $this->sortOptions = $sortOptions;
        return $this;
    }

}
